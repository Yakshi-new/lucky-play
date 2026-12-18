<?php

namespace App\Models;

use App\Modules\Admin\Models\AdminUser;
use App\Modules\Auth\Models\GuestAccount;
use App\Modules\Auth\Models\UserProfile;
use App\Modules\Games\Models\GamePrediction;
use App\Modules\Notifications\Models\PlayerNotification;
use App\Modules\Wallet\Models\CoinTransaction;
use App\Modules\Wallet\Models\CoinWallet;
use App\Modules\Wallet\Models\DailyReward;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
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
        'phone',
        'phone_verified_at',
        'email_verified_at',
        'password',
        'account_type',
        'auth_method',
        'admin_user_id',
        'referral_code_used',
        'player_referral_code',
        'referred_by_user_id',
        'referral_rewarded_at',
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
            if (empty($user->player_referral_code)) {
                $user->player_referral_code = static::generateUniquePlayerReferralCode();
            }
        });

        static::updating(function (self $user): void {
            if ($user->isDirty('admin_user_id') && $user->getOriginal('admin_user_id') !== null) {
                throw new \LogicException('Assigned Admin cannot be changed after player registration.');
            }
            if ($user->isDirty('referral_code_used') && $user->getOriginal('referral_code_used') !== null) {
                throw new \LogicException('Referral code binding is immutable after registration.');
            }
            if ($user->isDirty('referred_by_user_id') && $user->getOriginal('referred_by_user_id') !== null) {
                throw new \LogicException('Referring player cannot be changed after registration.');
            }
            if ($user->isDirty('player_referral_code') && $user->getOriginal('player_referral_code') !== null) {
                throw new \LogicException('Player referral code is immutable once assigned.');
            }
        });
    }

    public static function generateUniquePlayerReferralCode(): string
    {
        do {
            $code = 'PLY'.strtoupper(Str::random(6));
        } while (
            static::query()->where('player_referral_code', $code)->exists()
            || AdminUser::query()->where('referral_code', $code)->exists()
        );

        return $code;
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'guest_converted_at' => 'datetime',
            'referral_rewarded_at' => 'datetime',
            'suspended_at' => 'datetime',
            'verification_bonus_claimed' => 'boolean',
            'password' => 'hashed',
        ];
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(AdminUser::class, 'admin_user_id');
    }

    public function referredBy(): BelongsTo
    {
        return $this->belongsTo(self::class, 'referred_by_user_id');
    }

    public function referrals(): HasMany
    {
        return $this->hasMany(self::class, 'referred_by_user_id');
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
