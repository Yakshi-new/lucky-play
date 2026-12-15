<?php

namespace App\Modules\Admin\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Admin\Services\AdminAuditService;
use App\Modules\Games\Models\GamePrediction;
use App\Modules\Wallet\Models\CoinTransaction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AdminUserController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $type = $request->query('account_type');
        $status = $request->query('status');

        $users = User::query()
            ->with(['wallet', 'profile', 'guestAccount'])
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($inner) use ($search) {
                    $inner->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('uuid', 'like', "%{$search}%");
                });
            })
            ->when($type, fn ($q) => $q->where('account_type', $type))
            ->when($status, fn ($q) => $q->where('status', $status))
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('admin.users.index', compact('users', 'search', 'type', 'status'));
    }

    public function show(User $user): View
    {
        $user->load(['wallet', 'profile', 'guestAccount']);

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
            Auth::guard('admin')->user(),
            'user.suspend',
            User::class,
            $user->id,
            $before,
            ['status' => 'suspended', 'reason' => $validated['reason']],
            $request
        );

        return back()->with('success', "User #{$user->id} suspended.");
    }

    public function unsuspend(Request $request, User $user, AdminAuditService $audit): RedirectResponse
    {
        $before = ['status' => $user->status];
        $user->forceFill([
            'status' => 'active',
            'suspended_at' => null,
            'suspended_reason' => null,
        ])->save();

        $audit->log(
            Auth::guard('admin')->user(),
            'user.unsuspend',
            User::class,
            $user->id,
            $before,
            ['status' => 'active'],
            $request
        );

        return back()->with('success', "User #{$user->id} reactivated.");
    }
}
