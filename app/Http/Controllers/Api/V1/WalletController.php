<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Modules\Games\Services\RoundEngineService;
use App\Modules\Wallet\Models\CoinTransaction;
use App\Modules\Wallet\Services\DailyRewardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WalletController extends Controller
{
    public function show(Request $request, DailyRewardService $dailyRewardService, RoundEngineService $roundEngineService): JsonResponse
    {
        $roundEngineService->tickExpiredRoundsIfNeeded();
        $user = $request->user()->load('wallet');
        $typeFilter = $request->query('type');
        $creditsOnly = $request->boolean('credits_only');

        $transactions = CoinTransaction::query()
            ->where('user_id', $user->id)
            ->when($creditsOnly, fn ($q) => $q->where('amount', '>', 0))
            ->when($typeFilter, fn ($q) => $q->where('type', $typeFilter))
            ->latest('id')
            ->paginate(20);

        $transactions->getCollection()->transform(fn (CoinTransaction $tx) => [
            'id' => $tx->id,
            'uuid' => $tx->uuid,
            'type' => $tx->type,
            'amount' => $tx->amount,
            'balance_before' => $tx->balance_before,
            'balance_after' => $tx->balance_after,
            'description' => $tx->description,
            'created_at_utc' => $tx->created_at?->toIso8601ZuluString(),
            'created_at_ist' => $tx->created_at?->setTimezone('Asia/Kolkata')->format('d M Y, h:i A'),
        ]);

        $totalCredited = (int) CoinTransaction::query()
            ->where('user_id', $user->id)
            ->where('amount', '>', 0)
            ->sum('amount');

        $winningAmount = (int) CoinTransaction::query()
            ->where('user_id', $user->id)
            ->where('type', CoinTransaction::TYPE_GAME_REWARD)
            ->where('amount', '>', 0)
            ->sum('amount');

        $referralAmount = (int) CoinTransaction::query()
            ->where('user_id', $user->id)
            ->where('idempotency_key', 'like', 'player_ref_reward:%')
            ->where('amount', '>', 0)
            ->sum('amount');

        $bonusAmount = max(0, $totalCredited - $winningAmount - $referralAmount);

        return response()->json([
            'wallet' => [
                'balance' => (int) ($user->wallet?->balance ?? 0),
                'lifetime_credited' => (int) ($user->wallet?->lifetime_credited ?? 0),
                'lifetime_debited' => (int) ($user->wallet?->lifetime_debited ?? 0),
                'coin_name' => config('luckyplay.coin_name', 'Lucky Coins'),
                'redeemable' => false,
            ],
            'credit_report' => [
                'total_amount' => $totalCredited,
                'winning_amount' => $winningAmount,
                'referral_amount' => $referralAmount,
                'bonus_amount' => $bonusAmount,
            ],
            'daily_reward' => $dailyRewardService->status($user),
            'transactions' => $transactions,
        ]);
    }

    public function claimDailyReward(Request $request, DailyRewardService $dailyRewardService): JsonResponse
    {
        $reward = $dailyRewardService->claim($request->user());
        $wallet = $request->user()->wallet()->first();

        return response()->json([
            'message' => "Claimed {$reward->coins_awarded} Lucky Coins!",
            'coins_awarded' => $reward->coins_awarded,
            'streak_day' => $reward->streak_day,
            'wallet_balance' => (int) ($wallet?->balance ?? 0),
        ]);
    }
}
