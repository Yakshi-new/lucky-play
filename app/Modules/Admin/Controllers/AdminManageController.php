<?php

namespace App\Modules\Admin\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Admin\Models\AdminPlan;
use App\Modules\Admin\Models\AdminRole;
use App\Modules\Admin\Models\AdminUser;
use App\Modules\Admin\Services\AdminAuditService;
use App\Modules\Admin\Support\OperatorContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AdminManageController extends Controller
{
    public function index(): View
    {
        $admins = AdminUser::query()
            ->with(['role', 'plan'])
            ->withCount('players')
            ->latest('id')
            ->get();

        $plans = AdminPlan::query()->where('is_active', true)->orderBy('id')->get();

        return view('admin.admins.index', compact('admins', 'plans'));
    }

    public function store(Request $request, AdminAuditService $audit): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'brand_name' => ['nullable', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', 'unique:admin_users,email'],
            'password' => ['required', 'string', 'min:6', 'max:100'],
            'admin_plan_id' => ['required', 'integer', 'exists:admin_plans,id'],
            'referral_code' => ['nullable', 'string', 'min:4', 'max:20', 'alpha_num', 'unique:admin_users,referral_code'],
            'coin_pool_balance' => ['nullable', 'integer', 'min:0', 'max:1000000000'],
        ]);

        $tenantRole = AdminRole::query()->where('slug', AdminRole::TENANT_ADMIN)->firstOrFail();
        $plan = AdminPlan::query()->findOrFail($validated['admin_plan_id']);

        $expiresAt = $plan->duration_days ? now()->addDays($plan->duration_days) : null;
        $initialPool = isset($validated['coin_pool_balance']) && $validated['coin_pool_balance'] !== ''
            ? (int) $validated['coin_pool_balance']
            : (int) $plan->coin_quota;

        $adminUser = AdminUser::query()->create([
            'name' => $validated['name'],
            'brand_name' => $validated['brand_name'] ?: $validated['name'],
            'email' => strtolower(trim($validated['email'])),
            'password' => Hash::make($validated['password']),
            'admin_role_id' => $tenantRole->id,
            'is_root_super_admin' => false,
            'referral_code' => ! empty($validated['referral_code']) ? strtoupper(trim($validated['referral_code'])) : AdminUser::generateUniqueReferralCode(),
            'admin_plan_id' => $plan->id,
            'plan_started_at' => now(),
            'plan_expires_at' => $expiresAt,
            'plan_status' => 'active',
            'coin_pool_balance' => $initialPool,
            'is_active' => true,
        ]);

        $audit->log(OperatorContext::current(), 'admin.create', AdminUser::class, $adminUser->id, null, [
            'email' => $adminUser->email,
            'referral_code' => $adminUser->referral_code,
            'plan_id' => $plan->id,
            'coin_pool_balance' => $initialPool,
        ], $request);

        return back()->with('success', "Partner Admin '{$adminUser->name}' created (Referral Code: {$adminUser->referral_code}).");
    }

    public function show(AdminUser $adminUser): View
    {
        $adminUser->load(['role', 'plan']);
        $plans = AdminPlan::query()->where('is_active', true)->orderBy('id')->get();
        $players = User::query()
            ->with(['wallet', 'profile'])
            ->where('admin_user_id', $adminUser->id)
            ->latest('id')
            ->paginate(25);

        return view('admin.admins.show', compact('adminUser', 'plans', 'players'));
    }

    public function assignPlan(Request $request, AdminUser $adminUser, AdminAuditService $audit): RedirectResponse
    {
        abort_if($adminUser->is_root_super_admin, 403, 'Owner Super User cannot be modified.');

        $validated = $request->validate([
            'admin_plan_id' => ['required', 'integer', 'exists:admin_plans,id'],
            'plan_status' => ['required', 'in:active,suspended,expired'],
            'add_quota_coins' => ['nullable', 'boolean'],
        ]);

        $plan = AdminPlan::query()->findOrFail($validated['admin_plan_id']);
        $before = $adminUser->only(['admin_plan_id', 'plan_status', 'plan_expires_at', 'coin_pool_balance']);

        $newPool = (int) $adminUser->coin_pool_balance;
        if ($request->boolean('add_quota_coins')) {
            $newPool += (int) $plan->coin_quota;
        }

        $adminUser->forceFill([
            'admin_plan_id' => $plan->id,
            'plan_started_at' => now(),
            'plan_expires_at' => $plan->duration_days ? now()->addDays($plan->duration_days) : null,
            'plan_status' => $validated['plan_status'],
            'coin_pool_balance' => $newPool,
        ])->save();

        $audit->log(OperatorContext::current(), 'admin.plan.assign', AdminUser::class, $adminUser->id, $before, [
            'admin_plan_id' => $plan->id,
            'plan_status' => $validated['plan_status'],
            'coin_pool_balance' => $newPool,
        ], $request);

        return back()->with('success', "Assigned '{$plan->name}' to {$adminUser->name}.");
    }

    public function adjustPool(Request $request, AdminUser $adminUser, AdminAuditService $audit): RedirectResponse
    {
        $validated = $request->validate([
            'action_type' => ['required', 'in:credit,debit'],
            'amount' => ['required', 'integer', 'min:1', 'max:100000000'],
        ]);

        $amount = (int) $validated['amount'];

        try {
            $snapshot = DB::transaction(function () use ($adminUser, $validated, $amount): array {
                $locked = AdminUser::query()->where('id', $adminUser->id)->lockForUpdate()->firstOrFail();
                $beforeBalance = (int) $locked->coin_pool_balance;

                if ($validated['action_type'] === 'debit' && $beforeBalance < $amount) {
                    throw new \RuntimeException('Admin coin pool balance is insufficient for debit.');
                }

                if ($validated['action_type'] === 'credit') {
                    $locked->increment('coin_pool_balance', $amount);
                } else {
                    $locked->decrement('coin_pool_balance', $amount);
                }

                return [
                    'before' => $beforeBalance,
                    'after' => (int) $locked->fresh()->coin_pool_balance,
                ];
            });
        } catch (\RuntimeException $e) {
            return back()->withErrors(['amount' => $e->getMessage()]);
        }

        $audit->log(OperatorContext::current(), "admin.pool.{$validated['action_type']}", AdminUser::class, $adminUser->id, ['coin_pool_balance' => $snapshot['before']], [
            'coin_pool_balance' => $snapshot['after'],
        ], $request);

        return back()->with('success', 'Admin coin pool updated.');
    }

    public function toggleActive(Request $request, AdminUser $adminUser, AdminAuditService $audit): RedirectResponse
    {
        abort_if($adminUser->is_root_super_admin, 403, 'Owner Super User status cannot be changed.');

        $before = ['is_active' => $adminUser->is_active];
        $adminUser->forceFill(['is_active' => ! $adminUser->is_active])->save();

        $audit->log(OperatorContext::current(), 'admin.toggle_active', AdminUser::class, $adminUser->id, $before, [
            'is_active' => $adminUser->is_active,
        ], $request);

        return back()->with('success', 'Admin status updated.');
    }
}
