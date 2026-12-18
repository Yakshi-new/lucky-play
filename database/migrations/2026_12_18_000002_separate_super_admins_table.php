<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('super_admins', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('email')->unique();
            $table->string('password');
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_login_at')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('super_admin_activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('super_admin_id')->nullable()->constrained('super_admins')->nullOnDelete();
            $table->string('action', 80);
            $table->string('target_type', 80)->nullable();
            $table->unsignedBigInteger('target_id')->nullable();
            $table->json('before_state')->nullable();
            $table->json('after_state')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['super_admin_id', 'created_at']);
            $table->index(['target_type', 'target_id']);
        });

        // Migrate any existing root Super Admin rows out of admin_users into super_admins
        $superRoleId = DB::table('admin_roles')->where('slug', 'super_admin')->value('id');

        $rootAdmins = DB::table('admin_users')
            ->where(function ($q) use ($superRoleId): void {
                $q->where('is_root_super_admin', true);
                if ($superRoleId) {
                    $q->orWhere('admin_role_id', $superRoleId);
                }
            })
            ->get();

        foreach ($rootAdmins as $old) {
            $existingSuperId = DB::table('super_admins')->where('email', $old->email)->value('id');
            if (! $existingSuperId) {
                $existingSuperId = DB::table('super_admins')->insertGetId([
                    'name' => $old->name,
                    'email' => $old->email,
                    'password' => $old->password,
                    'is_active' => (bool) $old->is_active,
                    'last_login_at' => $old->last_login_at,
                    'remember_token' => $old->remember_token,
                    'created_at' => $old->created_at ?? now(),
                    'updated_at' => $old->updated_at ?? now(),
                ]);
            }

            // Move their activity logs to super_admin_activity_logs so partner logs stay isolated
            $logs = DB::table('admin_activity_logs')->where('admin_user_id', $old->id)->get();
            foreach ($logs as $log) {
                DB::table('super_admin_activity_logs')->insert([
                    'super_admin_id' => $existingSuperId,
                    'action' => $log->action,
                    'target_type' => $log->target_type,
                    'target_id' => $log->target_id,
                    'before_state' => $log->before_state,
                    'after_state' => $log->after_state,
                    'ip_address' => $log->ip_address,
                    'user_agent' => $log->user_agent,
                    'created_at' => $log->created_at ?? now(),
                ]);
            }
            DB::table('admin_activity_logs')->where('admin_user_id', $old->id)->delete();

            // Detach nullable references before deleting root account from admin_users
            DB::table('system_settings')->where('updated_by_admin_id', $old->id)->update(['updated_by_admin_id' => null]);
            DB::table('users')->where('admin_user_id', $old->id)->update(['admin_user_id' => null]);
            DB::table('referral_attributions')->where('admin_user_id', $old->id)->delete();
            DB::table('admin_users')->where('id', $old->id)->delete();
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('super_admin_activity_logs');
        Schema::dropIfExists('super_admins');
    }
};
