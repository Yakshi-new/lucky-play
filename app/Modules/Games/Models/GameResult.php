<?php

namespace App\Modules\Games\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GameResult extends Model
{
    protected $fillable = [
        'round_id',
        'game_option_id',
        'result_payload',
        'rng_proof_hash',
        'is_test_override',
        'generated_at',
        'published_at',
    ];

    protected static function booted(): void
    {
        static::updating(function (self $result): void {
            if ($result->getOriginal('published_at') !== null) {
                throw new \LogicException('Published game results are immutable and cannot be modified.');
            }
        });

        static::deleting(function (): void {
            throw new \LogicException('Official game results cannot be deleted.');
        });
    }

    protected function casts(): array
    {
        return [
            'result_payload' => 'array',
            'is_test_override' => 'boolean',
            'generated_at' => 'datetime',
            'published_at' => 'datetime',
        ];
    }

    public function round(): BelongsTo
    {
        return $this->belongsTo(GameRound::class, 'round_id');
    }

    public function winningOption(): BelongsTo
    {
        return $this->belongsTo(GameOption::class, 'game_option_id');
    }
}
