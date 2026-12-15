<?php

namespace App\Models;

use App\Modules\Auth\Models\GuestAccount;
use App\Modules\Auth\Models\UserProfile;
use App\Modules\Games\Models\GamePrediction;
use App\Modules\Notifications\Models\PlayerNotification;
use App\Modules\Wallet\Models\CoinTransaction;
use App\Modules\Wallet\Models\CoinWallet;
use App\Modules\Wallet\Models\DailyReward;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'uuid',
        'name',
        'email',
        'email_verified_at',
        'password',
        'account_type',
        'status',
        'guest_converted_at',
        'verification_bonus_claimed',
        'suspended_at',
        'suspended_reason',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $user): void {
            if (empty($user->uuid)) {
                $user->uuid = (string) Str::uuid();
            }
        });
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'guest_converted_at' => 'datetime',
            'suspended_at' => 'datetime',
            'verification_bonus_claimed' => 'boolean',
            'password' => 'hashed',
        ];
    }

    public function isGuest(): bool
    {
        return $this->account_type === 'guest';
    }

    public function isRegistered(): bool
    {
        return $this->account_type === 'registered';
    }

    public function isSuspended(): bool
    {
        return $this->status === 'suspended';
    }

    public function guestAccount(): HasOne
    {
        return $this->hasOne(GuestAccount::class);
    }

    public function profile(): HasOne
    {
        return $this->hasOne(UserProfile::class);
    }

    public function wallet(): HasOne
    {
        return $this->hasOne(CoinWallet::class);
    }

    public function predictions(): HasMany
    {
        return $this->hasMany(GamePrediction::class);
    }

    public function coinTransactions(): HasMany
    {
        return $this->hasMany(CoinTransaction::class);
    }

    public function dailyRewards(): HasMany
    {
        return $this->hasMany(DailyReward::class);
    }

    public function playerNotifications(): HasMany
    {
        return $this->hasMany(PlayerNotification::class);
    }
}
