@extends('admin.layouts.app')
@section('title', 'Dashboard')

@section('content')
<div class="flex flex-wrap items-center justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-lucky-text">Platform Overview</h1>
        <p class="text-sm text-lucky-muted">Free-to-play virtual coin platform telemetry (Asia/Kolkata)</p>
    </div>
    <span class="px-3 py-1 rounded-full bg-lucky-emerald/15 border border-lucky-green/35 text-lucky-green text-xs font-medium">
        Virtual Entertainment Only • No Real Money
    </span>
</div>

<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
    <div class="lp-card p-5">
        <div class="text-xs text-lucky-muted uppercase">Total Users</div>
        <div class="text-2xl font-bold text-lucky-text mt-1">{{ number_format($stats['total_users']) }}</div>
        <div class="text-xs text-lucky-muted mt-2">Guests: {{ number_format($stats['guest_users']) }} • Verified: {{ number_format($stats['verified_users']) }}</div>
    </div>
    <div class="lp-card p-5">
        <div class="text-xs text-lucky-muted uppercase">Active Players (24h)</div>
        <div class="text-2xl font-bold text-lucky-green mt-1">{{ number_format($stats['active_players_24h']) }}</div>
        <div class="text-xs text-lucky-muted mt-2">Total Entries: {{ number_format($stats['total_participation']) }}</div>
    </div>
    <div class="lp-card p-5">
        <div class="text-xs text-lucky-muted uppercase">Games & Active Rounds</div>
        <div class="text-2xl font-bold text-gold-400 mt-1">{{ $stats['available_games'] }} Games</div>
        <div class="text-xs text-lucky-muted mt-2">Live Rounds: {{ $stats['active_rounds'] }}</div>
    </div>
    <div class="lp-card p-5">
        <div class="text-xs text-lucky-muted uppercase">Lucky Coins in Circulation</div>
        <div class="text-2xl font-bold text-lucky-purple mt-1">{{ number_format($stats['coins_in_circulation']) }}</div>
        <div class="text-xs text-lucky-muted mt-2">Non-redeemable virtual coins</div>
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
                <p class="text-sm text-lucky-muted">No active rounds right now. Open Live Rounds or start the round daemon.</p>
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
