<?php

namespace App\Modules\Admin\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SuperAdminActivityLog extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'super_admin_activity_logs';

    protected $fillable = [
        'super_admin_id',
        'action',
        'target_type',
        'target_id',
        'before_state',
        'after_state',
        'ip_address',
        'user_agent',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'before_state' => 'array',
            'after_state' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function superAdmin(): BelongsTo
    {
        return $this->belongsTo(SuperAdmin::class, 'super_admin_id');
    }
}
