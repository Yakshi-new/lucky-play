<?php

namespace App\Modules\Wallet\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DailyReward extends Model
{
    protected $fillable = [
        'user_id',
        'reward_date',
        'coins_awarded',
        'streak_day',
        'coin_transaction_id',
    ];

    protected function casts(): array
    {
        return [
            'reward_date' => 'date',
            'coins_awarded' => 'integer',
            'streak_day' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(CoinTransaction::class, 'coin_transaction_id');
    }
}
