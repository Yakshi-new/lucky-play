<?php

namespace App\Modules\Auth\Services;

use App\Models\User;
use App\Modules\Admin\Models\SystemSetting;
use App\Modules\Auth\Mail\OtpVerificationMail;
use App\Modules\Auth\Models\EmailOtp;
use App\Modules\Auth\Models\UserProfile;
use App\Modules\Notifications\Services\NotificationService;
use App\Modules\Wallet\Models\CoinTransaction;
use App\Modules\Wallet\Models\CoinWallet;
use App\Modules\Wallet\Services\WalletService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

class OtpService
{
    public function __construct(
        protected WalletService $walletService,
        protected NotificationService $notificationService,
    ) {}

    public function hashOtp(string $code): string
    {
        return hash_hmac('sha256', trim($code), (string) config('app.key'));
    }

    public function sendOtp(
        string $email,
        ?string $fullName = null,
        ?User $currentUser = null,
        string $purpose = 'register_verify',
        ?string $ipAddress = null,
    ): EmailOtp {
        $normalizedEmail = strtolower(trim($email));
        $resendWait = (int) config('luckyplay.otp.resend_wait_seconds', 60);
        $expiryMinutes = (int) config('luckyplay.otp.expiry_minutes', 5);
        $maxAttempts = (int) config('luckyplay.otp.max_attempts', 5);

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

        $recipientName = $fullName ? trim($fullName) : ($currentUser?->name ?? 'LuckyPlay Player');
        Mail::to($normalizedEmail)->queue(new OtpVerificationMail($code, $recipientName, $expiryMinutes));

        return $otp;
    }

    public function verifyOtp(
        string $email,
        string $otpCode,
        ?User $currentUser = null,
        string $purpose = 'register_verify',
        string $tokenName = 'auth-token',
    ): array {
        $normalizedEmail = strtolower(trim($email));

        $otp = EmailOtp::query()
            ->where('email', $normalizedEmail)
            ->where('purpose', $purpose)
            ->whereNull('consumed_at')
            ->latest('id')
            ->first();

        if (! $otp) {
            throw ValidationException::withMessages([
                'otp' => ['No active OTP found for this email. Please request a new code.'],
            ]);
        }

        if ($otp->isExpired()) {
            throw ValidationException::withMessages([
                'otp' => ['This OTP has expired. Please request a new code.'],
            ]);
        }

        if ($otp->hasExhaustedAttempts()) {
            throw ValidationException::withMessages([
                'otp' => ['Maximum OTP verification attempts exceeded. Please request a new code.'],
            ]);
        }

        $expectedHash = $this->hashOtp($otpCode);
        if (! hash_equals($otp->otp_hash, $expectedHash)) {
            $otp->increment('attempts');
            $remaining = max(0, $otp->max_attempts - $otp->attempts);

            throw ValidationException::withMessages([
                'otp' => ["Invalid OTP code. {$remaining} attempts remaining."],
            ]);
        }

        $verifiedBonus = (int) SystemSetting::getValue(
            'registration_bonus_coins',
            config('luckyplay.wallet.email_verification_bonus', 2000)
        );

        return DB::transaction(function () use ($otp, $normalizedEmail, $currentUser, $verifiedBonus, $tokenName): array {
            $lockedOtp = EmailOtp::query()->where('id', $otp->id)->lockForUpdate()->firstOrFail();
            if ($lockedOtp->consumed_at !== null) {
                throw ValidationException::withMessages([
                    'otp' => ['This OTP has already been used.'],
                ]);
            }
            $lockedOtp->forceFill(['consumed_at' => now()])->save();

            $existingRegistered = User::query()
                ->where('email', $normalizedEmail)
                ->lockForUpdate()
                ->first();

            $convertedGuest = false;
            $user = null;

            if ($existingRegistered) {
                if ($existingRegistered->isSuspended()) {
                    throw new AccessDeniedHttpException('Account is suspended.');
                }
                $user = $existingRegistered;
                if ($user->email_verified_at === null) {
                    $user->forceFill([
                        'email_verified_at' => now(),
                        'account_type' => 'registered',
                    ])->save();
                }
            } elseif ($currentUser && $currentUser->isGuest()) {
                $user = User::query()->where('id', $currentUser->id)->lockForUpdate()->firstOrFail();
                if ($user->isSuspended()) {
                    throw new AccessDeniedHttpException('Account is suspended.');
                }

                $displayName = $lockedOtp->full_name ?: $user->name;
                $user->forceFill([
                    'name' => $displayName,
                    'email' => $normalizedEmail,
                    'email_verified_at' => now(),
                    'account_type' => 'registered',
                    'guest_converted_at' => now(),
                ])->save();

                if ($user->profile) {
                    $user->profile->forceFill(['full_name' => $displayName])->save();
                } else {
                    UserProfile::query()->create([
                        'user_id' => $user->id,
                        'full_name' => $displayName,
                        'timezone' => config('luckyplay.display_timezone', 'Asia/Kolkata'),
                    ]);
                }

                if ($user->guestAccount) {
                    $user->guestAccount->forceFill(['converted_at' => now()])->save();
                }

                $convertedGuest = true;
            } else {
                $displayName = $lockedOtp->full_name ?: explode('@', $normalizedEmail)[0];
                $user = User::query()->create([
                    'uuid' => (string) Str::uuid(),
                    'name' => $displayName,
                    'email' => $normalizedEmail,
                    'email_verified_at' => now(),
                    'account_type' => 'registered',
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
            }

            $bonusAwarded = 0;
            if (! $user->verification_bonus_claimed && $verifiedBonus > 0) {
                $user->forceFill(['verification_bonus_claimed' => true])->save();
                $this->walletService->credit(
                    user: $user,
                    type: CoinTransaction::TYPE_REGISTRATION_BONUS,
                    amount: $verifiedBonus,
                    idempotencyKey: "reg_bonus:{$user->id}",
                    referenceType: User::class,
                    referenceId: $user->id,
                    description: 'Email Verification Bonus Lucky Coins',
                );
                $bonusAwarded = $verifiedBonus;

                $this->notificationService->send(
                    user: $user,
                    type: 'registration_bonus',
                    title: 'Email Verified! +2,000 Lucky Coins',
                    message: "Your account is verified and {$verifiedBonus} bonus Lucky Coins have been added to your wallet.",
                    data: ['coins' => $verifiedBonus, 'converted_guest' => $convertedGuest],
                );
            }

            $token = $user->createToken($tokenName)->plainTextToken;

            return [
                'user' => $user->fresh(['profile', 'wallet', 'guestAccount']),
                'token' => $token,
                'bonus_awarded' => $bonusAwarded,
                'converted_guest' => $convertedGuest,
            ];
        });
    }
}
