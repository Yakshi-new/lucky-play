<?php

namespace App\Modules\Admin\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Admin\Services\AdminAuditService;
use App\Modules\Admin\Support\OperatorContext;
use App\Modules\Games\Models\GamePrediction;
use App\Modules\Wallet\Models\CoinTransaction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AdminUserController extends Controller
{
    public function index(Request $request): View
    {
        $operator = OperatorContext::current();
        $isSuper = OperatorContext::isSuperUser();

        $search = trim((string) $request->query('q', ''));
        $type = $request->query('account_type');
        $status = $request->query('status');

        $users = User::query()
            ->with(['wallet', 'profile', 'guestAccount', 'admin:id,name,referral_code', 'referredBy:id,name,player_referral_code'])
            ->when(! $isSuper, fn ($q) => $q->where('admin_user_id', $operator->id))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($inner) use ($search) {
                    $inner->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('uuid', 'like', "%{$search}%");
                });
            })
            ->when($type, fn ($q) => $q->where('account_type', $type))
            ->when($status, fn ($q) => $q->where('status', $status))
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('admin.users.index', compact('users', 'search', 'type', 'status', 'isSuper'));
    }

    public function show(User $user): View
    {
        $operator = OperatorContext::current();
        $isSuper = OperatorContext::isSuperUser();
        abort_if(! $isSuper && (int) $user->admin_user_id !== (int) $operator?->id, 403, 'Player belongs to another Admin.');

        $user->load(['wallet', 'profile', 'guestAccount', 'admin', 'referredBy:id,name,player_referral_code']);

        $predictions = GamePrediction::query()
            ->with(['round.game', 'option'])
            ->where('user_id', $user->id)
            ->latest('id')
            ->limit(30)
            ->get();

        $transactions = CoinTransaction::query()
            ->where('user_id', $user->id)
            ->latest('id')
            ->limit(30)
            ->get();

        return view('admin.users.show', compact('user', 'predictions', 'transactions'));
    }

    public function suspend(Request $request, User $user, AdminAuditService $audit): RedirectResponse
    {
        $operator = OperatorContext::current();
        $isSuper = OperatorContext::isSuperUser();
        abort_if(! $isSuper && (int) $user->admin_user_id !== (int) $operator?->id, 403, 'Player belongs to another Admin.');

        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:3', 'max:255'],
        ]);

        $before = ['status' => $user->status, 'suspended_reason' => $user->suspended_reason];
        $user->forceFill([
            'status' => 'suspended',
            'suspended_at' => now(),
            'suspended_reason' => $validated['reason'],
        ])->save();

        $user->tokens()->delete();

        $audit->log(
            $operator,
            'user.suspend',
            User::class,
            $user->id,
            $before,
            ['status' => 'suspended', 'reason' => $validated['reason']],
            $request
        );

        return back()->with('success', 'User suspended and active API tokens revoked.');
    }

    public function unsuspend(Request $request, User $user, AdminAuditService $audit): RedirectResponse
    {
        $operator = OperatorContext::current();
        $isSuper = OperatorContext::isSuperUser();
        abort_if(! $isSuper && (int) $user->admin_user_id !== (int) $operator?->id, 403, 'Player belongs to another Admin.');

        $before = ['status' => $user->status];
        $user->forceFill([
            'status' => 'active',
            'suspended_at' => null,
            'suspended_reason' => null,
        ])->save();

        $audit->log($operator, 'user.unsuspend', User::class, $user->id, $before, ['status' => 'active'], $request);

        return back()->with('success', 'User account reactivated.');
    }

    public function resetPin(Request $request, User $user, AdminAuditService $audit): RedirectResponse
    {
        $operator = OperatorContext::current();
        $isSuper = OperatorContext::isSuperUser();
        abort_if(! $isSuper && (int) $user->admin_user_id !== (int) $operator?->id, 403, 'Player belongs to another Admin.');

        $validated = $request->validate([
            'new_pin' => ['required', 'string', 'min:4', 'max:32'],
        ]);

        $user->forceFill(['password' => Hash::make($validated['new_pin'])])->save();

        $audit->log($operator, 'user.reset_pin', User::class, $user->id, null, ['pin_reset' => true], $request);

        return back()->with('success', 'Player mobile login PIN/password updated.');
    }
}
