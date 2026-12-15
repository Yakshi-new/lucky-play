@extends('public.layouts.app')
@section('title', 'Games — LuckyPlay')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 py-14">
    <h1 class="text-3xl font-extrabold text-lucky-text mb-2">LuckyPlay Games</h1>
    <p class="text-lucky-muted mb-8">Choose any live 60-second virtual coin game below. No real money required.</p>
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        @foreach ($games as $game)
            <div class="lp-card p-6 flex flex-col justify-between hover:border-gold-500/40 transition">
                <div>
                    <div class="flex items-center gap-4 mb-4">
                        <img src="{{ $game->logo_path ?: '/images/luckyplay_logo.png' }}" alt="{{ $game->name }}" class="w-16 h-16 rounded-2xl border border-obsidian-border">
                        <div>
                            <h2 class="text-xl font-bold text-lucky-text">{{ $game->name }}</h2>
                            <span class="text-xs text-lucky-muted">{{ $game->round_duration_seconds }}s rounds • {{ $game->min_coins }}–{{ $game->max_coins }} coins</span>
                        </div>
                    </div>
                    <p class="text-sm text-lucky-secondary mb-4">{{ $game->description }}</p>
                    @if ($game->activeOptions->isNotEmpty())
                        <div class="flex flex-wrap gap-1.5 mb-4">
                            @foreach ($game->activeOptions as $opt)
                                <span class="px-2.5 py-1 rounded-lg text-xs font-semibold text-white border border-white/10" style="background: {{ $opt->color_hex ?: '#1D263B' }}">
                                    {{ $opt->label }} ({{ $opt->multiplierDecimal() }}x)
                                </span>
                            @endforeach
                        </div>
                    @endif
                </div>
                @if ($game->is_coming_soon || !$game->is_enabled)
                    <span class="block text-center py-2.5 rounded-xl bg-obsidian-900 border border-obsidian-border text-lucky-muted text-sm font-semibold">Coming Soon</span>
                @else
                    <a href="{{ route('play.game', $game->slug) }}" class="lp-btn-gold w-full py-2.5 text-sm">Enter Arena</a>
                @endif
            </div>
        @endforeach
    </div>
</div>
@endsection
