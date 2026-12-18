<?php

namespace App\Modules\Admin\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

class SuperAdmin extends Authenticatable
{
    protected $table = 'super_admins';

    protected $fillable = [
        'name',
        'email',
        'password',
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

    public function activityLogs(): HasMany
    {
        return $this->hasMany(SuperAdminActivityLog::class, 'super_admin_id');
    }

    public function isSuperUser(): bool
    {
        return $this->is_active;
    }

    public function isPlanActive(): bool
    {
        return $this->is_active;
    }

    public function allowsGame(string $slug): bool
    {
        return true;
    }

    public function hasPermission(string $permission): bool
    {
        return $this->is_active;
    }

    public function displayRoleName(): string
    {
        return 'Super User (Master)';
    }
}
