<?php

namespace App\Modules\Wallet\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class CoinTransaction extends Model
{
    public const UPDATED_AT = null;

    public const TYPE_GUEST_BONUS = 'guest_bonus';
    public const TYPE_REGISTRATION_BONUS = 'registration_bonus';
    public const TYPE_GAME_ENTRY = 'game_entry';
    public const TYPE_GAME_REFUND = 'game_refund';
    public const TYPE_GAME_REWARD = 'game_reward';
    public const TYPE_DAILY_REWARD = 'daily_reward';
    public const TYPE_ADMIN_ADJUSTMENT = 'admin_adjustment';

    protected $fillable = [
        'uuid',
        'wallet_id',
        'user_id',
        'type',
        'amount',
        'balance_before',
        'balance_after',
        'reference_type',
        'reference_id',
        'idempotency_key',
        'description',
        'metadata',
        'created_at',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $tx): void {
            if (empty($tx->uuid)) {
                $tx->uuid = (string) Str::uuid();
            }
        });

        // Enforce immutable transaction ledger at the model layer
        static::updating(function (): bool {
            throw new \LogicException('Coin transactions are immutable and cannot be modified.');
        });
    }

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'balance_before' => 'integer',
            'balance_after' => 'integer',
            'metadata' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function wallet(): BelongsTo
    {
        return $this->belongsTo(CoinWallet::class, 'wallet_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
