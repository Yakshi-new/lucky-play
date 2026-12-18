<?php

namespace Database\Seeders;

use App\Modules\Admin\Models\AdminPermission;
use App\Modules\Admin\Models\AdminPlan;
use App\Modules\Admin\Models\AdminRole;
use App\Modules\Admin\Models\AdminUser;
use App\Modules\Admin\Models\SuperAdmin;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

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
            ['slug' => 'coins.adjust', 'name' => 'Issue / Revoke Coins to Players', 'group' => 'coins'],
            ['slug' => 'settings.manage', 'name' => 'Manage System Settings', 'group' => 'settings'],
            ['slug' => 'reports.view', 'name' => 'View & Export Reports', 'group' => 'reports'],
            ['slug' => 'audit.view', 'name' => 'View Admin Activity Logs', 'group' => 'audit'],
            ['slug' => 'admins.manage', 'name' => 'Manage Admin Accounts', 'group' => 'admins'],
            ['slug' => 'plans.manage', 'name' => 'Manage Admin Plans', 'group' => 'admins'],
            ['slug' => 'referrals.view', 'name' => 'View Own Referral Link', 'group' => 'referrals'],
        ];

        $permissionMap = [];
        foreach ($permissions as $perm) {
            $model = AdminPermission::query()->updateOrCreate(['slug' => $perm['slug']], $perm);
            $permissionMap[$perm['slug']] = $model->id;
        }

        // Only Super User holds games.*, rounds.*, settings.*, plans.*, admins.*, and audit.view
        $roles = [
            AdminRole::SUPER_ADMIN => [
                'name' => 'Super User',
                'description' => 'Exclusive platform owner controlling all games, plans, settings, and admins.',
                'perms' => array_keys($permissionMap),
            ],
            AdminRole::TENANT_ADMIN => [
                'name' => 'Partner Admin',
                'description' => 'Manages referred players, referral link, coin allocations within plan quota, and scoped reports.',
                'perms' => ['dashboard.view', 'users.view', 'users.suspend', 'coins.view', 'coins.adjust', 'reports.view', 'referrals.view'],
            ],
            AdminRole::GAME_MANAGER => [
                'name' => 'Game Manager',
                'description' => 'Legacy role restricted from platform admin management.',
                'perms' => ['dashboard.view', 'rounds.monitor', 'reports.view'],
            ],
            AdminRole::SUPPORT_MANAGER => [
                'name' => 'Support Manager',
                'description' => 'Scoped player assistance and referral view.',
                'perms' => ['dashboard.view', 'users.view', 'users.suspend', 'coins.view', 'coins.adjust', 'reports.view', 'referrals.view'],
            ],
            AdminRole::READ_ONLY_ADMIN => [
                'name' => 'Read Only Admin',
                'description' => 'Read-only visibility within own scope.',
                'perms' => ['dashboard.view', 'users.view', 'coins.view', 'reports.view', 'referrals.view'],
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

        // Seed default Admin Plans
        $plans = [
            [
                'slug' => 'starter',
                'name' => 'Starter Admin Plan',
                'description' => 'Ideal for launching a new player club with 2 classic arenas.',
                'price_label' => 'Starter Tier • 30 Days',
                'duration_days' => 30,
                'max_players' => 100,
                'coin_quota' => 50000,
                'allowed_game_slugs' => ['color_prediction', 'lion_vs_elephant'],
                'is_active' => true,
            ],
            [
                'slug' => 'gold',
                'name' => 'Gold Admin Plan',
                'description' => 'All 4 royal games with 500 player seats and higher coin quota.',
                'price_label' => 'Gold Tier • 90 Days',
                'duration_days' => 90,
                'max_players' => 500,
                'coin_quota' => 250000,
                'allowed_game_slugs' => ['color_prediction', 'lion_vs_elephant', 'lucky_wheel', 'lucky_number'],
                'is_active' => true,
            ],
            [
                'slug' => 'royal_franchise',
                'name' => 'Royal Franchise Plan',
                'description' => 'Full annual franchise license across all arenas.',
                'price_label' => 'Royal Tier • 365 Days',
                'duration_days' => 365,
                'max_players' => 5000,
                'coin_quota' => 2500000,
                'allowed_game_slugs' => ['color_prediction', 'lion_vs_elephant', 'lucky_wheel', 'lucky_number'],
                'is_active' => true,
            ],
        ];

        $royalPlan = null;
        foreach ($plans as $planData) {
            $plan = AdminPlan::query()->updateOrCreate(['slug' => $planData['slug']], $planData);
            if ($planData['slug'] === 'royal_franchise') {
                $royalPlan = $plan;
            }
        }

        $superEmail = trim((string) (env('LUCKYPLAY_SUPER_ADMIN_EMAIL') ?: env('LUCKYPLAY_ADMIN_EMAIL') ?: ''));
        $superPass = (string) (env('LUCKYPLAY_SUPER_ADMIN_PASSWORD') ?: env('LUCKYPLAY_ADMIN_PASSWORD') ?: '');

        if ($superEmail !== '' && $superPass !== '') {
            $normalizedSuperEmail = strtolower($superEmail);
            SuperAdmin::query()->updateOrCreate(
                ['email' => $normalizedSuperEmail],
                [
                    'name' => 'LuckyPlay Super User',
                    'password' => Hash::make($superPass),
                    'is_active' => true,
                ]
            );

            if (config('luckyplay.super_admin.sync_single', false)) {
                SuperAdmin::query()->where('email', '!=', $normalizedSuperEmail)->delete();
            }

            // Guarantee no Super Admin account lingers inside Partner Admin admin_users table
            AdminUser::query()->where('email', $normalizedSuperEmail)->delete();
        } else {
            $this->command?->warn('LUCKYPLAY_SUPER_ADMIN_EMAIL or LUCKYPLAY_SUPER_ADMIN_PASSWORD is empty; SuperAdmin account was not seeded.');
        }

        // Seed official Default House Club Partner Admin only when explicitly enabled (enabled locally/testing, disabled on clean prod deploy)
        $defaultClubCode = strtoupper(trim((string) config('luckyplay.default_referral_code', 'LPCLUB01')));
        $tenantRoleId = AdminRole::query()->where('slug', AdminRole::TENANT_ADMIN)->value('id');
        if (config('luckyplay.seed_house_club', true) && $defaultClubCode !== '' && $tenantRoleId && $royalPlan) {
            $houseEmail = 'club.'.strtolower($defaultClubCode).'@luckyplay.local';
            $houseAdmin = AdminUser::query()->firstOrNew(['referral_code' => $defaultClubCode]);
            if (! $houseAdmin->exists) {
                $houseAdmin->fill([
                    'name' => 'LuckyPlay Official Club',
                    'brand_name' => 'LuckyPlay Official Club',
                    'email' => $houseEmail,
                    'password' => Hash::make(Str::random(32)),
                    'admin_role_id' => $tenantRoleId,
                    'is_root_super_admin' => false,
                    'referral_code' => $defaultClubCode,
                    'admin_plan_id' => $royalPlan->id,
                    'plan_started_at' => now(),
                    'plan_expires_at' => now()->addDays((int) ($royalPlan->duration_days ?? 365)),
                    'plan_status' => 'active',
                    'coin_pool_balance' => (int) $royalPlan->coin_quota,
                    'is_active' => true,
                ])->save();
            }
        }
    }
}
