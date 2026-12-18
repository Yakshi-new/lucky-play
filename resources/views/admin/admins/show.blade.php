@extends('admin.layouts.app')
@section('title', 'Manage Admin: ' . $adminUser->name)

@section('content')
<div class="mb-6 flex flex-wrap items-center justify-between gap-4">
    <div>
        <a href="{{ route('admin.admins.index') }}" class="text-xs text-amber-400 hover:underline">&larr; Back to Partner Admins</a>
        <h1 class="text-2xl font-bold text-white mt-1">{{ $adminUser->name }} ({{ $adminUser->brand_name ?: $adminUser->name }})</h1>
        <p class="text-xs text-slate-400">{{ $adminUser->email }} • Referral Code: <span class="text-amber-400 font-mono font-bold">{{ $adminUser->referral_code }}</span> • Invite URL: <span class="text-emerald-300">{{ route('referral.landing', $adminUser->referral_code) }}</span></p>
    </div>

    @if (! $adminUser->is_root_super_admin)
        <form method="POST" action="{{ route('admin.admins.toggle-active', $adminUser) }}">
            @csrf
            <button class="px-4 py-2 rounded-xl text-sm font-semibold {{ $adminUser->is_active ? 'bg-rose-600 hover:bg-rose-500 text-white' : 'bg-emerald-600 hover:bg-emerald-500 text-white' }}">
                {{ $adminUser->is_active ? 'Suspend Admin' : 'Activate Admin' }}
            </button>
        </form>
    @endif
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
    @if (! $adminUser->is_root_super_admin)
        <div class="bg-slate-900 border border-slate-800 rounded-2xl p-5">
            <h2 class="font-semibold text-white mb-4">Assign / Renew Admin Plan</h2>
            <form method="POST" action="{{ route('admin.admins.assign-plan', $adminUser) }}" class="space-y-3 text-sm">
                @csrf
                <div>
                    <label class="block text-xs text-slate-400 mb-1">Select Plan</label>
                    <select name="admin_plan_id" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-white">
                        @foreach ($plans as $plan)
                            <option value="{{ $plan->id }}" @selected($adminUser->admin_plan_id === $plan->id)>
                                {{ $plan->name }} ({{ number_format($plan->coin_quota) }} coins / {{ $plan->max_players }} players)
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs text-slate-400 mb-1">Plan Status</label>
                    <select name="plan_status" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-white">
                        <option value="active" @selected($adminUser->plan_status === 'active')>Active</option>
                        <option value="suspended" @selected($adminUser->plan_status === 'suspended')>Suspended</option>
                        <option value="expired" @selected($adminUser->plan_status === 'expired')>Expired</option>
                    </select>
                </div>
                <label class="inline-flex items-center gap-2 text-xs text-slate-300">
                    <input type="checkbox" name="add_quota_coins" value="1" checked class="accent-amber-500">
                    <span>Add Plan Coin Quota to Coin Pool</span>
                </label>
                <button class="w-full py-2 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-semibold">Update Plan</button>
            </form>
        </div>
    @endif

    <div class="bg-slate-900 border border-slate-800 rounded-2xl p-5">
        <h2 class="font-semibold text-white mb-2">Coin Pool Balance</h2>
        <div class="text-3xl font-bold text-amber-400 mb-4">{{ number_format($adminUser->coin_pool_balance) }} Coins</div>
        <form method="POST" action="{{ route('admin.admins.adjust-pool', $adminUser) }}" class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm">
            @csrf
            <select name="action_type" class="px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-white">
                <option value="credit">Add Pool Coins (+)</option>
                <option value="debit">Deduct Pool Coins (-)</option>
            </select>
            <input type="number" name="amount" min="1" required placeholder="Coins Amount" class="px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-white">
            <button class="sm:col-span-2 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-semibold">Apply Coin Pool Update</button>
        </form>
    </div>
</div>

<div class="bg-slate-900 border border-slate-800 rounded-2xl overflow-hidden">
    <div class="px-5 py-3 border-b border-slate-800 font-semibold text-white">Referred Players Under {{ $adminUser->name }}</div>
    <table class="w-full text-sm text-left">
        <thead class="bg-slate-950 text-slate-400 uppercase text-xs">
            <tr>
                <th class="px-4 py-3">Player</th>
                <th class="px-4 py-3">Phone / Email</th>
                <th class="px-4 py-3">Coins</th>
                <th class="px-4 py-3">Status</th>
                <th class="px-4 py-3 text-right">Inspect</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-800">
            @forelse ($players as $p)
                <tr>
                    <td class="px-4 py-3 text-white font-medium">{{ $p->profile?->full_name ?? $p->name }}</td>
                    <td class="px-4 py-3 text-xs text-slate-300">{{ $p->phone ?? $p->email ?? '—' }}</td>
                    <td class="px-4 py-3 text-amber-400 font-semibold">{{ number_format($p->wallet?->balance ?? 0) }}</td>
                    <td class="px-4 py-3 text-xs text-slate-300">{{ ucfirst($p->status) }}</td>
                    <td class="px-4 py-3 text-right"><a href="{{ route('admin.users.show', $p) }}" class="text-amber-400 hover:underline">Inspect</a></td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-4 py-6 text-center text-slate-400">No referred players yet.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $players->links() }}</div>
@endsection
