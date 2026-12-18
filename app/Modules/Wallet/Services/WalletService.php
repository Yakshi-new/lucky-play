<?php

namespace App\Modules\Wallet\Services;

use App\Models\User;
use App\Modules\Admin\Models\SystemSetting;
use App\Modules\Realtime\Events\WalletUpdated;
use App\Modules\Wallet\Exceptions\InsufficientBalanceException;
use App\Modules\Wallet\Models\CoinTransaction;
use App\Modules\Wallet\Models\CoinWallet;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class WalletService
{
    /**
     * Atomically credit virtual coins to a user's wallet with idempotency protection.
     */
    public function credit(
        User $user,
        string $type,
        int $amount,
        string $idempotencyKey,
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?string $description = null,
        array $metadata = [],
    ): CoinTransaction {
        if ($amount <= 0) {
            throw new InvalidArgumentException('Credit amount must be greater than zero.');
        }

        return $this->mutate($user, $type, $amount, $idempotencyKey, $referenceType, $referenceId, $description, $metadata);
    }

    /**
     * Atomically debit virtual coins from a user's wallet with row-level locking and non-negative balance enforcement.
     */
    public function debit(
        User $user,
        string $type,
        int $amount,
        string $idempotencyKey,
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?string $description = null,
        array $metadata = [],
    ): CoinTransaction {
        if ($amount <= 0) {
            throw new InvalidArgumentException('Debit amount must be greater than zero.');
        }

        return $this->mutate($user, $type, -$amount, $idempotencyKey, $referenceType, $referenceId, $description, $metadata);
    }

    protected function mutate(
        User $user,
        string $type,
        int $signedAmount,
        string $idempotencyKey,
        ?string $referenceType,
        ?int $referenceId,
        ?string $description,
        array $metadata,
    ): CoinTransaction {
        if (trim($idempotencyKey) === '') {
            throw new InvalidArgumentException('Idempotency key is required for all coin transactions.');
        }

        try {
            return DB::transaction(function () use (
                $user,
                $type,
                $signedAmount,
                $idempotencyKey,
                $referenceType,
                $referenceId,
                $description,
                $metadata
            ): CoinTransaction {
                $existing = CoinTransaction::query()
                    ->where('idempotency_key', $idempotencyKey)
                    ->first();

                if ($existing) {
                    return $existing;
                }

                $wallet = CoinWallet::query()
                    ->where('user_id', $user->id)
                    ->lockForUpdate()
                    ->first();

                if (! $wallet) {
                    $wallet = CoinWallet::query()->create([
                        'user_id' => $user->id,
                        'balance' => 0,
                        'lifetime_credited' => 0,
                        'lifetime_debited' => 0,
                        'version' => 1,
                    ]);
                    $wallet = CoinWallet::query()->where('id', $wallet->id)->lockForUpdate()->firstOrFail();
                }

                $balanceBefore = (int) $wallet->balance;
                $balanceAfter = $balanceBefore + $signedAmount;

                if ($balanceAfter < 0) {
                    $bonusCoins = (int) SystemSetting::getValue(
                        'registration_bonus_coins',
                        config('luckyplay.wallet.email_verification_bonus', 2000)
                    );

                    throw new InsufficientBalanceException(
                        isGuest: $user->isGuest(),
                        currentBalance: $balanceBefore,
                        requiredAmount: abs($signedAmount),
                        message: $user->isGuest()
                            ? 'Insufficient guest Lucky Coins. Register your email to receive '.number_format($bonusCoins).' bonus coins and continue playing!'
                            : 'Insufficient Lucky Coins balance for this action.',
                    );
                }

                $tx = CoinTransaction::query()->create([
                    'wallet_id' => $wallet->id,
                    'user_id' => $user->id,
                    'type' => $type,
                    'amount' => $signedAmount,
                    'balance_before' => $balanceBefore,
                    'balance_after' => $balanceAfter,
                    'reference_type' => $referenceType,
                    'reference_id' => $referenceId,
                    'idempotency_key' => $idempotencyKey,
                    'description' => $description,
                    'metadata' => $metadata,
                    'created_at' => now(),
                ]);

                $wallet->balance = $balanceAfter;
                if ($signedAmount > 0) {
                    $wallet->lifetime_credited += $signedAmount;
                } else {
                    $wallet->lifetime_debited += abs($signedAmount);
                }
                $wallet->version += 1;
                $wallet->save();

                DB::afterCommit(function () use ($user, $balanceAfter, $tx): void {
                    event(new WalletUpdated($user->id, $balanceAfter, $tx));
                });

                return $tx;
            }, 3);
        } catch (UniqueConstraintViolationException $e) {
            $existing = CoinTransaction::query()->where('idempotency_key', $idempotencyKey)->first();
            if ($existing) {
                return $existing;
            }
            throw $e;
        }
    }
}
