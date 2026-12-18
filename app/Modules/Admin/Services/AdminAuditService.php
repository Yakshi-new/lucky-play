<?php

namespace App\Modules\Admin\Services;

use App\Modules\Admin\Models\AdminActivityLog;
use App\Modules\Admin\Models\AdminUser;
use App\Modules\Admin\Models\SuperAdmin;
use App\Modules\Admin\Models\SuperAdminActivityLog;
use Illuminate\Http\Request;

class AdminAuditService
{
    public function log(
        AdminUser|SuperAdmin|null $actor,
        string $action,
        ?string $targetType = null,
        ?int $targetId = null,
        ?array $before = null,
        ?array $after = null,
        ?Request $request = null,
    ): AdminActivityLog|SuperAdminActivityLog {
        if ($actor instanceof SuperAdmin) {
            return SuperAdminActivityLog::query()->create([
                'super_admin_id' => $actor->id,
                'action' => $action,
                'target_type' => $targetType,
                'target_id' => $targetId,
                'before_state' => $before,
                'after_state' => $after,
                'ip_address' => $request?->ip(),
                'user_agent' => $request?->userAgent(),
                'created_at' => now(),
            ]);
        }

        return AdminActivityLog::query()->create([
            'admin_user_id' => $actor?->id,
            'action' => $action,
            'target_type' => $targetType,
            'target_id' => $targetId,
            'before_state' => $before,
            'after_state' => $after,
            'ip_address' => $request?->ip(),
            'user_agent' => $request?->userAgent(),
            'created_at' => now(),
        ]);
    }
}
