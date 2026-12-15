<?php

namespace App\Modules\Games\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class GameRound extends Model
{
    public const STATUS_SCHEDULED = 'scheduled';
    public const STATUS_OPEN = 'open';
    public const STATUS_LOCKED = 'locked';
    public const STATUS_RESULT_GENERATED = 'result_generated';
    public const STATUS_PUBLISHED = 'published';
    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'game_id',
        'round_number',
        'status',
        'starts_at',
        'locks_at',
        'result_generated_at',
        'published_at',
        'cancelled_at',
        'cancel_reason',
        'total_predictions',
        'total_coins_staked',
        'total_coins_rewarded',
    ];

    protected function casts(): array
    {
        return [
            'round_number' => 'integer',
            'starts_at' => 'datetime',
            'locks_at' => 'datetime',
            'result_generated_at' => 'datetime',
            'published_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'total_predictions' => 'integer',
            'total_coins_staked' => 'integer',
            'total_coins_rewarded' => 'integer',
        ];
    }

    public function game(): BelongsTo
    {
        return $this->belongsTo(Game::class);
    }

    public function predictions(): HasMany
    {
        return $this->hasMany(GamePrediction::class, 'round_id');
    }

    public function result(): HasOne
    {
        return $this->hasOne(GameResult::class, 'round_id');
    }

    public function isAcceptingPredictions(): bool
    {
        return $this->status === self::STATUS_OPEN && now()->lt($this->locks_at);
    }
}
