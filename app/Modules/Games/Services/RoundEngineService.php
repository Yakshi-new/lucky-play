<?php

namespace App\Modules\Games\Services;

use App\Modules\Games\Contracts\ResultGeneratorInterface;
use App\Modules\Games\Models\Game;
use App\Modules\Games\Models\GamePrediction;
use App\Modules\Games\Models\GameResult;
use App\Modules\Games\Models\GameRound;
use App\Modules\Notifications\Services\NotificationService;
use App\Modules\Realtime\Events\ResultPublished;
use App\Modules\Realtime\Events\RoundLocked;
use App\Modules\Realtime\Events\RoundOpened;
use App\Modules\Wallet\Models\CoinTransaction;
use App\Modules\Wallet\Services\WalletService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use LogicException;

class RoundEngineService
{
    public function __construct(
        protected ResultGeneratorInterface $resultGenerator,
        protected WalletService $walletService,
        protected NotificationService $notificationService,
        protected GameCacheService $gameCacheService,
    ) {}

    public function tickAllGames(): array
    {
        $settled = 0;
        $opened = 0;

        $expiredRounds = GameRound::query()
            ->with('game')
            ->where('status', GameRound::STATUS_OPEN)
            ->where('locks_at', '<=', now())
            ->orderBy('locks_at')
            ->get();

        foreach ($expiredRounds as $round) {
            $processed = $this->lockAndPublishRound($round);
            if ($processed->status === GameRound::STATUS_PUBLISHED) {
                $settled++;
            }
        }

        $playableGames = Game::query()
            ->where('is_enabled', true)
            ->where('is_coming_soon', false)
            ->where('is_paused', false)
            ->orderBy('sort_order')
            ->get();

        foreach ($playableGames as $game) {
            $existing = $this->ensureOpenRound($game);
            if ($existing && $existing->wasRecentlyCreated) {
                $opened++;
            }
        }

        return ['settled' => $settled, 'opened' => $opened];
    }

    public function ensureFreshOpenRound(Game $game): ?GameRound
    {
        if (! $game->isPlayable()) {
            return null;
        }

        $active = GameRound::query()
            ->where('game_id', $game->id)
            ->whereIn('status', [
                GameRound::STATUS_OPEN,
                GameRound::STATUS_LOCKED,
                GameRound::STATUS_RESULT_GENERATED,
            ])
            ->latest('round_number')
            ->first();

        if ($active && $active->status === GameRound::STATUS_OPEN && now()->lt($active->locks_at)) {
            return $active;
        }

        if ($active) {
            $this->lockAndPublishRound($active);
        }

        return $this->ensureOpenRound($game);
    }

    public function tickExpiredRoundsIfNeeded(): void
    {
        $earliestLockTs = $this->getCachedEarliestLockTs();
        if ($earliestLockTs !== null && now()->timestamp < $earliestLockTs) {
            return;
        }

        $hasExpired = GameRound::query()
            ->whereIn('status', [
                GameRound::STATUS_OPEN,
                GameRound::STATUS_LOCKED,
                GameRound::STATUS_RESULT_GENERATED,
            ])
            ->where('locks_at', '<=', now())
            ->exists();

        if ($hasExpired) {
            $this->tickAllGames();
        }

        $this->refreshEarliestLockCache();
    }

    protected function getCachedEarliestLockTs(): ?int
    {
        try {
            $val = Cache::get('luckyplay:rounds:earliest_lock_ts');

            return is_numeric($val) ? (int) $val : null;
        } catch (\Throwable) {
            return null;
        }
    }

    protected function refreshEarliestLockCache(): void
    {
        try {
            $nextLock = GameRound::query()
                ->whereIn('status', [
                    GameRound::STATUS_OPEN,
                    GameRound::STATUS_LOCKED,
                    GameRound::STATUS_RESULT_GENERATED,
                ])
                ->min('locks_at');

            if ($nextLock) {
                $ts = Carbon::parse($nextLock)->timestamp;
                Cache::put('luckyplay:rounds:earliest_lock_ts', $ts, 60);
            } else {
                Cache::forget('luckyplay:rounds:earliest_lock_ts');
            }
        } catch (\Throwable) {
            // Non-fatal if cache is unavailable
        }
    }

