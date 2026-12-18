@extends('public.layouts.app')
@section('title', 'Games — LuckyPlay')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 py-10 sm:py-14 space-y-8">
    <div class="lp-royal-hero rounded-3xl px-6 py-8 sm:px-10 sm:py-10 text-white border border-[#D4AF37]/40">
        <span class="text-xs font-bold uppercase tracking-wider text-[#F4D77B]">Live 60-Second Arenas</span>
        <h1 class="mt-1 text-3xl sm:text-4xl font-extrabold tracking-tight">LuckyPlay Games</h1>
        <p class="mt-2 text-sm sm:text-base text-white/90 max-w-2xl">
            Choose any live 60-second virtual coin game below. Every arena features our Royal 3D Prize Wheel and fair server-authoritative rounds with zero real money.
        </p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        @foreach ($games as $game)
            @php
                $artSlug = [
                    'color_prediction' => 'game-color-prediction',
                    'lion_vs_elephant' => 'game-lion-elephant',
                    'lucky_wheel' => 'game-lucky-wheel',
                    'lucky_number' => 'game-lucky-number',
                ][$game->slug] ?? null;
                $hasRoyalArt = $artSlug && is_file(public_path("images/royal/{$artSlug}.webp"));
            @endphp
            <div class="lp-royal-card overflow-hidden flex flex-col justify-between">
                <div>
                    <div class="relative aspect-[4/3] w-full overflow-hidden bg-[#720000]">
                        @if ($hasRoyalArt)
                            <picture>
                                <source srcset="{{ asset("images/royal/{$artSlug}.webp") }}" type="image/webp">
                                <img src="{{ $game->logo_path ?: asset("images/royal/{$artSlug}.jpg") }}" alt="{{ $game->name }}" width="640" height="480" loading="{{ $loop->index < 3 ? 'eager' : 'lazy' }}" decoding="async" class="w-full h-full object-cover">
                            </picture>
                        @else
                            <img src="{{ $game->logo_path ?: '/images/luckyplay_logo.png' }}" alt="{{ $game->name }}" width="640" height="480" loading="{{ $loop->index < 3 ? 'eager' : 'lazy' }}" decoding="async" class="w-full h-full object-cover">
                        @endif
                        <div class="absolute bottom-2.5 right-3">
                            <span class="px-2.5 py-1 rounded-lg bg-[#191316]/80 text-[#F4D77B] text-xs font-semibold border border-[#D4AF37]/40">
                                {{ $game->round_duration_seconds }}s • {{ $game->min_coins }}–{{ $game->max_coins }} coins
                            </span>
                        </div>
                    </div>

                    <div class="p-5">
                        <h2 class="text-xl font-extrabold text-[#191316] mb-2">{{ $game->name }}</h2>
                        <p class="text-sm text-[#77717A] mb-4 leading-relaxed">{{ $game->description }}</p>
                        @if ($game->activeOptions->isNotEmpty())
                            <div class="flex flex-wrap gap-1.5">
                                @foreach ($game->activeOptions as $opt)
                                    <span class="px-2.5 py-1 rounded-lg text-xs font-semibold text-white shadow-sm" style="background: {{ $opt->color_hex ?: '#8B0000' }}">
                                        {{ $opt->label }} ({{ $opt->multiplierDecimal() }}x)
                                    </span>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>

                <div class="px-5 pb-5">
                    @if ($game->is_coming_soon || !$game->is_enabled)
                        <span class="block text-center py-2.5 rounded-xl bg-[#F7F4EF] border border-[#F0D9D5] text-[#77717A] text-sm font-semibold">Coming Soon</span>
                    @elseif ($game->is_paused)
                        <span class="block text-center py-2.5 rounded-xl bg-[#D4AF37]/15 border border-[#D4AF37]/40 text-[#9A6700] text-sm font-semibold">Paused</span>
                    @else
                        <a href="{{ route('play.game', $game->slug) }}" class="lp-btn-royal-red w-full py-2.5 text-sm">Enter Arena</a>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
</div>
@endsection
