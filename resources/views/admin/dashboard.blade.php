@extends('admin.layouts.app')
@section('title', 'Dashboard')

@section('content')
<div class="flex flex-wrap items-center justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-lucky-text">
            {{ $isSuper ? 'Super User Governance Dashboard' : ($admin->brand_name ?: $admin->name) . ' — Partner Admin Dashboard' }}
        </h1>
        <p class="text-sm text-lucky-muted">Virtual coin entertainment platform telemetry (Asia/Kolkata)</p>
    </div>
    <span class="px-3 py-1 rounded-full bg-lucky-emerald/15 border border-lucky-green/35 text-lucky-green text-xs font-medium">
        {{ $isSuper ? 'Owner Super User' : 'Scoped Partner Admin' }}
    </span>
</div>

<!-- Referral Link & Plan Status Banner -->
@if ($isSuper)
    <div class="lp-card p-5 mb-6 border border-gold-500/35">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <div class="text-xs uppercase tracking-wider text-gold-400 font-bold">Owner Master Governance (Isolated DB &amp; Portal)</div>
                <p class="text-sm text-lucky-text mt-1">
                    Super Admin operates independently of Partner Admins (<code class="text-gold-400">super_admins</code> table). Partner Admins cannot see Super Admin credentials or logs.
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('admin.admins.index') }}" class="px-4 py-2 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 text-xs font-bold">Manage Partner Admins</a>
                <a href="{{ route('admin.plans.index') }}" class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-amber-300 text-xs font-bold">Manage Plans</a>
            </div>
        </div>
    </div>
@else
    <div class="lp-card p-5 mb-6 border border-gold-500/35">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <div class="text-xs uppercase tracking-wider text-gold-400 font-bold">Your Player Referral Link &amp; APK Invite</div>
                <div class="mt-1 flex flex-wrap items-center gap-2">
                    <code id="admin-ref-url" class="px-3 py-1.5 rounded-lg bg-obsidian-950 border border-obsidian-border text-sm text-lucky-text select-all">{{ route('referral.landing', $admin->referral_code) }}</code>
                    <button type="button" onclick="navigator.clipboard?.writeText(document.getElementById('admin-ref-url').textContent)" class="px-3 py-1.5 rounded-lg bg-amber-500 hover:bg-amber-400 text-slate-950 text-xs font-bold">Copy Invite Link</button>
                    <span class="px-2.5 py-1 rounded-lg bg-slate-800 text-gold-400 text-xs font-mono font-bold">Code: {{ $admin->referral_code }}</span>
                </div>
            </div>
            <div class="text-right">
                <div class="text-xs text-lucky-muted">Active Plan: <strong class="text-white">{{ $admin->plan?->name ?? 'Unassigned' }}</strong> ({{ ucfirst($admin->plan_status) }})</div>
                <div class="text-sm font-bold text-amber-400 mt-0.5">
                    Coin Pool Quota: {{ number_format($admin->coin_pool_balance) }} Coins
                    @if ($admin->plan_expires_at)
                        <span class="text-xs text-lucky-muted font-normal">• Expires {{ $admin->plan_expires_at->format('d M Y') }}</span>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endif

<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
    <div class="lp-card p-5">
        <div class="text-xs text-lucky-muted uppercase">{{ $isSuper ? 'Total Players' : 'My Referred Players' }}</div>
        <div class="text-2xl font-bold text-lucky-text mt-1">{{ number_format($stats['total_users']) }}</div>
        <div class="text-xs text-lucky-muted mt-2">
            @if ($admin->plan && ! $isSuper)
                Plan Limit: {{ number_format($admin->plan->max_players) }} seats
            @else
                Registered: {{ number_format($stats['verified_users']) }}
            @endif
        </div>
    </div>
    <div class="lp-card p-5">
        <div class="text-xs text-lucky-muted uppercase">Active Players (24h)</div>
        <div class="text-2xl font-bold text-lucky-green mt-1">{{ number_format($stats['active_players_24h']) }}</div>
        <div class="text-xs text-lucky-muted mt-2">Total Entries: {{ number_format($stats['total_participation']) }}</div>
    </div>
    @if ($isSuper)
        <div class="lp-card p-5">
            <div class="text-xs text-lucky-muted uppercase">Admins &amp; Plans</div>
            <div class="text-2xl font-bold text-gold-400 mt-1">{{ $stats['total_admins'] }} Admins</div>
            <div class="text-xs text-lucky-muted mt-2">Active Plans: {{ $stats['active_plans'] }} • Games: {{ $stats['available_games'] }}</div>
        </div>
    @else
        <div class="lp-card p-5">
            <div class="text-xs text-lucky-muted uppercase">Games &amp; Rounds</div>
            <div class="text-2xl font-bold text-gold-400 mt-1">{{ $stats['available_games'] }} Games</div>
            <div class="text-xs text-lucky-muted mt-2">Live Rounds: {{ $stats['active_rounds'] }}</div>
        </div>
    @endif
    <div class="lp-card p-5">
        <div class="text-xs text-lucky-muted uppercase">{{ $isSuper ? 'Platform Coins in Play' : 'My Players Balances' }}</div>
        <div class="text-2xl font-bold text-lucky-purple mt-1">{{ number_format($stats['coins_in_circulation']) }}</div>
        <div class="text-xs text-lucky-muted mt-2">Remaining Pool: {{ number_format($admin->coin_pool_balance) }}</div>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <div class="lp-card p-5">
        <h2 class="text-lg font-semibold text-lucky-text mb-4">Live Active Rounds</h2>
        <div class="space-y-3">
            @forelse ($liveRounds as $round)
                <div class="flex items-center justify-between p-3 lp-surface-inset">
                    <div>
                        <div class="font-medium text-lucky-text">{{ $round->game->name }} — Round #{{ $round->round_number }}</div>
                        <div class="text-xs text-lucky-muted">Entries: {{ $round->total_predictions }} • Coins Staked: {{ number_format($round->total_coins_staked) }}</div>
                    </div>
                    <span class="px-2.5 py-1 rounded-lg text-xs font-semibold bg-lucky-emerald/15 text-lucky-green uppercase">{{ $round->status }}</span>
                </div>
            @empty
                <p class="text-sm text-lucky-muted">No active rounds right now.</p>
            @endforelse
        </div>
    </div>

    <div class="lp-card p-5">
        <h2 class="text-lg font-semibold text-lucky-text mb-4">Recent Official Results</h2>
        <div class="space-y-2.5">
            @forelse ($recentResults as $round)
                <div class="flex items-center justify-between p-3 lp-surface-inset text-sm">
                    <div>
                        <div class="font-medium text-lucky-text">{{ $round->game->name }} #{{ $round->round_number }}</div>
                        <div class="text-xs text-lucky-muted">{{ $round->published_at?->setTimezone('Asia/Kolkata')->format('d M, h:i:s A') }}</div>
                    </div>
                    <span class="px-3 py-1 rounded-lg text-xs font-bold text-white" style="background: {{ $round->result?->result_payload['color_hex'] ?? '#475569' }}">
                        {{ $round->result?->result_payload['label'] ?? 'N/A' }}
                    </span>
                </div>
            @empty
                <p class="text-sm text-lucky-muted">No published results yet.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
