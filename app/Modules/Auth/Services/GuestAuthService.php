<?php

namespace App\Modules\Auth\Services;

use App\Models\User;
use App\Modules\Admin\Models\SystemSetting;
use App\Modules\Auth\Models\GuestAccount;
use App\Modules\Auth\Models\UserProfile;
use App\Modules\Notifications\Services\NotificationService;
use App\Modules\Wallet\Models\CoinTransaction;
use App\Modules\Wallet\Models\CoinWallet;
use App\Modules\Wallet\Services\WalletService;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class GuestAuthService
{
    public function __construct(
        protected WalletService $walletService,
        protected NotificationService $notificationService,
    ) {}

    public function fingerprintHash(string $deviceId): string
    {
        return hash_hmac('sha256', trim($deviceId), (string) config('luckyplay.guest_fingerprint_key'));
    }

    /**
     * Automatically provision a guest account with 500 Lucky Coins once per device, or resume existing.
     */
    public function provisionOrResume(string $deviceId, string $tokenName = 'android-device'): array
    {
        $fingerprint = $this->fingerprintHash($deviceId);
        $initialCoins = (int) SystemSetting::getValue('guest_initial_coins', config('luckyplay.wallet.initial_guest_coins', 500));

        try {
            return DB::transaction(function () use ($fingerprint, $initialCoins, $tokenName): array {
                $guestAccount = GuestAccount::query()
                    ->where('device_fingerprint_hash', $fingerprint)
                    ->lockForUpdate()
                    ->first();

                if ($guestAccount) {
                    $user = User::query()->findOrFail($guestAccount->user_id);

                    if ($user->isSuspended()) {
                        throw new AccessDeniedHttpException('Account is suspended.');
                    }

                    $guestAccount->forceFill(['last_seen_at' => now()])->save();
                    $token = $user->createToken($tokenName)->plainTextToken;

                    return [
                        'user' => $user->load(['profile', 'wallet', 'guestAccount']),
                        'token' => $token,
                        'is_new' => false,
                        'initial_coins_awarded' => 0,
                    ];
                }

                $guestUuid = (string) Str::uuid();
                $shortTag = strtoupper(substr(str_replace('-', '', $guestUuid), 0, 6));

                $user = User::query()->create([
                    'uuid' => (string) Str::uuid(),
                    'name' => "Player {$shortTag}",
                    'account_type' => 'guest',
                    'status' => 'active',
                ]);

                GuestAccount::query()->create([
                    'user_id' => $user->id,
                    'guest_uuid' => $guestUuid,
                    'device_fingerprint_hash' => $fingerprint,
                    'initial_bonus_claimed' => true,
                    'last_seen_at' => now(),
                ]);

                UserProfile::query()->create([
                    'user_id' => $user->id,
                    'full_name' => "Player {$shortTag}",
                    'timezone' => config('luckyplay.display_timezone', 'Asia/Kolkata'),
                ]);

                CoinWallet::query()->create([
                    'user_id' => $user->id,
                    'balance' => 0,
                    'lifetime_credited' => 0,
                    'lifetime_debited' => 0,
                    'version' => 1,
                ]);

                $this->walletService->credit(
                    user: $user,
                    type: CoinTransaction::TYPE_GUEST_BONUS,
                    amount: $initialCoins,
                    idempotencyKey: "guest_bonus:{$user->id}",
                    referenceType: GuestAccount::class,
                    referenceId: $user->id,
                    description: 'Welcome Guest Lucky Coins Bonus',
                );

                $verifiedBonus = (int) SystemSetting::getValue(
                    'registration_bonus_coins',
                    config('luckyplay.wallet.email_verification_bonus', 2000)
                );

                $this->notificationService->send(
                    user: $user,
                    type: 'guest_welcome',
                    title: 'Welcome to LuckyPlay!',
                    message: "You received {$initialCoins} free Lucky Coins. Verify your email anytime to unlock ".number_format($verifiedBonus).' bonus coins!',
                    data: ['coins' => $initialCoins],
                );

                $token = $user->createToken($tokenName)->plainTextToken;

                return [
                    'user' => $user->load(['profile', 'wallet', 'guestAccount']),
                    'token' => $token,
                    'is_new' => true,
                    'initial_coins_awarded' => $initialCoins,
                ];
            });
        } catch (QueryException $exception) {
            if (! $this->isUniqueConstraintViolation($exception)
                || ! GuestAccount::query()->where('device_fingerprint_hash', $fingerprint)->exists()) {
                throw $exception;
            }

            return $this->provisionOrResume($deviceId, $tokenName);
        }
    }

    private function isUniqueConstraintViolation(QueryException $exception): bool
    {
        $sqlState = $exception->errorInfo[0] ?? null;
        $driverCode = (int) ($exception->errorInfo[1] ?? 0);

        return in_array($sqlState, ['23000', '23505'], true)
            || in_array($driverCode, [19, 1062, 1555, 2067], true);
    }
}
