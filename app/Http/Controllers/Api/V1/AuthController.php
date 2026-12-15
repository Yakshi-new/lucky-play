<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Modules\Auth\Services\GuestAuthService;
use App\Modules\Auth\Services\OtpService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;

class AuthController extends Controller
{
    public function guest(Request $request, GuestAuthService $guestAuthService): JsonResponse
    {
        $validated = $request->validate([
            'device_id' => ['required', 'string', 'min:8', 'max:128'],
        ]);

        $result = $guestAuthService->provisionOrResume($validated['device_id']);

        return response()->json([
            'token' => $result['token'],
            'token_type' => 'Bearer',
            'is_new_guest' => $result['is_new'],
            'initial_coins_awarded' => $result['initial_coins_awarded'],
            'user' => $this->formatUser($result['user']),
        ], $result['is_new'] ? 201 : 200);
    }

    public function sendOtp(Request $request, OtpService $otpService): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'full_name' => ['nullable', 'string', 'min:2', 'max:100'],
            'purpose' => ['nullable', 'in:register_verify,login'],
        ]);

        $currentUser = $this->resolveOptionalSanctumUser($request);
        $otp = $otpService->sendOtp(
            email: $validated['email'],
            fullName: $validated['full_name'] ?? null,
            currentUser: $currentUser,
            purpose: $validated['purpose'] ?? 'register_verify',
            ipAddress: $request->ip(),
        );

        return response()->json([
            'message' => 'A 6-digit verification code has been sent to your email.',
            'expires_at_utc' => $otp->expires_at->toIso8601ZuluString(),
            'resend_available_at_utc' => $otp->resend_available_at->toIso8601ZuluString(),
            'resend_wait_seconds' => (int) config('luckyplay.otp.resend_wait_seconds', 60),
        ]);
    }

    public function verifyOtp(Request $request, OtpService $otpService): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'otp' => ['required', 'digits:6'],
            'purpose' => ['nullable', 'in:register_verify,login'],
        ]);

        $currentUser = $this->resolveOptionalSanctumUser($request);
        $result = $otpService->verifyOtp(
            email: $validated['email'],
            otpCode: $validated['otp'],
            currentUser: $currentUser,
            purpose: $validated['purpose'] ?? 'register_verify',
        );

        return response()->json([
            'message' => $result['converted_guest']
                ? 'Guest account upgraded and email verified!'
                : 'Email verified successfully!',
            'token' => $result['token'],
            'token_type' => 'Bearer',
            'bonus_awarded' => $result['bonus_awarded'],
            'converted_guest' => $result['converted_guest'],
            'user' => $this->formatUser($result['user']),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()?->currentAccessToken()?->delete();

        return response()->json(['message' => 'Logged out successfully.']);
    }

    protected function resolveOptionalSanctumUser(Request $request): ?\App\Models\User
    {
        if ($request->user()) {
            return $request->user();
        }

        $bearer = $request->bearerToken();
        if (! $bearer) {
            return null;
        }

        $accessToken = PersonalAccessToken::findToken($bearer);

        return $accessToken?->tokenable instanceof \App\Models\User ? $accessToken->tokenable : null;
    }

    public static function formatUser(\App\Models\User $user): array
    {
        $user->loadMissing(['profile', 'wallet', 'guestAccount']);

        return [
            'id' => $user->id,
            'uuid' => $user->uuid,
            'name' => $user->name,
            'full_name' => $user->profile?->full_name ?? $user->name,
            'email' => $user->email,
            'account_type' => $user->account_type,
            'is_guest' => $user->isGuest(),
            'is_verified' => $user->email_verified_at !== null,
            'verification_bonus_claimed' => $user->verification_bonus_claimed,
            'status' => $user->status,
            'wallet_balance' => (int) ($user->wallet?->balance ?? 0),
            'stats' => [
                'total_games_played' => (int) ($user->profile?->total_games_played ?? 0),
                'total_wins' => (int) ($user->profile?->total_wins ?? 0),
            ],
            'guest_uuid' => $user->guestAccount?->guest_uuid,
        ];
    }
}
