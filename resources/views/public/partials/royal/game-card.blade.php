@props(['game', 'index' => 0])
@php
    $artworkMap = [
        'color_prediction' => 'game-color-prediction',
        'lion_vs_elephant' => 'game-lion-elephant',
        'lucky_wheel' => 'game-lucky-wheel',
        'lucky_number' => 'game-lucky-number',
    ];
    $artBase = $artworkMap[$game->slug] ?? null;
    $hasRoyalArt = $artBase && is_file(public_path("images/royal/{$artBase}.webp"));
    $isPlayable = $game->isPlayable();
    $isPaused = $game->is_enabled && ! $game->is_coming_soon && $game->is_paused;
@endphp

<article class="lp-royal-card lp-stagger-card group flex flex-col overflow-hidden" style="animation-delay: {{ $index * 70 }}ms;">
    <div class="relative aspect-[4/3] w-full overflow-hidden bg-[#720000]">
        @if ($hasRoyalArt)
            <picture>
                <source srcset="{{ asset("images/royal/{$artBase}.webp") }}" type="image/webp">
                <img src="{{ asset("images/royal/{$artBase}.jpg") }}"
                     alt="{{ $game->name }} — LuckyPlay virtual coin game illustration"
                     width="640"
                     height="480"
                     loading="lazy"
                     decoding="async"
                     class="w-full h-full object-cover group-hover:scale-[1.04] transition-transform duration-300">
            </picture>
        @else
            <img src="{{ $game->logo_path ?: asset('images/luckyplay_logo.png') }}"
                 alt="{{ $game->name }} — LuckyPlay game artwork"
                 width="640"
                 height="480"
                 loading="lazy"
                 decoding="async"
                 class="w-full h-full object-cover group-hover:scale-[1.04] transition-transform duration-300">
        @endif

        <div class="pointer-events-none absolute inset-x-0 bottom-0 h-14 bg-gradient-to-t from-[#191316]/65 to-transparent"></div>

        <div class="absolute top-3 left-3 flex items-center gap-1.5">
            @if ($isPlayable)
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-white/95 text-[#168B48] text-[11px] font-bold shadow-sm border border-[#168B48]/25">
                    <span class="w-1.5 h-1.5 rounded-full bg-[#168B48]"></span>
                    {{ $game->round_duration_seconds ?: 60 }}s Live
                </span>
            @elseif ($isPaused)
                <span class="inline-flex items-center px-2.5 py-1 rounded-full bg-[#FFF9EB] text-[#9A6700] text-[11px] font-bold shadow-sm border border-[#D4AF37]/50">
                    Paused
                </span>
            @else
                <span class="inline-flex items-center px-2.5 py-1 rounded-full bg-white/90 text-[#77717A] text-[11px] font-bold shadow-sm border border-[#F0D9D5]">
                    Unavailable
                </span>
            @endif
        </div>

        <div class="absolute bottom-2.5 right-3">
            <span class="inline-flex items-center px-2.5 py-0.5 rounded-lg bg-[#191316]/75 backdrop-blur-sm text-[#F4D77B] text-[11px] font-semibold border border-[#D4AF37]/40">
                {{ number_format($game->min_coins) }}–{{ number_format($game->max_coins) }} Coins
            </span>
        </div>
    </div>

    <div class="p-5 flex-1 flex flex-col justify-between gap-4">
        <div>
            <h3 class="text-[19px] sm:text-[21px] font-bold text-[#191316] leading-snug group-hover:text-[#8B0000] transition-colors">
                {{ $game->name }}
            </h3>
            <p class="mt-1.5 text-sm text-[#77717A] leading-relaxed">
                {{ $game->description }}
            </p>
        </div>

        <div>
            @if ($isPlayable)
                <a href="{{ route('play.game', $game->slug) }}"
                   class="lp-btn-royal-red w-full px-4 py-2.5 text-sm">
                    <span>Play Now</span>
                    <svg class="w-4 h-4 text-[#F4D77B] transition-transform duration-200 group-hover:translate-x-0.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6"/>
                    </svg>
                </a>
            @elseif ($isPaused)
                <button type="button" disabled aria-disabled="true"
                        class="w-full min-h-[44px] px-4 py-2.5 rounded-xl bg-[#F7F4EF] border border-[#D4AF37]/40 text-[#9A6700] text-sm font-semibold cursor-not-allowed">
                    Temporarily Paused
                </button>
            @else
                <button type="button" disabled aria-disabled="true"
                        class="w-full min-h-[44px] px-4 py-2.5 rounded-xl bg-[#F7F4EF] border border-[#F0D9D5] text-[#77717A] text-sm font-semibold cursor-not-allowed">
                    Currently Unavailable
                </button>
            @endif
        </div>
    </div>
</article>
