<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Modules\Games\Services\RoundEngineService;
use App\Modules\Notifications\Models\PlayerNotification;
use App\Modules\Wallet\Services\DailyRewardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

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
}
