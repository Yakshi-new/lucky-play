<?php

namespace Database\Seeders;

use App\Modules\Admin\Models\AdminPermission;
use App\Modules\Admin\Models\AdminRole;
use App\Modules\Admin\Models\AdminUser;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminRbacSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            ['slug' => 'dashboard.view', 'name' => 'View Dashboard', 'group' => 'dashboard'],
            ['slug' => 'users.view', 'name' => 'View Users & History', 'group' => 'users'],
            ['slug' => 'users.suspend', 'name' => 'Suspend / Unsuspend Users', 'group' => 'users'],
            ['slug' => 'games.view', 'name' => 'View Games', 'group' => 'games'],
            ['slug' => 'games.manage', 'name' => 'Create / Edit / Toggle Games & Options', 'group' => 'games'],
            ['slug' => 'rounds.monitor', 'name' => 'Monitor Live Rounds & Results', 'group' => 'rounds'],
            ['slug' => 'rounds.cancel', 'name' => 'Cancel Eligible Rounds', 'group' => 'rounds'],
            ['slug' => 'coins.view', 'name' => 'View Coin Balances & Ledger', 'group' => 'coins'],
            ['slug' => 'coins.adjust', 'name' => 'Issue / Revoke Promotional Coins', 'group' => 'coins'],
            ['slug' => 'settings.manage', 'name' => 'Manage System Settings & Bonuses', 'group' => 'settings'],
            ['slug' => 'reports.view', 'name' => 'View & Export Reports', 'group' => 'reports'],
            ['slug' => 'audit.view', 'name' => 'View Admin Activity Logs', 'group' => 'audit'],
            ['slug' => 'admins.manage', 'name' => 'Manage Admin Accounts', 'group' => 'admins'],
        ];

        $permissionMap = [];
        foreach ($permissions as $perm) {
            $model = AdminPermission::query()->updateOrCreate(['slug' => $perm['slug']], $perm);
            $permissionMap[$perm['slug']] = $model->id;
        }

        $roles = [
            AdminRole::SUPER_ADMIN => [
                'name' => 'Super Admin',
                'description' => 'Full platform governance across all modules.',
                'perms' => array_keys($permissionMap),
            ],
            AdminRole::GAME_MANAGER => [
                'name' => 'Game Manager',
                'description' => 'Manage games, wheel segments, live rounds, and game reports.',
                'perms' => ['dashboard.view', 'games.view', 'games.manage', 'rounds.monitor', 'rounds.cancel', 'reports.view'],
            ],
            AdminRole::SUPPORT_MANAGER => [
                'name' => 'Support Manager',
                'description' => 'Assist players, inspect balances/history, suspend accounts, issue/revoke promo coins.',
                'perms' => ['dashboard.view', 'users.view', 'users.suspend', 'coins.view', 'coins.adjust', 'rounds.monitor', 'reports.view'],
            ],
            AdminRole::READ_ONLY_ADMIN => [
                'name' => 'Read Only Admin',
                'description' => 'Read-only visibility across dashboard, users, rounds, coins, and reports.',
                'perms' => ['dashboard.view', 'users.view', 'games.view', 'rounds.monitor', 'coins.view', 'reports.view', 'audit.view'],
            ],
        ];

        $superAdminRoleId = null;
        foreach ($roles as $slug => $data) {
            $role = AdminRole::query()->updateOrCreate(
                ['slug' => $slug],
                ['name' => $data['name'], 'description' => $data['description']]
            );
            $role->permissions()->sync(array_map(fn ($p) => $permissionMap[$p], $data['perms']));
            if ($slug === AdminRole::SUPER_ADMIN) {
                $superAdminRoleId = $role->id;
            }
        }

        $adminEmail = env('LUCKYPLAY_ADMIN_EMAIL');
        $adminPass = env('LUCKYPLAY_ADMIN_PASSWORD');

        if ($adminEmail && $adminPass && $superAdminRoleId) {
            AdminUser::query()->updateOrCreate(
                ['email' => $adminEmail],
                [
                    'name' => 'LuckyPlay Super Admin',
                    'password' => Hash::make($adminPass),
                    'admin_role_id' => $superAdminRoleId,
                    'is_active' => true,
                ]
            );
        }
    }
}
