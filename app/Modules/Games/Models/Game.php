<?php

namespace App\Modules\Games\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Game extends Model
{
    protected $fillable = [
        'slug',
        'name',
        'description',
        'logo_path',
        'is_enabled',
        'is_coming_soon',
        'is_paused',
        'round_duration_seconds',
        'min_coins',
        'max_coins',
        'sort_order',
        'rules_json',
    ];

    protected function casts(): array
    {
        return [
            'is_enabled' => 'boolean',
            'is_coming_soon' => 'boolean',
            'is_paused' => 'boolean',
            'round_duration_seconds' => 'integer',
            'min_coins' => 'integer',
            'max_coins' => 'integer',
            'sort_order' => 'integer',
            'rules_json' => 'array',
        ];
    }

    public function options(): HasMany
    {
        return $this->hasMany(GameOption::class)->orderBy('sort_order');
    }

    public function activeOptions(): HasMany
    {
        return $this->hasMany(GameOption::class)->where('is_active', true)->orderBy('sort_order');
    }

    public function rounds(): HasMany
    {
        return $this->hasMany(GameRound::class);
    }

    public function activeRound(): HasOne
    {
        return $this->hasOne(GameRound::class)
            ->whereIn('status', [GameRound::STATUS_OPEN, GameRound::STATUS_LOCKED, GameRound::STATUS_RESULT_GENERATED])
            ->latestOfMany('round_number');
    }

    public function isPlayable(): bool
    {
        return $this->is_enabled && ! $this->is_coming_soon && ! $this->is_paused;
    }
}
