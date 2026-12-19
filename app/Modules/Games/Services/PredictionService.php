<?php

namespace App\Modules\Games\Services;

use App\Models\User;
use App\Modules\Admin\Services\ReferralService;
use App\Modules\Auth\Models\UserProfile;
use App\Modules\Games\Exceptions\RoundLockedException;
use App\Modules\Games\Models\Game;
use App\Modules\Games\Models\GameOption;
use App\Modules\Games\Models\GamePrediction;
use App\Modules\Games\Models\GameRound;
use App\Modules\Notifications\Services\NotificationService;
use App\Modules\Realtime\Events\PredictionConfirmed;
use App\Modules\Wallet\Models\CoinTransaction;
use App\Modules\Wallet\Services\WalletService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class PredictionService
{
    public function __construct(
        protected WalletService $walletService,
        protected RoundEngineService $roundEngineService,
        protected ReferralService $referralService,
        protected NotificationService $notificationService,
        protected GameCacheService $gameCacheService,
    ) {}

    public function placePrediction(
        User $user,
        string $gameSlug,
        int $optionId,
        int $coinsStaked,
        string $idempotencyKey,
    ): GamePrediction {
        if ($user->isSuspended()) {
            throw new AccessDeniedHttpException('Your account has been suspended.');
        }

        if ($user->admin_user_id) {
            $admin = $user->relationLoaded('admin')
                ? $user->admin
                : $user->admin()->with(['role', 'plan'])->first();
            if (! $admin || ! $admin->isPlanActive()) {
                throw new AccessDeniedHttpException('Your assigned Admin plan is currently inactive or expired.');
            }
            if (! $admin->allowsGame($gameSlug)) {
                throw ValidationException::withMessages([
                    'game' => ['This game is not included in your Admin\'s current plan.'],
                ]);
            }
        }

        $existing = GamePrediction::query()
            ->with(['option', 'round'])
            ->where('idempotency_key', $idempotencyKey)
            ->first();

        if ($existing) {
            return $existing;
        }

        $game = $this->gameCacheService->getGamesCatalog()->firstWhere('slug', $gameSlug)
            ?? Game::query()->with('activeOptions')->where('slug', $gameSlug)->firstOrFail();

        if (! $game->isPlayable()) {
            throw ValidationException::withMessages([
                'game' => ['This game is currently unavailable or paused.'],
            ]);
        }

        if ($coinsStaked < $game->min_coins || $coinsStaked > $game->max_coins) {
            throw ValidationException::withMessages([
                'coins' => ["Stake must be between {$game->min_coins} and {$game->max_coins} Lucky Coins."],
            ]);
        }

        $option = $game->activeOptions->firstWhere('id', $optionId)
            ?? GameOption::query()
                ->where('id', $optionId)
                ->where('game_id', $game->id)
                ->where('is_active', true)
                ->first();

        if (! $option) {
            throw ValidationException::withMessages([
                'option_id' => ['Selected option is invalid or inactive for this game.'],
            ]);
        }

        // Fast-path unlocked lookup when a round already exists; rejects expired rounds cleanly with ROUND_LOCKED
        $round = $this->roundEngineService->ensureOpenRound($game);
        if (! $round || $round->status !== GameRound::STATUS_OPEN || now()->gte($round->locks_at)) {
            throw new RoundLockedException('Round has locked. Wait for the next 60-second round.');
        }

        return DB::transaction(function () use ($user, $game, $option, $round, $coinsStaked, $idempotencyKey): GamePrediction {
            $duplicate = GamePrediction::query()
                ->with(['option', 'round'])
                ->where('idempotency_key', $idempotencyKey)
                ->first();

            if ($duplicate) {
                return $duplicate;
            }

            $tx = $this->walletService->debit(
                user: $user,
                type: CoinTransaction::TYPE_GAME_ENTRY,
                amount: $coinsStaked,
                idempotencyKey: "entry:{$idempotencyKey}",
                referenceType: GameRound::class,
                referenceId: $round->id,
                description: "Entry on {$game->name} Round #{$round->round_number} ({$option->label})",
                metadata: ['game_slug' => $game->slug, 'option_key' => $option->option_key],
            );

            $prediction = GamePrediction::query()->create([
                'round_id' => $round->id,
                'user_id' => $user->id,
                'game_option_id' => $option->id,
                'coins_staked' => $coinsStaked,
                'multiplier_bp_snapshot' => $option->multiplier_bp,
                'potential_reward' => $option->calculateReward($coinsStaked),
                'coins_won' => 0,
                'status' => GamePrediction::STATUS_PENDING,
                'idempotency_key' => $idempotencyKey,
            ]);

            UserProfile::query()->where('user_id', $user->id)->increment('total_games_played');

            // Credit single-level referrer reward once on the invited player's first game entry
            $this->referralService->rewardReferrerOnFirstPlay(
                $user,
                $this->walletService,
                $this->notificationService,
            );

            // Verify openness and increment counters in one final write so concurrent users do not queue behind each other
            $updatedRows = GameRound::query()
                ->where('id', $round->id)
                ->where('status', GameRound::STATUS_OPEN)
                ->where('locks_at', '>', now())
                ->update([
                    'total_predictions' => DB::raw('total_predictions + 1'),
                    'total_coins_staked' => DB::raw('total_coins_staked + '.(int) $coinsStaked),
                    'updated_at' => now(),
                ]);

            if ($updatedRows === 0) {
                throw new RoundLockedException('Round has locked. Wait for the next 60-second round.');
            }

            $round->total_predictions = (int) $round->total_predictions + 1;
            $round->total_coins_staked = (int) $round->total_coins_staked + $coinsStaked;

            $newBalance = (int) $tx->balance_after;
            $prediction->setRelation('option', $option);
            $prediction->setRelation('round', $round);
            $prediction->setAttribute('latest_wallet_balance', $newBalance);

            DB::afterCommit(function () use ($user, $prediction, $newBalance): void {
                event(new PredictionConfirmed($user->id, $prediction, $newBalance));
            });

            return $prediction;
        }, 3);
    }
}
