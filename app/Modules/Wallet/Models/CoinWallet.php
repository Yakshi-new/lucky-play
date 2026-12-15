<?php

namespace App\Modules\Wallet\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CoinWallet extends Model
{
    protected $fillable = [
        'user_id',
        'balance',
        'lifetime_credited',
        'lifetime_debited',
        'version',
    ];

    protected function casts(): array
    {
        return [
            'balance' => 'integer',
            'lifetime_credited' => 'integer',
            'lifetime_debited' => 'integer',
            'version' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(CoinTransaction::class, 'wallet_id');
    }
}
