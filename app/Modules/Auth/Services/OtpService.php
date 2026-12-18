<?php

namespace App\Modules\Auth\Services;

use App\Models\User;
use App\Modules\Admin\Models\SystemSetting;
use App\Modules\Admin\Services\ReferralService;
use App\Modules\Auth\Mail\OtpVerificationMail;
use App\Modules\Auth\Models\EmailOtp;
use App\Modules\Auth\Models\UserProfile;
use App\Modules\Notifications\Services\NotificationService;
use App\Modules\Wallet\Models\CoinTransaction;
use App\Modules\Wallet\Models\CoinWallet;
use App\Modules\Wallet\Services\WalletService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

class OtpService
{
    public function __construct(
        protected NotificationService $notificationService,
        protected ReferralService $referralService,
        protected WalletService $walletService,
    ) {}

    public function hashOtp(string $code): string
    {
        return hash_hmac('sha256', trim($code), (string) config('app.key'));
    }

    public function sendOtp(
        string $email,
        ?string $fullName = null,
        ?User $currentUser = null,
        string $purpose = 'login',
        ?string $ipAddress = null,
        ?string $referralCode = null,
    ): EmailOtp {
        $normalizedEmail = strtolower(trim($email));
        $resendWait = (int) config('luckyplay.otp.resend_wait_seconds', 60);
        $expiryMinutes = (int) config('luckyplay.otp.expiry_minutes', 5);
        $maxAttempts = (int) config('luckyplay.otp.max_attempts', 5);

        $existingUser = User::query()->where('email', $normalizedEmail)->first();

        if (! $existingUser && config('luckyplay.require_admin_referral', true)) {
            $this->referralService->resolveValidAdminOrFail($referralCode);
        }

        $latest = EmailOtp::query()
            ->where('email', $normalizedEmail)
            ->where('purpose', $purpose)
            ->whereNull('consumed_at')
            ->latest('id')
            ->first();

        if ($latest && $latest->resend_available_at->isFuture()) {
            $secondsLeft = (int) ceil(now()->diffInSeconds($latest->resend_available_at, false));
            throw new TooManyRequestsHttpException(
                max(1, $secondsLeft),
                "Please wait {$secondsLeft} seconds before requesting another OTP."
            );
        }

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $otp = DB::transaction(function () use (
            $normalizedEmail,
            $fullName,
            $currentUser,
            $purpose,
            $ipAddress,
            $code,
            $expiryMinutes,
            $resendWait,
            $maxAttempts
        ): EmailOtp {
            EmailOtp::query()
                ->where('email', $normalizedEmail)
                ->where('purpose', $purpose)
                ->whereNull('consumed_at')
                ->update(['consumed_at' => now()]);

            return EmailOtp::query()->create([
                'user_id' => $currentUser?->id,
                'email' => $normalizedEmail,
                'purpose' => $purpose,
                'full_name' => $fullName ? trim($fullName) : null,
                'otp_hash' => $this->hashOtp($code),
                'attempts' => 0,
                'max_attempts' => $maxAttempts,
                'expires_at' => now()->addMinutes($expiryMinutes),
                'resend_available_at' => now()->addSeconds($resendWait),
                'ip_address' => $ipAddress,
            ]);
        });

        $recipientName = $fullName ? trim($fullName) : ($existingUser?->name ?? $currentUser?->name ?? 'LuckyPlay Player');
        Mail::to($normalizedEmail)->queue(new OtpVerificationMail($code, $recipientName, $expiryMinutes, $purpose));

        return $otp;
    }

