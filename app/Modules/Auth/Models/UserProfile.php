<?php

namespace App\Modules\Auth\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserProfile extends Model
{
    protected $fillable = [
        'user_id',
        'full_name',
        'avatar_url',
        'timezone',
        'total_games_played',
        'total_wins',
        'preferences',
    ];

    protected function casts(): array
    {
        return [
            'total_games_played' => 'integer',
            'total_wins' => 'integer',
            'preferences' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
