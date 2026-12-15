<?php

namespace App\Modules\Auth\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GuestAccount extends Model
{
    protected $fillable = [
        'user_id',
        'guest_uuid',
        'device_fingerprint_hash',
        'initial_bonus_claimed',
        'converted_at',
        'last_seen_at',
    ];

    protected function casts(): array
    {
        return [
            'initial_bonus_claimed' => 'boolean',
            'converted_at' => 'datetime',
            'last_seen_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
