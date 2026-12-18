<?php

namespace App\Modules\Admin\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AdminRole extends Model
{
    public const SUPER_ADMIN = 'super_admin';

    public const TENANT_ADMIN = 'tenant_admin';

    public const GAME_MANAGER = 'game_manager';

    public const SUPPORT_MANAGER = 'support_manager';

    public const READ_ONLY_ADMIN = 'read_only_admin';

    protected $fillable = [
        'slug',
        'name',
        'description',
    ];

    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(AdminPermission::class, 'admin_role_permissions');
    }

    public function admins(): HasMany
    {
        return $this->hasMany(AdminUser::class, 'admin_role_id');
    }
}
