<?php

namespace App\Modules\Games\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GameOption extends Model
{
    protected $fillable = [
        'game_id',
        'option_key',
        'label',
        'color_hex',
        'multiplier_bp',
        'weight',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'multiplier_bp' => 'integer',
            'weight' => 'integer',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function game(): BelongsTo
    {
        return $this->belongsTo(Game::class);
    }

    public function multiplierDecimal(): float
    {
        return round($this->multiplier_bp / 100, 2);
    }

    public function calculateReward(int $coinsStaked): int
    {
        return (int) intdiv($coinsStaked * $this->multiplier_bp, 100);
    }
}
