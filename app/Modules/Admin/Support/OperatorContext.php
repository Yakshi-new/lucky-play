<?php

namespace App\Modules\Admin\Support;

use App\Modules\Admin\Models\AdminUser;
use App\Modules\Admin\Models\SuperAdmin;
use Illuminate\Support\Facades\Auth;

class OperatorContext
{
    public static function current(): SuperAdmin|AdminUser|null
    {
        $superAdmin = Auth::guard('super_admin')->user();
        if ($superAdmin instanceof SuperAdmin && $superAdmin->is_active) {
            return $superAdmin;
        }

        $admin = Auth::guard('admin')->user();
        if ($admin instanceof AdminUser && $admin->is_active) {
            return $admin;
        }

        return null;
    }

    public static function isSuperUser(): bool
    {
        return self::current() instanceof SuperAdmin;
    }

    public static function partnerAdminId(): ?int
    {
        $current = self::current();

        return $current instanceof AdminUser ? $current->id : null;
    }

    public static function activeGuard(): string
    {
        return self::current() instanceof SuperAdmin ? 'super_admin' : 'admin';
    }
}
