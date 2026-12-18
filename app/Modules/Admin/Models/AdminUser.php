<?php

namespace App\Modules\Admin\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Str;

class AdminUser extends Authenticatable
{
    protected $fillable = [
        'name',
        'email',
        'password',
        'admin_role_id',
        'is_root_super_admin',
        'referral_code',
        'brand_name',
        'admin_plan_id',
        'plan_started_at',
        'plan_expires_at',
        'plan_status',
        'coin_pool_balance',
        'is_active',
        'last_login_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $admin): void {
            if (empty($admin->referral_code)) {
                $admin->referral_code = static::generateUniqueReferralCode();
            }
        });
    }

    public static function generateUniqueReferralCode(): string
    {
        do {
            $code = 'LP'.strtoupper(Str::random(6));
        } while (
            static::query()->where('referral_code', $code)->exists()
            || User::query()->where('player_referral_code', $code)->exists()
        );

        return $code;
    }

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_root_super_admin' => 'boolean',
            'coin_pool_balance' => 'integer',
            'plan_started_at' => 'datetime',
            'plan_expires_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(AdminRole::class, 'admin_role_id');
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(AdminPlan::class, 'admin_plan_id');
    }

    public function players(): HasMany
    {
        return $this->hasMany(User::class, 'admin_user_id');
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(AdminActivityLog::class, 'admin_user_id');
    }

    public function isSuperUser(): bool
    {
        // Super Admins are strictly isolated in super_admins + super_admin guard; never in admin_users
        return false;
    }

    public function isPlanActive(): bool
    {
        if (! $this->is_active) {
            return false;
        }

        if ($this->isSuperUser()) {
            return true;
        }

        if ($this->plan_status !== 'active') {
            return false;
        }

        if ($this->plan_expires_at !== null && $this->plan_expires_at->isPast()) {
            return false;
        }

        if ($this->plan && ! $this->plan->is_active) {
            return false;
        }

        return true;
    }

    public function allowsGame(string $slug): bool
    {
        if ($this->isSuperUser()) {
            return true;
        }

        if (! $this->isPlanActive()) {
            return false;
        }

        if (! $this->plan) {
            return true;
        }

        return $this->plan->allowsGame($slug);
    }

    public function hasRemainingPlayerSlots(): bool
    {
        if ($this->isSuperUser() || ! $this->plan) {
            return true;
        }

        return $this->players()->count() < $this->plan->max_players;
    }

    public function hasPermission(string $permissionSlug): bool
    {
        if (! $this->is_active || ! $this->role) {
            return false;
        }

        if ($this->role->slug === AdminRole::SUPER_ADMIN) {
            return true;
        }

        return $this->role->permissions()->where('slug', $permissionSlug)->exists();
    }
}
