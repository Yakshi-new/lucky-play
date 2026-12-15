<?php

namespace App\Modules\Games\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GamePrediction extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_WON = 'won';
    public const STATUS_LOST = 'lost';
    public const STATUS_REFUNDED = 'refunded';

    protected $fillable = [
        'round_id',
        'user_id',
        'game_option_id',
        'coins_staked',
        'multiplier_bp_snapshot',
        'potential_reward',
        'coins_won',
        'status',
        'idempotency_key',
    ];

    protected function casts(): array
    {
        return [
            'coins_staked' => 'integer',
            'multiplier_bp_snapshot' => 'integer',
            'potential_reward' => 'integer',
            'coins_won' => 'integer',
        ];
    }

    public function round(): BelongsTo
    {
        return $this->belongsTo(GameRound::class, 'round_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function option(): BelongsTo
    {
        return $this->belongsTo(GameOption::class, 'game_option_id');
    }
}
