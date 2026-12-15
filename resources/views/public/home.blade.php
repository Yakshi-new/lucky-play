@extends('public.layouts.app')
@section('title', 'LuckyPlay — Free-to-Play Virtual Coin Games')

@section('content')
<section class="relative overflow-hidden py-14 sm:py-20 px-4 sm:px-6 border-b border-obsidian-border">
    <div class="max-w-7xl mx-auto grid grid-cols-1 lg:grid-cols-2 gap-10 items-center">
        <div>
            <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-lucky-emerald/15 border border-lucky-green/35 text-lucky-green text-xs font-semibold mb-4">
                Free-to-Play Entertainment • Zero Real Money
            </span>
            <h1 class="text-4xl sm:text-5xl font-extrabold text-lucky-text tracking-tight leading-tight">
                Play 60-Second Virtual Coin Games with <span class="text-gold-400">Lucky Coins</span>
            </h1>
            <p class="mt-4 text-lucky-secondary text-base sm:text-lg leading-relaxed">
                Start immediately as a Guest with <strong class="text-lucky-text">500 free Lucky Coins</strong>, compete on fair server-authoritative 60-second rounds, and verify your email anytime for <strong class="text-gold-400">+2,000 bonus coins</strong>.
            </p>
            <div class="mt-7 flex flex-wrap gap-3">
                <form method="POST" action="{{ route('web.guest') }}">
                    @csrf
                    <button class="lp-btn-gold px-6 py-3 text-sm sm:text-base">
                        Start Playing Free (500 Coins)
                    </button>
                </form>
                <a href="{{ route('register') }}" class="lp-btn-ghost px-6 py-3 text-sm sm:text-base">
                    Email Verify (+2,000 Coins)
                </a>
            </div>
        </div>
        <div class="lp-card-elevated p-6">
            <h2 class="text-xs font-bold uppercase tracking-wider text-gold-400 mb-4">Recent Official Results</h2>
            <div class="space-y-2.5">
                @forelse ($recentResults as $r)
                    <div class="flex items-center justify-between p-3 lp-surface-inset text-sm">
                        <div>
                            <div class="font-semibold text-lucky-text">{{ $r->game->name }} <span class="text-xs text-lucky-muted">#{{ $r->round_number }}</span></div>
                            <div class="text-xs text-lucky-muted">{{ $r->published_at?->setTimezone('Asia/Kolkata')->format('h:i:s A') }} IST</div>
                        </div>
                        <span class="px-3 py-1 rounded-lg text-xs font-bold text-white" style="background: {{ $r->result?->result_payload['color_hex'] ?? '#26324B' }}">
                            {{ $r->result?->result_payload['label'] ?? '' }}
                        </span>
                    </div>
                @empty
                    <p class="text-sm text-lucky-muted">Live 60-second rounds open immediately when you start playing!</p>
                @endforelse
            </div>
        </div>
    </div>
</section>

<section class="max-w-7xl mx-auto px-4 sm:px-6 py-12">
    <div class="flex items-center justify-between mb-6">
        <h2 class="text-2xl font-extrabold text-lucky-text">Featured Games</h2>
        <a href="{{ route('games') }}" class="text-sm font-semibold text-gold-400 hover:underline">View All Games &rarr;</a>
    </div>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
        @foreach ($games as $game)
            <div class="lp-card p-5 flex flex-col justify-between {{ $game->is_coming_soon ? 'opacity-75' : 'hover:border-gold-500/50 transition' }}">
                <div>
                    <img src="{{ $game->logo_path ?: '/images/luckyplay_logo.png' }}" alt="{{ $game->name }}" class="w-16 h-16 rounded-2xl mb-4 border border-obsidian-border">
                    <h3 class="font-bold text-lucky-text text-lg">{{ $game->name }}</h3>
                    <p class="text-xs text-lucky-muted mt-1.5 leading-relaxed">{{ $game->description }}</p>
                </div>
                <div class="mt-5">
                    @if ($game->is_coming_soon || !$game->is_enabled)
                        <span class="block text-center py-2 rounded-xl bg-obsidian-900 border border-obsidian-border text-lucky-muted text-xs font-semibold">Coming Soon</span>
                    @else
                        <a href="{{ route('play.game', $game->slug) }}" class="lp-btn-gold w-full py-2 text-xs">Play Now</a>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
</section>
@endsection
