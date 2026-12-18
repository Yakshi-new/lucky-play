<?php

namespace App\Modules\Games\Services;

use App\Models\User;
use App\Modules\Admin\Services\ReferralService;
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
            $admin = $user->admin()->with(['role', 'plan'])->first();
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

        $game = Game::query()->where('slug', $gameSlug)->firstOrFail();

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

        $option = GameOption::query()
            ->where('id', $optionId)
            ->where('game_id', $game->id)
            ->where('is_active', true)
            ->first();

        if (! $option) {
            throw ValidationException::withMessages([
                'option_id' => ['Selected option is invalid or inactive for this game.'],
            ]);
        }

        // Ensure an open round exists before entering transaction if game just started
        $this->roundEngineService->ensureOpenRound($game);

        return DB::transaction(function () use ($user, $game, $option, $coinsStaked, $idempotencyKey): GamePrediction {
            $duplicate = GamePrediction::query()
                ->where('idempotency_key', $idempotencyKey)
                ->first();

            if ($duplicate) {
                return $duplicate->load(['option', 'round']);
            }

            $round = GameRound::query()
                ->where('game_id', $game->id)
                ->where('status', GameRound::STATUS_OPEN)
                ->latest('round_number')
                ->lockForUpdate()
                ->first();

            if (! $round || now()->gte($round->locks_at)) {
                throw new RoundLockedException('Round has locked. Wait for the next 60-second round.');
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

            $round->increment('total_predictions');
            $round->increment('total_coins_staked', $coinsStaked);
            $user->profile?->increment('total_games_played');

            // Credit single-level referrer reward once on the invited player's first game entry
            $this->referralService->rewardReferrerOnFirstPlay(
                $user,
                $this->walletService,
                $this->notificationService,
            );

            $newBalance = (int) $tx->balance_after;
            DB::afterCommit(function () use ($user, $prediction, $newBalance): void {
                event(new PredictionConfirmed($user->id, $prediction, $newBalance));
            });

            return $prediction->load(['option', 'round']);
        }, 3);
    }
}
