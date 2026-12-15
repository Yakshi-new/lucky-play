@extends('public.layouts.app')
@section('title', 'Player Dashboard — LuckyPlay')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 py-10 space-y-8">
    <div class="lp-card-elevated p-6 flex flex-wrap items-center justify-between gap-4 border-gold-500/35">
        <div>
            <div class="text-xs text-lucky-muted uppercase tracking-wider">Welcome, {{ $user->profile?->full_name ?? $user->name }}</div>
            <div class="text-3xl font-extrabold text-gold-400 mt-1">{{ number_format($user->wallet?->balance ?? 0) }} Lucky Coins</div>
            <div class="text-xs text-lucky-muted mt-1">Account Type: <span class="font-semibold text-lucky-text">{{ ucfirst($user->account_type) }}</span></div>
        </div>
        <div class="flex flex-wrap gap-3">
            @if ($dailyReward['can_claim'])
                <form method="POST" action="{{ route('play.daily-reward') }}">
                    @csrf
                    <button class="lp-btn-emerald px-4 py-2.5 text-sm">
                        Claim Daily +{{ $dailyReward['reward_amount'] }} Coins
                    </button>
                </form>
            @else
                <span class="px-4 py-2.5 rounded-xl bg-obsidian-900 border border-obsidian-border text-lucky-muted text-sm font-medium">Daily Reward Claimed (Streak: {{ $dailyReward['current_streak'] }})</span>
            @endif
            @if ($user->isGuest())
                <a href="{{ route('register') }}" class="lp-btn-gold px-4 py-2.5 text-sm">
                    Verify Email (+2,000 Coins)
                </a>
            @endif
            <a href="{{ route('play.notifications') }}" class="lp-btn-ghost px-4 py-2.5 text-sm">Notifications</a>
        </div>
    </div>

    <div>
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-xl font-extrabold text-lucky-text">All Games</h2>
            <span class="text-xs text-lucky-muted">60s live rounds • Virtual Coins only</span>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
            @foreach ($games as $game)
                <div class="lp-card p-5 flex flex-col justify-between {{ $game->is_coming_soon ? 'opacity-75' : 'hover:border-gold-500/50 transition' }}">
                    <div>
                        <img src="{{ $game->logo_path ?: '/images/luckyplay_logo.png' }}" alt="{{ $game->name }}" class="w-14 h-14 rounded-2xl mb-3 border border-obsidian-border">
                        <h3 class="font-bold text-lucky-text">{{ $game->name }}</h3>
                        <p class="text-xs text-lucky-muted mt-1 leading-relaxed">{{ $game->description }}</p>
                    </div>
                    <div class="mt-4">
                        @if ($game->is_coming_soon || !$game->is_enabled)
                            <span class="block text-center py-2 rounded-xl bg-obsidian-900 border border-obsidian-border text-lucky-muted text-xs font-semibold">Coming Soon</span>
                        @elseif ($game->is_paused)
                            <span class="block text-center py-2 rounded-xl bg-gold-500/15 border border-gold-500/35 text-gold-400 text-xs font-semibold">Paused</span>
                        @else
                            <a href="{{ route('play.game', $game->slug) }}" class="lp-btn-gold w-full py-2 text-xs">Play Now</a>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <div class="lp-card p-6">
        <h2 class="text-lg font-bold text-lucky-text mb-4">Recent Official Results</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-sm">
            @forelse ($recentResults as $r)
                <div class="p-3 lp-surface-inset flex items-center justify-between">
                    <div>
                        <div class="font-semibold text-lucky-text">{{ $r->game->name }} #{{ $r->round_number }}</div>
                        <div class="text-xs text-lucky-muted">{{ $r->published_at?->setTimezone('Asia/Kolkata')->format('d M, h:i:s A') }}</div>
                    </div>
                    <span class="px-3 py-1 rounded-lg text-xs font-bold text-white" style="background: {{ $r->result?->result_payload['color_hex'] ?? '#26324B' }}">
                        {{ $r->result?->result_payload['label'] ?? '' }}
                    </span>
                </div>
            @empty
                <p class="text-lucky-muted text-sm">No results published yet.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
