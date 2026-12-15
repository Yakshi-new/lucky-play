<?php

namespace App\Modules\Wallet\Services;

use App\Models\User;
use App\Modules\Admin\Models\SystemSetting;
use App\Modules\Notifications\Services\NotificationService;
use App\Modules\Wallet\Models\CoinTransaction;
use App\Modules\Wallet\Models\DailyReward;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class DailyRewardService
{
    public function __construct(
        protected WalletService $walletService,
        protected NotificationService $notificationService,
    ) {}

    public function status(User $user): array
    {
        $tz = config('luckyplay.display_timezone', 'Asia/Kolkata');
        $today = Carbon::now($tz)->toDateString();
        $yesterday = Carbon::now($tz)->subDay()->toDateString();

        $claimedToday = DailyReward::query()
            ->where('user_id', $user->id)
            ->whereDate('reward_date', $today)
            ->first();

        $yesterdayReward = DailyReward::query()
            ->where('user_id', $user->id)
            ->whereDate('reward_date', $yesterday)
            ->first();

        $rewardAmount = (int) SystemSetting::getValue('daily_reward_coins', config('luckyplay.wallet.daily_reward_coins', 100));

        return [
            'can_claim' => $claimedToday === null,
            'today_date_ist' => $today,
            'reward_amount' => $rewardAmount,
            'current_streak' => $claimedToday?->streak_day ?? ($yesterdayReward?->streak_day ?? 0),
            'last_claimed_at' => $claimedToday?->created_at?->toIso8601ZuluString(),
        ];
    }

    public function claim(User $user): DailyReward
    {
        $tz = config('luckyplay.display_timezone', 'Asia/Kolkata');
        $today = Carbon::now($tz)->toDateString();
        $yesterday = Carbon::now($tz)->subDay()->toDateString();
        $rewardAmount = (int) SystemSetting::getValue('daily_reward_coins', config('luckyplay.wallet.daily_reward_coins', 100));

        return DB::transaction(function () use ($user, $today, $yesterday, $rewardAmount): DailyReward {
            $existing = DailyReward::query()
                ->where('user_id', $user->id)
                ->whereDate('reward_date', $today)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                throw new ConflictHttpException('Daily reward already claimed for today.');
            }

            $yesterdayReward = DailyReward::query()
                ->where('user_id', $user->id)
                ->whereDate('reward_date', $yesterday)
                ->first();

            $streakDay = $yesterdayReward ? ($yesterdayReward->streak_day + 1) : 1;

            $tx = $this->walletService->credit(
                user: $user,
                type: CoinTransaction::TYPE_DAILY_REWARD,
                amount: $rewardAmount,
                idempotencyKey: "daily_reward:{$user->id}:{$today}",
                referenceType: DailyReward::class,
                description: "Daily Lucky Coins reward (Day {$streakDay})",
                metadata: ['reward_date' => $today, 'streak_day' => $streakDay],
            );

            $reward = DailyReward::query()->create([
                'user_id' => $user->id,
                'reward_date' => $today,
                'coins_awarded' => $rewardAmount,
                'streak_day' => $streakDay,
                'coin_transaction_id' => $tx->id,
            ]);

            $this->notificationService->send(
                user: $user,
                type: 'daily_reward',
                title: 'Daily Reward Claimed!',
                message: "You received {$rewardAmount} Lucky Coins for Day {$streakDay}.",
                data: ['coins' => $rewardAmount, 'streak_day' => $streakDay],
            );

            return $reward;
        });
    }
}
