@extends('admin.layouts.app')
@section('title', 'Users & Guests')

@section('content')
<div class="flex flex-wrap items-center justify-between gap-4 mb-6">
    <h1 class="text-2xl font-bold text-white">Users & Guest Accounts</h1>
    <form id="admin-users-filter-form" method="GET" class="flex flex-wrap gap-2">
        <input id="admin-users-search" type="text" name="q" value="{{ $search }}" placeholder="Search name, email, UUID..." class="px-3 py-2 rounded-xl bg-slate-900 border border-slate-700 text-sm text-white">
        <select name="account_type" class="px-3 py-2 rounded-xl bg-slate-900 border border-slate-700 text-sm text-white">
            <option value="">All Types</option>
            <option value="guest" @selected($type === 'guest')>Guest</option>
            <option value="registered" @selected($type === 'registered')>Verified</option>
        </select>
        <select name="status" class="px-3 py-2 rounded-xl bg-slate-900 border border-slate-700 text-sm text-white">
            <option value="">All Status</option>
            <option value="active" @selected($status === 'active')>Active</option>
            <option value="suspended" @selected($status === 'suspended')>Suspended</option>
        </select>
        <button class="px-4 py-2 rounded-xl bg-amber-500 text-slate-950 font-semibold text-sm">Filter</button>
    </form>
</div>

<div class="bg-slate-900 border border-slate-800 rounded-2xl overflow-hidden">
    <table class="w-full text-sm text-left">
        <thead class="bg-slate-950 text-slate-400 uppercase text-xs">
            <tr>
                <th class="px-4 py-3">Player</th>
                <th class="px-4 py-3">Auth / Admin</th>
                <th class="px-4 py-3">Phone / Email</th>
                <th class="px-4 py-3">Coins</th>
                <th class="px-4 py-3">Status</th>
                <th class="px-4 py-3 text-right">Action</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-800">
            @forelse ($users as $u)
                <tr class="hover:bg-slate-800/40">
                    <td class="px-4 py-3">
                        <div class="font-medium text-white">{{ $u->profile?->full_name ?? $u->name }}</div>
                        <div class="text-xs text-slate-500">{{ $u->uuid }}</div>
                    </td>
                    <td class="px-4 py-3">
                        <span class="px-2 py-0.5 rounded text-xs {{ $u->isGuest() ? 'bg-slate-700 text-slate-200' : 'bg-emerald-500/15 text-emerald-300' }}">
                            {{ ucfirst($u->auth_method ?? $u->account_type) }}
                        </span>
                        @if ($u->admin)
                            <div class="text-[11px] text-amber-400 mt-1">{{ $u->admin->referral_code }}</div>
                        @endif
                        @if ($u->referredBy)
                            <div class="text-[11px] text-emerald-300 mt-0.5">Invited by: {{ $u->referredBy->player_referral_code }}</div>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-slate-300 text-xs">
                        <div>{{ $u->phone ?? '—' }}</div>
                        <div class="text-slate-400">{{ $u->email ?? '—' }}</div>
                    </td>
                    <td class="px-4 py-3 font-semibold text-amber-400">{{ number_format($u->wallet?->balance ?? 0) }}</td>
                    <td class="px-4 py-3">
                        <span class="px-2 py-0.5 rounded text-xs {{ $u->status === 'active' ? 'bg-emerald-500/15 text-emerald-300' : 'bg-rose-500/15 text-rose-300' }}">
                            {{ ucfirst($u->status) }}
                        </span>
                    </td>
                    <td class="px-4 py-3 text-right">
                        <a href="{{ route('admin.users.show', $u) }}" class="text-amber-400 hover:underline">Inspect</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-4 py-8 text-center text-slate-400">No players found.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $users->links() }}</div>
<script>
(function () {
    const input = document.getElementById('admin-users-search');
    const form = document.getElementById('admin-users-filter-form');
    if (!input || !form) return;
    let timer = null;
    input.addEventListener('input', function () {
        window.clearTimeout(timer);
        timer = window.setTimeout(() => form.requestSubmit(), 300);
    });
})();
</script>
@endsection
