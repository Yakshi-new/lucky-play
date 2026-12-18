<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Admin\Services\ReferralService;
use App\Modules\Auth\Services\OtpService;
use App\Modules\Auth\Services\PhoneAuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;

class AuthController extends Controller
{
    public function guest(): JsonResponse
    {
        return response()->json([
            'error_code' => 'ADMIN_REFERRAL_REQUIRED',
            'message' => 'Open guest play is disabled. Register or sign in with your Mobile Number or Email under an Admin referral code.',
        ], 403);
    }

    public function phoneRegister(Request $request, PhoneAuthService $phoneAuthService): JsonResponse
    {
        $validated = $request->validate([
            'full_name' => ['required', 'string', 'min:2', 'max:100'],
            'phone' => ['required', 'string', 'min:10', 'max:20'],
            'pin' => ['required', 'string', 'min:4', 'max:32'],
            'referral_code' => ['nullable', 'string', 'min:3', 'max:24'],
            'email' => ['nullable', 'email', 'max:255'],
        ]);

        $result = $phoneAuthService->register(
            fullName: $validated['full_name'],
            rawPhone: $validated['phone'],
            pin: $validated['pin'],
            referralCode: $validated['referral_code'] ?? null,
            email: $validated['email'] ?? null,
            request: $request,
            tokenName: 'android-phone',
        );

        return response()->json([
            'message' => 'Account registered successfully.',
            'token' => $result['token'],
            'token_type' => 'Bearer',
            'user' => self::formatUser($result['user']),
        ], 201);
    }

    public function phoneLogin(Request $request, PhoneAuthService $phoneAuthService): JsonResponse
    {
        $validated = $request->validate([
            'phone' => ['required', 'string', 'min:10', 'max:20'],
            'pin' => ['required', 'string', 'min:4', 'max:32'],
        ]);

        $result = $phoneAuthService->login(
            rawPhone: $validated['phone'],
            pin: $validated['pin'],
            tokenName: 'android-phone',
        );

        return response()->json([
            'message' => 'Signed in successfully.',
            'token' => $result['token'],
            'token_type' => 'Bearer',
            'user' => self::formatUser($result['user']),
        ]);
    }

    public function sendOtp(Request $request, OtpService $otpService): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'full_name' => ['nullable', 'string', 'min:2', 'max:100'],
            'purpose' => ['nullable', 'in:register_verify,login'],
            'referral_code' => ['nullable', 'string', 'min:3', 'max:24'],
        ]);

        $currentUser = $this->resolveOptionalSanctumUser($request);
        $otp = $otpService->sendOtp(
            email: $validated['email'],
            fullName: $validated['full_name'] ?? null,
            currentUser: $currentUser,
            purpose: $validated['purpose'] ?? 'login',
            ipAddress: $request->ip(),
            referralCode: $validated['referral_code'] ?? null,
        );

        return response()->json([
            'message' => 'A 6-digit security code has been sent to your email.',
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
            'referral_code' => ['nullable', 'string', 'min:3', 'max:24'],
        ]);

        $currentUser = $this->resolveOptionalSanctumUser($request);
        $result = $otpService->verifyOtp(
            email: $validated['email'],
            otpCode: $validated['otp'],
            currentUser: $currentUser,
            purpose: $validated['purpose'] ?? 'login',
            tokenName: 'android-email',
            referralCode: $validated['referral_code'] ?? null,
            request: $request,
        );

        return response()->json([
            'message' => 'Signed in successfully!',
            'token' => $result['token'],
            'token_type' => 'Bearer',
            'bonus_awarded' => (int) ($result['bonus_awarded'] ?? 0),
            'converted_guest' => false,
            'user' => self::formatUser($result['user']),
        ]);
    }

    public function referralInfo(string $code, ReferralService $referralService): JsonResponse
    {
        $target = $referralService->findActiveLandingTarget($code);
        if (! $target) {
            return response()->json([
                'valid' => false,
                'message' => 'Referral code is invalid or inactive.',
            ], 404);
        }

        return response()->json([
            'valid' => true,
            'type' => $target['type'],
            'referral_code' => $target['referral_code'],
            'admin_name' => $target['display_name'],
            'plan_name' => $target['admin']->plan?->name,
        ]);
    }

    public function resolvePendingReferral(Request $request, ReferralService $referralService): JsonResponse
    {
        $attribution = $referralService->resolvePendingAttribution($request);
        if (! $attribution || ! $attribution->admin) {
            return response()->json(['found' => false]);
        }

        return response()->json([
            'found' => true,
            'referral_code' => $attribution->referral_code ?: $attribution->admin->referral_code,
            'admin_name' => $attribution->admin->brand_name ?: $attribution->admin->name,
            'plan_name' => $attribution->admin->plan?->name,
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()?->currentAccessToken()?->delete();

        return response()->json(['message' => 'Logged out successfully.']);
    }

    protected function resolveOptionalSanctumUser(Request $request): ?User
    {
        $user = $request->user('sanctum') ?? $request->user('web');
        if ($user instanceof User) {
            return $user;
        }

        $bearer = $request->bearerToken();
        if (! $bearer) {
            return null;
        }

        $accessToken = PersonalAccessToken::findToken($bearer);

        return $accessToken?->tokenable instanceof User ? $accessToken->tokenable : null;
    }

    public static function formatUser(User $user): array
    {
        $user->loadMissing(['profile', 'wallet', 'guestAccount', 'admin.plan', 'referredBy:id,name,player_referral_code']);

        return [
            'id' => $user->id,
            'uuid' => $user->uuid,
            'name' => $user->name,
            'full_name' => $user->profile?->full_name ?? $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'auth_method' => $user->auth_method ?? 'email',
            'account_type' => $user->account_type,
            'is_guest' => $user->isGuest(),
            'is_verified' => ($user->email_verified_at !== null || $user->phone_verified_at !== null),
            'verification_bonus_claimed' => $user->verification_bonus_claimed,
            'admin_id' => $user->admin_user_id,
            'admin_referral_code' => $user->admin?->referral_code ?? $user->referral_code_used,
            'admin_brand_name' => $user->admin?->brand_name ?: $user->admin?->name,
            'player_referral_code' => $user->player_referral_code,
            'player_referral_url' => $user->player_referral_code ? route('referral.landing', $user->player_referral_code) : null,
            'referred_by_name' => $user->referredBy?->name,
            'allowed_game_slugs' => $user->admin?->plan?->allowed_game_slugs,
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