    public function ensureOpenRound(Game $game): ?GameRound
    {
        if (! $game->isPlayable()) {
            return null;
        }

        $existingActive = GameRound::query()
            ->where('game_id', $game->id)
            ->whereIn('status', [
                GameRound::STATUS_OPEN,
                GameRound::STATUS_LOCKED,
                GameRound::STATUS_RESULT_GENERATED,
            ])
            ->latest('round_number')
            ->first();

        if ($existingActive) {
            return $existingActive;
        }

        $lock = Cache::lock("luckyplay:game:ensure:{$game->id}", 5);
        if (! $lock->get()) {
            return GameRound::query()
                ->where('game_id', $game->id)
                ->where('status', GameRound::STATUS_OPEN)
                ->latest('round_number')
                ->first();
        }

        try {
            $created = null;
            $round = DB::transaction(function () use ($game, &$created): GameRound {
                $open = GameRound::query()
                    ->where('game_id', $game->id)
                    ->whereIn('status', [
                        GameRound::STATUS_OPEN,
                        GameRound::STATUS_LOCKED,
                        GameRound::STATUS_RESULT_GENERATED,
                    ])
                    ->lockForUpdate()
                    ->latest('round_number')
                    ->first();

                if ($open) {
                    return $open;
                }

                $lastNumber = (int) GameRound::query()
                    ->where('game_id', $game->id)
                    ->max('round_number');

                $startsAt = now();
                $duration = max(10, (int) $game->round_duration_seconds);

                $created = GameRound::query()->create([
                    'game_id' => $game->id,
                    'round_number' => $lastNumber + 1,
                    'status' => GameRound::STATUS_OPEN,
                    'starts_at' => $startsAt,
                    'locks_at' => $startsAt->copy()->addSeconds($duration),
                ]);

                return $created;
            });

            if ($created) {
                $this->gameCacheService->invalidateActiveRound($game->slug);
                $this->refreshEarliestLockCache();
                event(new RoundOpened($game->slug, $created));
            }

            return $round;
        } finally {
            $lock->release();
        }
    }

