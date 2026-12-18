<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Modules\Admin\Models\SystemSetting;
use App\Modules\Games\Services\RoundEngineService;
use App\Modules\Notifications\Models\PlayerNotification;
use App\Modules\Wallet\Models\CoinTransaction;
use App\Modules\Wallet\Services\DailyRewardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ProfileController extends Controller
{
    public function me(Request $request, DailyRewardService $dailyRewardService, RoundEngineService $roundEngineService): JsonResponse
    {
        $roundEngineService->tickExpiredRoundsIfNeeded();
        $user = $request->user()->load(['profile', 'wallet', 'guestAccount']);
        $unreadCount = PlayerNotification::query()
            ->where('user_id', $user->id)
            ->whereNull('read_at')
            ->count();

        return response()->json([
            'user' => AuthController::formatUser($user),
            'unread_notifications' => $unreadCount,
            'daily_reward' => $dailyRewardService->status($user),
            'server_time_utc' => now()->toIso8601ZuluString(),
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'full_name' => ['required', 'string', 'min:2', 'max:100'],
            'preferences' => ['nullable', 'array'],
        ]);

        $user = $request->user();
        $user->forceFill(['name' => $validated['full_name']])->save();

        if ($user->profile) {
            $user->profile->forceFill([
                'full_name' => $validated['full_name'],
                'preferences' => $validated['preferences'] ?? $user->profile->preferences,
            ])->save();
        }

        return response()->json([
            'message' => 'Profile updated.',
            'user' => AuthController::formatUser($user->fresh(['profile', 'wallet', 'guestAccount'])),
        ]);
    }

    public function referrals(Request $request): JsonResponse
    {
        $user = $request->user();
        $enabled = (bool) SystemSetting::getValue('player_referral_enabled', config('luckyplay.player_referrals.enabled', true));
        $bonusPerReferral = (int) SystemSetting::getValue('player_referral_bonus_coins', config('luckyplay.player_referrals.bonus_coins', 50));
        $dailyCap = (int) SystemSetting::getValue('player_referral_daily_cap', config('luckyplay.player_referrals.daily_cap', 10));

        $invitees = $user->referrals()
            ->select(['id', 'name', 'referral_rewarded_at', 'created_at'])
            ->latest('id')
            ->limit(25)
            ->get();

        $totalInvited = $user->referrals()->count();
        $rewardedCount = $user->referrals()->whereNotNull('referral_rewarded_at')->count();
        $totalEarned = (int) CoinTransaction::query()
            ->where('user_id', $user->id)
            ->where('idempotency_key', 'like', 'player_ref_reward:%')
            ->sum('amount');

        return response()->json([
            'enabled' => $enabled,
            'referral_code' => $user->player_referral_code,
            'referral_url' => $user->player_referral_code ? route('referral.landing', $user->player_referral_code) : null,
            'bonus_per_referral' => $bonusPerReferral,
            'daily_cap' => $dailyCap,
            'total_invited' => $totalInvited,
            'rewarded_count' => $rewardedCount,
            'total_earned_coins' => $totalEarned,
            'invitees' => $invitees->map(fn ($inv) => [
                'name' => Str::of($inv->name)->explode(' ')->first() ?: 'Player',
                'status' => $inv->referral_rewarded_at ? 'rewarded' : 'pending_first_play',
                'earned_coins' => $inv->referral_rewarded_at ? $bonusPerReferral : 0,
                'joined_at_ist' => $inv->created_at?->setTimezone('Asia/Kolkata')->format('d M Y'),
            ])->values(),
        ]);
    }
}
