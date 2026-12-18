@extends('admin.layouts.app')
@section('title', 'Partner Admins')

@section('content')
<div class="flex flex-wrap items-center justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-white">Partner Admins &amp; Referral Control</h1>
        <p class="text-xs text-slate-400">Super User Only — Create Partner Admins, assign Plans, fund coin pools, and copy any Admin's referral link.</p>
    </div>
    <a href="{{ route('admin.plans.index') }}" class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-amber-400 text-sm font-semibold">Manage Plans &rarr;</a>
</div>

<!-- Create New Partner Admin -->
<div class="bg-slate-900 border border-slate-800 rounded-2xl p-5 mb-8">
    <h2 class="font-semibold text-white mb-4">Create Partner Admin Account</h2>
    <form method="POST" action="{{ route('admin.admins.store') }}" class="grid grid-cols-1 md:grid-cols-3 gap-3 text-sm">
        @csrf
        <input type="text" name="name" required placeholder="Admin Full Name" class="px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-white">
        <input type="text" name="brand_name" placeholder="Brand / Club Name (optional)" class="px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-white">
        <input type="email" name="email" required placeholder="Admin Login Email" class="px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-white">
        <input type="password" name="password" required minlength="6" placeholder="Password (min 6 chars)" class="px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-white">
        <select name="admin_plan_id" required class="px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-white">
            @foreach ($plans as $plan)
                <option value="{{ $plan->id }}">{{ $plan->name }} ({{ number_format($plan->coin_quota) }} coins / {{ $plan->max_players }} players)</option>
            @endforeach
        </select>
        <div class="flex gap-2">
            <input type="text" name="referral_code" placeholder="Custom Ref Code (opt)" class="w-1/2 px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-white uppercase font-mono">
            <input type="number" name="coin_pool_balance" placeholder="Pool Coins (opt)" min="0" class="w-1/2 px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-white">
        </div>
        <button class="md:col-span-3 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-semibold">Create Partner Admin &amp; Generate Referral Link</button>
    </form>
</div>

<!-- Admins Table -->
<div class="bg-slate-900 border border-slate-800 rounded-2xl overflow-hidden">
    <table class="w-full text-sm text-left">
        <thead class="bg-slate-950 text-slate-400 uppercase text-xs">
            <tr>
                <th class="px-4 py-3">Admin / Brand</th>
                <th class="px-4 py-3">Role &amp; Plan</th>
                <th class="px-4 py-3">Referral Link</th>
                <th class="px-4 py-3">Players</th>
                <th class="px-4 py-3">Coin Pool</th>
                <th class="px-4 py-3">Status</th>
                <th class="px-4 py-3 text-right">Manage</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-800">
            @foreach ($admins as $adm)
                <tr class="hover:bg-slate-800/40">
                    <td class="px-4 py-3">
                        <div class="font-semibold text-white">
                            {{ $adm->name }}
                            @if ($adm->is_root_super_admin)
                                <span class="ml-1 px-2 py-0.5 rounded bg-amber-500/20 text-amber-300 text-[10px] font-bold">OWNER</span>
                            @endif
                        </div>
                        <div class="text-xs text-slate-400">{{ $adm->email }}</div>
                    </td>
                    <td class="px-4 py-3">
                        <div class="text-xs text-white font-semibold">{{ $adm->role?->name }}</div>
                        <div class="text-xs text-amber-400">{{ $adm->plan?->name ?? 'No Plan' }} ({{ $adm->plan_status }})</div>
                    </td>
                    <td class="px-4 py-3">
                        <div class="font-mono text-xs text-emerald-300 font-bold">{{ $adm->referral_code }}</div>
                        <a href="{{ route('referral.landing', $adm->referral_code) }}" target="_blank" class="text-[11px] text-slate-400 hover:text-amber-400 underline">/r/{{ $adm->referral_code }}</a>
                    </td>
                    <td class="px-4 py-3 text-slate-200">{{ number_format($adm->players_count) }} / {{ $adm->plan ? number_format($adm->plan->max_players) : '∞' }}</td>
                    <td class="px-4 py-3 font-semibold text-amber-400">{{ number_format($adm->coin_pool_balance) }}</td>
                    <td class="px-4 py-3">
                        <span class="px-2 py-0.5 rounded text-xs {{ $adm->is_active ? 'bg-emerald-500/15 text-emerald-300' : 'bg-rose-500/15 text-rose-300' }}">
                            {{ $adm->is_active ? 'Active' : 'Suspended' }}
                        </span>
                    </td>
                    <td class="px-4 py-3 text-right">
                        <a href="{{ route('admin.admins.show', $adm) }}" class="text-amber-400 hover:underline font-semibold">Manage</a>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endsection