    public function lockAndPublishRound(GameRound $round, bool $settleSynchronously = true): GameRound
    {
        $lock = Cache::lock("luckyplay:round:settle:{$round->id}", 15);
        if (! $lock->get()) {
            return $round->fresh(['result.winningOption', 'game']);
        }

        try {
            $resultModel = null;
            $lockedRound = DB::transaction(function () use ($round, &$resultModel): GameRound {
                $current = GameRound::query()
                    ->with('game')
                    ->where('id', $round->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if (in_array($current->status, [GameRound::STATUS_PUBLISHED, GameRound::STATUS_CANCELLED], true)) {
                    $resultModel = $current->result;

                    return $current;
                }

                $current->forceFill(['status' => GameRound::STATUS_LOCKED])->save();
                event(new RoundLocked($current->game->slug, $current));

                $generated = $this->resultGenerator->generate($current);

                $resultModel = GameResult::query()->create([
                    'round_id' => $current->id,
                    'game_option_id' => $generated['option']->id,
                    'result_payload' => $generated['payload'],
                    'rng_proof_hash' => $generated['rng_proof_hash'],
                    'is_test_override' => (bool) ($generated['is_test_override'] ?? false),
                    'generated_at' => now(),
                    'published_at' => now(),
                ]);

                $current->forceFill([
                    'status' => GameRound::STATUS_PUBLISHED,
                    'result_generated_at' => $resultModel->generated_at,
                    'published_at' => $resultModel->published_at,
                ])->save();

                return $current;
            });

            if ($resultModel) {
                if ($settleSynchronously) {
                    $this->settlePublishedRound($lockedRound);
                }

                $this->gameCacheService->invalidateActiveRound($lockedRound->game->slug);
                $this->gameCacheService->invalidateLeaderboard();
                $this->gameCacheService->invalidateRecentResults();
                $this->refreshEarliestLockCache();
                event(new ResultPublished($lockedRound->game->slug, $lockedRound, $resultModel));
            }

            // Immediately prepare next 60s round if game is still playable
            $this->ensureOpenRound($lockedRound->game);

            return $lockedRound->fresh(['result.winningOption', 'game']);
        } finally {
            $lock->release();
        }
    }

    public function settlePublishedRound(GameRound $round): void
    {
        $result = $round->result()->first();
        if (! $result) {
            return;
        }

        $totalRewarded = 0;

        GamePrediction::query()
            ->with('user.profile')
            ->where('round_id', $round->id)
            ->where('status', GamePrediction::STATUS_PENDING)
            ->chunkById(100, function ($predictions) use ($result, $round, &$totalRewarded): void {
                foreach ($predictions as $prediction) {
                    DB::transaction(function () use ($prediction, $result, $round, &$totalRewarded): void {
                        $lockedPred = GamePrediction::query()
                            ->with('user.profile')
                            ->where('id', $prediction->id)
                            ->lockForUpdate()
                            ->first();

                        if (! $lockedPred || $lockedPred->status !== GamePrediction::STATUS_PENDING) {
                            return;
                        }

                        if ((int) $lockedPred->game_option_id === (int) $result->game_option_id) {
                            $coinsWon = (int) $lockedPred->potential_reward;
                            $lockedPred->forceFill([
                                'status' => GamePrediction::STATUS_WON,
                                'coins_won' => $coinsWon,
                            ])->save();

                            if ($coinsWon > 0) {
                                $this->walletService->credit(
                                    user: $lockedPred->user,
                                    type: CoinTransaction::TYPE_GAME_REWARD,
                                    amount: $coinsWon,
                                    idempotencyKey: "reward:prediction:{$lockedPred->id}",
                                    referenceType: GamePrediction::class,
                                    referenceId: $lockedPred->id,
                                    description: "Won {$coinsWon} Lucky Coins on {$round->game->name} Round #{$round->round_number}",
                                );

                                $lockedPred->user->profile?->increment('total_wins');

                                $this->notificationService->send(
                                    user: $lockedPred->user,
                                    type: 'game_win',
                                    title: 'You Won Lucky Coins!',
                                    message: "Round #{$round->round_number} ({$round->game->name}) won you {$coinsWon} Lucky Coins!",
                                    data: [
                                        'game_slug' => $round->game->slug,
                                        'round_number' => $round->round_number,
                                        'coins_won' => $coinsWon,
                                    ],
                                );
                            }

                            $totalRewarded += $coinsWon;
                        } else {
                            $lockedPred->forceFill([
                                'status' => GamePrediction::STATUS_LOST,
                                'coins_won' => 0,
                            ])->save();
                        }
                    });
                }
            });

        if ($totalRewarded > 0) {
            $round->increment('total_coins_rewarded', $totalRewarded);
        }
    }

    public function cancelRound(GameRound $round, string $reason): GameRound
    {
        return DB::transaction(function () use ($round, $reason): GameRound {
            $locked = GameRound::query()->with('game')->where('id', $round->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === GameRound::STATUS_PUBLISHED) {
                throw new LogicException('Cannot cancel a round whose official result has already been published.');
            }

            if ($locked->status === GameRound::STATUS_CANCELLED) {
                return $locked;
            }

            $locked->forceFill([
                'status' => GameRound::STATUS_CANCELLED,
                'cancelled_at' => now(),
                'cancel_reason' => $reason,
            ])->save();

            $pendingPredictions = GamePrediction::query()
                ->with('user')
                ->where('round_id', $locked->id)
                ->where('status', GamePrediction::STATUS_PENDING)
                ->lockForUpdate()
                ->get();

            foreach ($pendingPredictions as $prediction) {
                $prediction->forceFill(['status' => GamePrediction::STATUS_REFUNDED])->save();

                $this->walletService->credit(
                    user: $prediction->user,
                    type: CoinTransaction::TYPE_GAME_REFUND,
                    amount: (int) $prediction->coins_staked,
                    idempotencyKey: "refund:prediction:{$prediction->id}",
                    referenceType: GamePrediction::class,
                    referenceId: $prediction->id,
                    description: "Refund for cancelled {$locked->game->name} Round #{$locked->round_number}",
                );

                $this->notificationService->send(
                    user: $prediction->user,
                    type: 'round_refund',
                    title: 'Round Cancelled — Coins Refunded',
                    message: "{$prediction->coins_staked} Lucky Coins refunded for {$locked->game->name} Round #{$locked->round_number}.",
                    data: ['round_id' => $locked->id, 'refund_amount' => $prediction->coins_staked],
                );
            }

            $this->gameCacheService->invalidateActiveRound($locked->game->slug);

            return $locked->fresh('game');
        });
    }
}
