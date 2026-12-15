<?php

namespace App\Modules\Admin\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

class AdminUser extends Authenticatable
{
    protected $fillable = [
        'name',
        'email',
        'password',
        'admin_role_id',
        'is_active',
        'last_login_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(AdminRole::class, 'admin_role_id');
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(AdminActivityLog::class, 'admin_user_id');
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
