<?php

namespace App\Modules\Admin\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AdminPlan extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'description',
        'price_label',
        'duration_days',
        'max_players',
        'coin_quota',
        'allowed_game_slugs',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'duration_days' => 'integer',
            'max_players' => 'integer',
            'coin_quota' => 'integer',
            'allowed_game_slugs' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function admins(): HasMany
    {
        return $this->hasMany(AdminUser::class, 'admin_plan_id');
    }

    public function allowsGame(string $slug): bool
    {
        $allowed = $this->allowed_game_slugs;
        if (! is_array($allowed) || count($allowed) === 0) {
            return true;
        }

        return in_array($slug, $allowed, true);
    }
}
