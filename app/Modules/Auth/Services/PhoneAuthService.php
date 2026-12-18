<?php

namespace App\Modules\Auth\Services;

use App\Models\User;
use App\Modules\Admin\Models\SystemSetting;
use App\Modules\Admin\Services\ReferralService;
use App\Modules\Auth\Models\UserProfile;
use App\Modules\Notifications\Services\NotificationService;
use App\Modules\Wallet\Models\CoinTransaction;
use App\Modules\Wallet\Models\CoinWallet;
use App\Modules\Wallet\Services\WalletService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

class PhoneAuthService
{
    public function __construct(
        protected ReferralService $referralService,
        protected NotificationService $notificationService,
        protected WalletService $walletService,
    ) {}

    public function normalizePhone(string $raw): string
    {
        $digits = preg_replace('/\D+/', '', trim($raw)) ?? '';

        if (strlen($digits) === 10) {
            return '+91'.$digits;
        }

        if (strlen($digits) >= 11 && strlen($digits) <= 15) {
            return '+'.$digits;
        }

        throw ValidationException::withMessages([
            'phone' => ['Enter a valid 10 to 15 digit mobile number.'],
        ]);
    }

    /**
     * @return array{user: User, token: string}
     */
    public function register(
        string $fullName,
        string $rawPhone,
        string $pin,
        ?string $referralCode = null,
        ?string $email = null,
        ?Request $request = null,
        string $tokenName = 'auth-phone',
    ): array {
        $phone = $this->normalizePhone($rawPhone);
        $normalizedEmail = $email ? strtolower(trim($email)) : null;

        $target = $this->referralService->resolveTargetByCode($referralCode);
        $admin = $target['admin'];
        $referrer = $target['referrer'];
        $codeUsed = $target['code_used'];
        $joinBonus = max(0, (int) SystemSetting::getValue('join_bonus_coins', config('luckyplay.wallet.join_bonus_coins', 100)));

        if (User::query()->where('phone', $phone)->exists()) {
            throw ValidationException::withMessages([
                'phone' => ['An account with this mobile number already exists. Please sign in instead.'],
            ]);
        }

        if ($normalizedEmail && User::query()->where('email', $normalizedEmail)->exists()) {
            throw ValidationException::withMessages([
                'email' => ['This email address is already registered.'],
            ]);
        }

        $result = DB::transaction(function () use ($fullName, $phone, $pin, $normalizedEmail, $admin, $referrer, $codeUsed, $joinBonus, $tokenName): array {
            $cleanName = trim($fullName);

            $user = User::query()->create([
                'uuid' => (string) Str::uuid(),
                'name' => $cleanName,
                'email' => $normalizedEmail,
                'phone' => $phone,
                'phone_verified_at' => now(),
                'password' => Hash::make($pin),
                'account_type' => 'registered',
                'auth_method' => 'phone',
                'admin_user_id' => $admin->id,
                'referral_code_used' => $codeUsed,
                'referred_by_user_id' => $referrer?->id,
                'status' => 'active',
            ]);

            UserProfile::query()->create([
                'user_id' => $user->id,
                'full_name' => $cleanName,
                'timezone' => config('luckyplay.display_timezone', 'Asia/Kolkata'),
            ]);

            CoinWallet::query()->create([
                'user_id' => $user->id,
                'balance' => 0,
                'lifetime_credited' => 0,
                'lifetime_debited' => 0,
                'version' => 1,
            ]);

            if ($joinBonus > 0) {
                $this->walletService->credit(
                    user: $user,
                    type: CoinTransaction::TYPE_REGISTRATION_BONUS,
                    amount: $joinBonus,
                    idempotencyKey: 'join_bonus:'.$user->id,
                    description: 'Welcome Join Bonus (+'.$joinBonus.' Lucky Coins)',
                    metadata: ['source' => 'phone_register', 'referral_code_used' => $codeUsed],
                );
            }

            $this->notificationService->send(
                user: $user,
                type: 'account_welcome',
                title: 'Welcome to '.($admin->brand_name ?: $admin->name).'!',
                message: $joinBonus > 0
                    ? "Your player account is ready under {$codeUsed}. You received +{$joinBonus} Welcome Lucky Coins!"
                    : "Your player account is registered under {$codeUsed}.",
                data: ['admin_id' => $admin->id, 'referral_code' => $codeUsed, 'join_bonus' => $joinBonus],
            );

            $token = $user->createToken($tokenName)->plainTextToken;

            return [
                'user' => $user->fresh(['profile', 'wallet', 'admin.plan', 'referredBy']),
                'token' => $token,
                'bonus_awarded' => $joinBonus,
            ];
        });

        if ($request) {
            $this->referralService->markClaimed($admin, $result['user'], $request);
        }

        return $result;
    }

    /**
     * @return array{user: User, token: string}
     */
    public function login(
        string $rawPhone,
        string $pin,
        string $tokenName = 'auth-phone',
    ): array {
        $phone = $this->normalizePhone($rawPhone);
        $lockKey = 'phone_pin_attempts:'.$phone;

        if (RateLimiter::tooManyAttempts($lockKey, 5)) {
            $seconds = RateLimiter::availableIn($lockKey);
            throw new TooManyRequestsHttpException(
                max(1, $seconds),
                "Too many failed PIN attempts. Try again in {$seconds} seconds."
            );
        }

        $user = User::query()
            ->with(['profile', 'wallet', 'admin.plan'])
            ->where('phone', $phone)
            ->first();

        if (! $user || ! $user->password || ! Hash::check($pin, $user->password)) {
            RateLimiter::hit($lockKey, 900);
            throw ValidationException::withMessages([
                'phone' => ['Invalid mobile number or PIN/password.'],
            ]);
        }

        RateLimiter::clear($lockKey);

        if ($user->isSuspended()) {
            throw new AccessDeniedHttpException('Your account has been suspended.');
        }

        if ($user->admin_user_id && (! $user->admin || ! $user->admin->is_active)) {
            throw new AccessDeniedHttpException('Your assigned Admin account is currently suspended.');
        }

        $token = $user->createToken($tokenName)->plainTextToken;

        return [
            'user' => $user,
            'token' => $token,
        ];
    }
}
