<?php

namespace App\Modules\Admin\Services;

use App\Modules\Admin\Models\AdminActivityLog;
use App\Modules\Admin\Models\AdminUser;
use Illuminate\Http\Request;

class AdminAuditService
{
    public function log(
        ?AdminUser $admin,
        string $action,
        ?string $targetType = null,
        ?int $targetId = null,
        ?array $before = null,
        ?array $after = null,
        ?Request $request = null,
    ): AdminActivityLog {
        return AdminActivityLog::query()->create([
            'admin_user_id' => $admin?->id,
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