    public function verifyOtp(
        string $email,
        string $otpCode,
        ?User $currentUser = null,
        string $purpose = 'login',
        string $tokenName = 'auth-token',
        ?string $referralCode = null,
        ?Request $request = null,
    ): array {
        $normalizedEmail = strtolower(trim($email));
        $expectedHash = $this->hashOtp($otpCode);

        $existingRegistered = User::query()->with('admin')->where('email', $normalizedEmail)->first();
        $assignedTarget = null;
        if (! $existingRegistered && config('luckyplay.require_admin_referral', true)) {
            $assignedTarget = $this->referralService->resolveTargetByCode($referralCode);
        } elseif (! $existingRegistered && $referralCode) {
            $assignedTarget = $this->referralService->resolveTargetByCode($referralCode);
        }

        $assignedAdmin = $assignedTarget['admin'] ?? null;
        $assignedReferrer = $assignedTarget['referrer'] ?? null;
        $assignedCodeUsed = $assignedTarget['code_used'] ?? null;
        $joinBonus = max(0, (int) SystemSetting::getValue('join_bonus_coins', config('luckyplay.wallet.join_bonus_coins', 100)));

        // Atomic locked verification & attempt counter inside committed DB transaction
        $outcome = DB::transaction(function () use ($normalizedEmail, $purpose, $expectedHash, $assignedAdmin, $assignedReferrer, $assignedCodeUsed, $joinBonus, $tokenName): array {
            $otp = EmailOtp::query()
                ->where('email', $normalizedEmail)
                ->where('purpose', $purpose)
                ->whereNull('consumed_at')
                ->latest('id')
                ->lockForUpdate()
                ->first();

            if (! $otp) {
                return ['error' => 'No active OTP found for this email. Please request a new code.'];
            }

            if ($otp->isExpired()) {
                return ['error' => 'This OTP has expired. Please request a new code.'];
            }

            if ($otp->hasExhaustedAttempts()) {
                return ['error' => 'Maximum OTP verification attempts exceeded. Please request a new code.'];
            }

            if (! hash_equals($otp->otp_hash, $expectedHash)) {
                $otp->increment('attempts');
                $remaining = max(0, $otp->max_attempts - $otp->attempts);

                return ['error' => "Invalid OTP code. {$remaining} attempts remaining."];
            }

            $otp->forceFill(['consumed_at' => now()])->save();

            $existingUser = User::query()
                ->with('admin')
                ->where('email', $normalizedEmail)
                ->lockForUpdate()
                ->first();

            $awardedBonus = 0;

            if ($existingUser) {
                if ($existingUser->isSuspended()) {
                    throw new AccessDeniedHttpException('Account is suspended.');
                }
                if ($existingUser->admin_user_id && (! $existingUser->admin || ! $existingUser->admin->is_active)) {
                    throw new AccessDeniedHttpException('Your assigned Admin account is currently suspended.');
                }

                if ($existingUser->email_verified_at === null || $existingUser->account_type !== 'registered') {
                    $existingUser->forceFill([
                        'email_verified_at' => now(),
                        'account_type' => 'registered',
                    ])->save();
                }

                $user = $existingUser;
            } else {
                $displayName = $otp->full_name ?: explode('@', $normalizedEmail)[0];
                $user = User::query()->create([
                    'uuid' => (string) Str::uuid(),
                    'name' => $displayName,
                    'email' => $normalizedEmail,
                    'email_verified_at' => now(),
                    'account_type' => 'registered',
                    'auth_method' => 'email',
                    'admin_user_id' => $assignedAdmin?->id,
                    'referral_code_used' => $assignedCodeUsed,
                    'referred_by_user_id' => $assignedReferrer?->id,
                    'status' => 'active',
                ]);

                UserProfile::query()->create([
                    'user_id' => $user->id,
                    'full_name' => $displayName,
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
                        metadata: ['source' => 'email_otp_register', 'referral_code_used' => $assignedCodeUsed],
                    );
                    $awardedBonus = $joinBonus;
                }

                if ($assignedAdmin) {
                    $this->notificationService->send(
                        user: $user,
                        type: 'account_welcome',
                        title: 'Welcome to '.($assignedAdmin->brand_name ?: $assignedAdmin->name).'!',
                        message: $awardedBonus > 0
                            ? "Your email account is ready under {$assignedCodeUsed}. You received +{$awardedBonus} Welcome Lucky Coins!"
                            : "Your email account is registered under {$assignedCodeUsed}.",
                        data: ['admin_id' => $assignedAdmin->id, 'referral_code' => $assignedCodeUsed, 'join_bonus' => $awardedBonus],
                    );
                }
            }

            $token = $user->createToken($tokenName)->plainTextToken;

            return [
                'error' => null,
                'user' => $user->fresh(['profile', 'wallet', 'admin.plan', 'referredBy']),
                'token' => $token,
                'bonus_awarded' => $awardedBonus,
                'converted_guest' => false,
            ];
        });

        if (! empty($outcome['error'])) {
            throw ValidationException::withMessages([
                'otp' => [$outcome['error']],
            ]);
        }

        if ($request && $assignedAdmin) {
            $this->referralService->markClaimed($assignedAdmin, $outcome['user'], $request);
        }

        return [
            'user' => $outcome['user'],
            'token' => $outcome['token'],
            'bonus_awarded' => (int) ($outcome['bonus_awarded'] ?? 0),
            'converted_guest' => false,
        ];
    }
}
