@extends('public.layouts.app')
@section('title', $game->name . ' — LuckyPlay')

@section('content')
@php
    $isLionArena = $game->slug === 'lion_vs_elephant';
    $gameImage = $isLionArena ? 'lion_elephant.png' : $game->slug . '.png';
    $artSlug = [
        'color_prediction' => 'game-color-prediction',
        'lion_vs_elephant' => 'game-lion-elephant',
        'lucky_wheel' => 'game-lucky-wheel',
        'lucky_number' => 'game-lucky-number',
    ][$game->slug] ?? null;
    $hasRoyalArt = $artSlug && is_file(public_path("images/royal/{$artSlug}.webp"));
    $presets = $game->rules_json['presets'] ?? [10, 50, 100, 250, 500];
    $userBalance = (int) ($user->wallet?->balance ?? 0);
    $firstOption = $game->activeOptions->first();
    $optionTotals = $myPredictions
        ->groupBy('game_option_id')
        ->map(fn ($items) => (int) $items->sum('coins_staked'))
        ->all();

    $rawOptions = $game->activeOptions->map(fn ($option) => [
        'id' => $option->id,
        'label' => $option->label,
        'color' => $option->color_hex ?: '#D4AF37',
    ])->values();

    if ($rawOptions->count() > 0 && $rawOptions->count() <= 3) {
        $wheelSegments = collect();
        $repeatCount = $rawOptions->count() === 2 ? 3 : 2;
        for ($r = 0; $r < $repeatCount; $r++) {
            foreach ($rawOptions as $item) {
                $wheelSegments->push($item);
            }
        }
    } else {
        $wheelSegments = $rawOptions;
    }

    $optionGridClass = match (true) {
        $game->slug === 'lucky_number' => 'grid-cols-5 gap-1.5 sm:gap-2',
        $game->activeOptions->count() >= 6 => 'grid-cols-4 gap-1.5 sm:gap-2',
        $game->activeOptions->count() === 3 => 'grid-cols-3 gap-2 sm:gap-3',
        default => 'grid-cols-2 gap-3 sm:gap-5',
    };
@endphp

<!-- 3-Second Corner-to-Corner Royal Engagement Light Sweep -->
<div class="lp-screen-light-sweep" aria-hidden="true"></div>

<div class="max-w-5xl mx-auto px-3 sm:px-6 py-3 sm:py-4 space-y-2.5 sm:space-y-3">
    <!-- Unified Compact Header & Lock-In Timer (No Progress Status Bar) -->
    <div id="round-countdown-card" class="lp-royal-card px-3.5 py-2.5 sm:px-5 sm:py-3.5 transition border-2 border-[#F0D9D5]">
        <div class="flex flex-wrap items-center justify-between gap-2.5 sm:gap-4">
            <div class="flex items-center gap-3 min-w-0">
                @if ($hasRoyalArt)
                    <picture>
                        <source srcset="{{ asset("images/royal/{$artSlug}.webp") }}" type="image/webp">
                        <img src="{{ asset('images/games/' . $gameImage) }}" alt="{{ $game->name }}" width="56" height="56" decoding="async" class="w-10 h-10 sm:w-12 sm:h-12 rounded-2xl object-cover border border-[#D4AF37]/60 shadow-sm shrink-0">
                    </picture>
                @else
                    <img src="{{ asset('images/games/' . $gameImage) }}" alt="{{ $game->name }}" width="56" height="56" decoding="async" class="w-10 h-10 sm:w-12 sm:h-12 rounded-2xl object-cover border border-[#D4AF37]/60 shadow-sm shrink-0">
                @endif
                <div class="min-w-0">
                    <h1 class="text-base sm:text-xl font-extrabold text-[#191316] truncate">{{ $game->name }}</h1>
                    <div class="text-[11px] sm:text-xs text-[#77717A] mt-0.5 truncate">
                        Round #<span id="round-number">{{ $round?->round_number ?? '—' }}</span>
                        • {{ $game->min_coins }}–{{ $game->max_coins }} coins
                    </div>
                </div>
            </div>

            <div class="flex items-center gap-2 sm:gap-3 shrink-0">
                <div class="px-2.5 py-1.5 sm:px-3.5 sm:py-2 rounded-xl bg-[#F7F4EF] border border-[#D4AF37]/60 text-right">
                    <div class="text-[9px] sm:text-[10px] uppercase tracking-wider text-[#77717A] font-semibold">Balance</div>
                    <div id="arena-wallet-balance" class="text-sm sm:text-base font-extrabold text-[#8B0000]">{{ number_format($userBalance) }} Coins</div>
                </div>
                <div class="px-3 py-1.5 sm:px-4 sm:py-2 min-w-[74px] sm:min-w-[88px] rounded-xl bg-[#8B0000] border border-[#D4AF37]/60 text-center shadow-md">
                    <div class="text-[9px] sm:text-[10px] uppercase tracking-wider text-[#F4D77B] font-semibold">Lock In</div>
                    <div id="round-timer" class="text-base sm:text-xl font-extrabold text-white">--s</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Single-Strip Compact Recent Results Across All Games -->
    <div class="lp-royal-card px-3.5 py-1.5 flex items-center gap-2.5 overflow-hidden" aria-live="polite">
        <span class="text-[11px] font-extrabold uppercase tracking-wider text-[#8B0000] shrink-0 whitespace-nowrap">Recent Results</span>
        <div id="recent-results" class="flex items-center gap-1.5 overflow-x-auto whitespace-nowrap py-0.5 no-scrollbar">
            @forelse ($recentResults->filter(fn ($r) => filled($r->result?->result_payload['label'] ?? null)) as $r)
                <div class="recent-result shrink-0" data-round-id="{{ $r->id }}">
                    <span class="inline-block px-2 py-0.5 rounded-md text-[11px] font-extrabold text-white shadow-sm" style="background: {{ $r->result?->result_payload['color_hex'] ?? '#8B0000' }}">
                        {{ $r->result?->result_payload['label'] }}
                    </span>
                </div>
            @empty
                <span class="empty-results text-[#77717A] text-xs">Waiting for first official result.</span>
            @endforelse
        </div>
    </div>

    <div id="result-announcement" class="fixed left-1/2 top-20 z-50 hidden -translate-x-1/2 rounded-2xl border-2 border-[#F4D77B] bg-[#8B0000] px-6 py-3.5 text-center text-sm font-extrabold text-white shadow-2xl" role="status" aria-live="assertive"></div>

    <!-- Unified Royal Red Game & Zero-Scroll Prediction Stage -->
    <div id="royal-game-arena" class="lp-royal-hero relative overflow-hidden rounded-3xl p-3 sm:p-5 border-2 border-[#D4AF37]/60 text-white shadow-2xl space-y-2.5 sm:space-y-3.5">
        <div class="pointer-events-none absolute -top-24 -left-24 w-72 h-72 rounded-full bg-[radial-gradient(circle,rgba(244,215,123,0.22)_0%,rgba(212,175,55,0)_70%)]"></div>
        <div class="pointer-events-none absolute -bottom-24 -right-24 w-72 h-72 rounded-full bg-[radial-gradient(circle,rgba(244,215,123,0.2)_0%,rgba(212,175,55,0)_70%)]"></div>

        <input type="hidden" name="idempotency_key" id="idempotency-key">
        <input type="hidden" name="option_id" id="selected-option-id" value="{{ $firstOption?->id }}">

        <!-- Arena Top Meta Strip -->
        <div class="relative flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2">
                <span class="px-2.5 py-0.5 rounded-full bg-black/30 border border-[#F4D77B]/50 text-[#F4D77B] text-[10px] sm:text-[11px] font-extrabold uppercase tracking-wider">
                    Choose Your Prediction
                </span>
                <span id="selected-option-hint" class="text-xs font-bold text-white/95">
                    {{ $firstOption ? ($firstOption->label . ' (' . $firstOption->multiplierDecimal() . 'x)') : 'Select an option' }}
                </span>
            </div>
            <span id="round-pool-stats" class="text-[11px] text-[#F4D77B]/90 font-semibold">
                {{ $round?->total_predictions ?? 0 }} predictions • {{ number_format($round?->total_coins_staked ?? 0) }} coins
            </span>
        </div>

        @if ($isLionArena)
            <!-- Lion vs Elephant Medallion Head-to-Head Cards -->
            <div class="relative grid grid-cols-2 gap-3 sm:gap-5 items-stretch">
                @foreach ($game->activeOptions as $idx => $opt)
                    @php
                        $isLionOpt = strtolower($opt->option_key) === 'lion';
                        $medallionBase = $isLionOpt ? 'lion-medallion' : 'elephant-medallion';
                        $optTotal = $optionTotals[$opt->id] ?? 0;
                        $isFirstSelected = $idx === 0;
                    @endphp
                    <button type="button"
                        id="option-card-{{ $opt->id }}"
                        data-option-id="{{ $opt->id }}"
                        data-option-label="{{ $opt->label }}"
                        data-multiplier="{{ $opt->multiplierDecimal() }}"
                        data-color="{{ $opt->color_hex ?: '#D4AF37' }}"
                        onclick="selectOption({{ $opt->id }}, this)"
                        class="option-btn group relative flex flex-col items-center justify-between rounded-2xl p-2.5 sm:p-4 border-2 transition duration-200 overflow-hidden {{ $isFirstSelected ? 'border-[#F4D77B] bg-black/35 ring-2 ring-[#F4D77B]/70 shadow-xl' : 'border-white/25 bg-black/25 hover:border-[#F4D77B]/80' }}">

                        <div id="option-badge-{{ $opt->id }}"
                             class="absolute top-2 right-2 z-20 inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-[#191316]/90 border border-[#F4D77B] shadow-md">
                            <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" aria-hidden="true">
                                <circle cx="12" cy="12" r="10" fill="#D4AF37"/>
                                <circle cx="12" cy="12" r="7.5" fill="#F4D77B"/>
                                <path d="M12 7.5l1.35 2.75 3.03.44-2.19 2.13.52 3.02L12 14.42l-2.71 1.42.52-3.02-2.19-2.13 3.03-.44L12 7.5z" fill="#8B0000"/>
                            </svg>
                            <span id="option-total-{{ $opt->id }}" class="text-[11px] sm:text-xs font-extrabold text-[#F4D77B] tabular-nums">{{ number_format($optTotal) }}</span>
                        </div>

                        <div class="relative mt-2 mb-1.5 sm:mt-1 sm:mb-2 flex items-center justify-center">
                            <div class="relative w-20 h-20 sm:w-28 sm:h-28 rounded-full p-0.5 bg-gradient-to-br from-[#F4D77B] via-[#D4AF37] to-[#8B0000] shadow-lg group-hover:scale-105 transition-transform duration-200">
                                <picture>
                                    <source srcset="{{ asset("images/royal/{$medallionBase}.webp") }}" type="image/webp">
                                    <img src="{{ asset("images/royal/{$medallionBase}.jpg") }}"
                                         alt="{{ $opt->label }} Royal Medallion"
                                         width="280"
                                         height="280"
                                         loading="eager"
                                         decoding="async"
                                         class="w-full h-full rounded-full object-cover bg-[#5C0009]">
                                </picture>
                            </div>

                            <div id="coin-pile-{{ $opt->id }}" class="pointer-events-none absolute inset-0 flex items-end justify-end p-0.5">
                                <div class="coin-stack-tray flex -space-x-1.5 {{ $optTotal > 0 ? '' : 'hidden' }}" aria-hidden="true">
                                    @for ($c = 0; $c < 3; $c++)
                                        <span class="inline-block w-4 h-4 rounded-full bg-gradient-to-br from-[#FFF1A8] to-[#D4AF37] border border-[#720000] shadow"></span>
                                    @endfor
                                </div>
                            </div>
                        </div>

                        <div class="relative z-10 text-center">
                            <div class="text-sm sm:text-lg font-extrabold text-white uppercase tracking-wider leading-tight">{{ $opt->label }}</div>
                            <div class="text-[11px] sm:text-xs font-bold text-[#F4D77B] mt-0.5">{{ $opt->multiplierDecimal() }}x Reward</div>
                        </div>
                    </button>
                @endforeach

                <div class="pointer-events-none absolute left-1/2 top-1/2 z-20 -translate-x-1/2 -translate-y-1/2 w-9 h-9 sm:w-11 sm:h-11 rounded-full bg-gradient-to-br from-[#C8102E] to-[#720000] border-2 border-[#F4D77B] flex items-center justify-center text-[11px] sm:text-xs font-black text-[#F4D77B] shadow-2xl">
                    VS
                </div>
            </div>

            <!-- Unified In-Arena Coin Controls & Royal Play CTA -->
            <div class="relative rounded-2xl bg-black/28 border border-[#F4D77B]/35 p-3 sm:p-3.5 space-y-2.5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex flex-wrap items-center gap-1.5">
                        @foreach ($presets as $preset)
                            <button type="button" data-preset="{{ $preset }}" onclick="setStakeValue({{ $preset }})"
                                class="stake-preset-btn px-2.5 py-1 rounded-lg bg-white/10 border border-[#F4D77B]/35 hover:border-[#F4D77B] text-xs font-extrabold text-white transition">
                                {{ $preset }}
                            </button>
                        @endforeach
                        <button type="button" onclick="doubleStake()" class="px-2.5 py-1 rounded-lg bg-[#D4AF37]/25 border border-[#F4D77B]/60 text-xs font-extrabold text-[#F4D77B] hover:bg-[#D4AF37]/40 transition">2x</button>
                    </div>

                    <div class="flex items-center gap-2 text-xs">
                        <span class="text-white/75">Est. Win:</span>
                        <span id="potential-payout" class="font-extrabold text-[#F4D77B]">--</span>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-12 gap-2.5 items-center">
                    <div class="sm:col-span-5 flex items-center gap-1.5">
                        <button type="button" onclick="adjustStake(-{{ max(10, $game->min_coins) }})" aria-label="Decrease stake"
                            class="w-10 h-11 shrink-0 rounded-xl bg-black/35 border border-[#F4D77B]/40 text-white font-bold hover:border-[#F4D77B] transition">-{{ max(10, $game->min_coins) }}</button>
                        <input type="number" name="coins" id="stake-input" value="{{ $game->min_coins }}" min="{{ $game->min_coins }}" max="{{ $game->max_coins }}" required
                            class="w-full h-11 px-3 rounded-xl bg-white text-[#8B0000] font-extrabold text-center text-base border-2 border-[#F4D77B] focus:outline-none">
                        <button type="button" onclick="adjustStake({{ max(10, $game->min_coins) }})" aria-label="Increase stake"
                            class="w-10 h-11 shrink-0 rounded-xl bg-black/35 border border-[#F4D77B]/40 text-white font-bold hover:border-[#F4D77B] transition">+{{ max(10, $game->min_coins) }}</button>
                    </div>

                    <div class="sm:col-span-7">
                        <button type="button" id="submit-prediction-btn" onclick="submitRoyalPrediction()"
                            class="lp-royal-play-btn w-full px-5 py-2.5 text-sm sm:text-base disabled:opacity-50 disabled:cursor-not-allowed">
                            <svg class="w-5 h-5 text-[#720000] shrink-0" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                <circle cx="12" cy="12" r="10" fill="#8B0000"/>
                                <path d="M9.5 8v8l7-4-7-4z" fill="#FFF2B8"/>
                            </svg>
                            <span id="submit-prediction-label">Play Coins ({{ $game->min_coins }})</span>
                        </button>
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2 text-[11px]">
                    <span id="payout-meta" class="text-white/80">Select Lion or Elephant to play</span>
                    <span id="stake-warning" class="hidden font-bold text-[#FFE39A]"></span>
                </div>
            </div>
        @else
            <!-- Unified 3D Fortune Wheel + Zero-Scroll Options & Betting Controls -->
            <div class="lg:grid lg:grid-cols-12 lg:gap-5 items-center space-y-2 lg:space-y-0">
                <!-- Left (Desktop) / Top (Mobile): 3D Fortune Wheel -->
                <div class="lg:col-span-5 flex flex-col items-center justify-center">
                    <div class="lp-wheel-3d-stage relative flex flex-col items-center w-full max-w-[128px] sm:max-w-[215px] lg:max-w-[265px]">
                        <div class="relative z-10 -mb-2.5">
                            <svg class="w-6 h-5 sm:w-8 sm:h-7" viewBox="0 0 34 30" fill="none" aria-hidden="true">
                                <path d="M17 29L3 4C2.2 2.5 3.3 1 5 1H29C30.7 1 31.8 2.5 31 4L17 29Z" fill="url(#lpPtrGold)" stroke="#720000" stroke-width="2"/>
                                <circle cx="17" cy="8" r="3.5" fill="#C8102E" stroke="#F4D77B" stroke-width="1.5"/>
                                <defs>
                                    <linearGradient id="lpPtrGold" x1="3" y1="1" x2="31" y2="29" gradientUnits="userSpaceOnUse">
                                        <stop stop-color="#F4D77B"/>
                                        <stop offset="1" stop-color="#D4AF37"/>
                                    </linearGradient>
                                </defs>
                            </svg>
                        </div>

                        <div class="lp-wheel-3d-tilt w-full flex justify-center">
                            <canvas id="luckyWheelCanvas" width="320" height="320" class="w-full h-auto aspect-square" aria-label="3D {{ $game->name }} Wheel"></canvas>
                        </div>

                        <div class="w-28 sm:w-44 h-3 -mt-1 rounded-full bg-[radial-gradient(ellipse_at_center,rgba(0,0,0,0.48)_0%,rgba(0,0,0,0)_75%)]"></div>
                    </div>
                    <span class="hidden sm:inline-block mt-1.5 px-2.5 py-0.5 rounded-full bg-black/25 border border-[#F4D77B]/40 text-[#F4D77B] text-[10px] font-bold uppercase tracking-wider">
                        3D Royal Wheel
                    </span>
                </div>

                <!-- Right (Desktop) / Below Wheel (Mobile): Options + Corner Coin Totals + Coin Betting -->
                <div class="lg:col-span-7 space-y-2.5 sm:space-y-3">
                    <div class="grid {{ $optionGridClass }}">
                        @foreach ($game->activeOptions as $idx => $opt)
                            @php
                                $optTotal = $optionTotals[$opt->id] ?? 0;
                                $isFirstSelected = $idx === 0;
                                $isCompactGrid = $game->slug === 'lucky_number' || $game->activeOptions->count() >= 6;
                            @endphp
                            <button type="button"
                                id="option-card-{{ $opt->id }}"
                                data-option-id="{{ $opt->id }}"
                                data-option-label="{{ $opt->label }}"
                                data-multiplier="{{ $opt->multiplierDecimal() }}"
                                data-color="{{ $opt->color_hex ?: '#D4AF37' }}"
                                onclick="selectOption({{ $opt->id }}, this)"
                                class="option-btn group relative flex flex-col items-center justify-center rounded-xl sm:rounded-2xl {{ $isCompactGrid ? 'pt-4 pb-1 px-1 sm:pt-5 sm:pb-2 sm:px-2' : 'pt-5 pb-2.5 px-2 sm:pt-6 sm:pb-3 sm:px-3' }} border-2 transition duration-200 overflow-hidden {{ $isFirstSelected ? 'border-[#F4D77B] bg-black/35 ring-2 ring-[#F4D77B]/70 shadow-xl' : 'border-white/25 bg-black/25 hover:border-[#F4D77B]/80' }}">

                                <!-- Top-Right Corner Bet Total with Gold Coin Icon -->
                                <div id="option-badge-{{ $opt->id }}"
                                     class="absolute top-1 right-1 z-20 inline-flex items-center gap-0.5 px-1.5 py-0.5 rounded-full bg-[#191316]/90 border border-[#F4D77B] shadow">
                                    <svg class="w-2.5 h-2.5 sm:w-3 sm:h-3 shrink-0" viewBox="0 0 24 24" aria-hidden="true">
                                        <circle cx="12" cy="12" r="10" fill="#D4AF37"/>
                                        <circle cx="12" cy="12" r="7.5" fill="#F4D77B"/>
                                        <path d="M12 7.5l1.35 2.75 3.03.44-2.19 2.13.52 3.02L12 14.42l-2.71 1.42.52-3.02-2.19-2.13 3.03-.44L12 7.5z" fill="#8B0000"/>
                                    </svg>
                                    <span id="option-total-{{ $opt->id }}" class="text-[9px] sm:text-[10px] font-extrabold text-[#F4D77B] tabular-nums">{{ number_format($optTotal) }}</span>
                                </div>

                                @if ($game->slug !== 'lucky_number')
                                    <div class="w-5 h-5 sm:w-7 sm:h-7 rounded-full mb-1 border-2 border-[#F4D77B]/70 shadow-sm shrink-0" style="background: {{ $opt->color_hex ?: '#D4AF37' }}"></div>
                                @else
                                    <div class="w-6 h-6 sm:w-8 sm:h-8 rounded-full mb-0.5 flex items-center justify-center font-black text-xs sm:text-base text-white border border-[#F4D77B]/70 shadow-sm" style="background: {{ $opt->color_hex ?: '#D4AF37' }}">
                                        {{ $opt->label }}
                                    </div>
                                @endif

                                @if ($game->slug !== 'lucky_number')
                                    <div class="text-[11px] sm:text-sm font-extrabold text-white leading-tight truncate max-w-full">{{ $opt->label }}</div>
                                @endif
                                <div class="text-[10px] sm:text-[11px] font-bold text-[#F4D77B] leading-tight mt-0.5">{{ $opt->multiplierDecimal() }}x</div>

                                <!-- Flying Coins & Stacked Coin Pile Target -->
                                <div id="coin-pile-{{ $opt->id }}" class="pointer-events-none absolute inset-0 flex items-end justify-end p-1">
                                    <div class="coin-stack-tray flex -space-x-1 {{ $optTotal > 0 ? '' : 'hidden' }}" aria-hidden="true">
                                        @for ($c = 0; $c < 2; $c++)
                                            <span class="inline-block w-3 h-3 rounded-full bg-gradient-to-br from-[#FFF1A8] to-[#D4AF37] border border-[#720000] shadow"></span>
                                        @endfor
                                    </div>
                                </div>
                            </button>
                        @endforeach
                    </div>

                    <!-- Unified In-Arena Coin Controls & Royal Play CTA -->
                    <div class="relative rounded-2xl bg-black/28 border border-[#F4D77B]/35 p-2.5 sm:p-3.5 space-y-2">
                        <div class="flex flex-wrap items-center justify-between gap-1.5">
                            <div class="flex flex-wrap items-center gap-1">
                                @foreach ($presets as $preset)
                                    <button type="button" data-preset="{{ $preset }}" onclick="setStakeValue({{ $preset }})"
                                        class="stake-preset-btn px-2 sm:px-2.5 py-0.5 sm:py-1 rounded-lg bg-white/10 border border-[#F4D77B]/35 hover:border-[#F4D77B] text-[11px] sm:text-xs font-extrabold text-white transition">
                                        {{ $preset }}
                                    </button>
                                @endforeach
                                <button type="button" onclick="doubleStake()" class="px-2 sm:px-2.5 py-0.5 sm:py-1 rounded-lg bg-[#D4AF37]/25 border border-[#F4D77B]/60 text-[11px] sm:text-xs font-extrabold text-[#F4D77B] hover:bg-[#D4AF37]/40 transition">2x</button>
                            </div>

                            <div class="flex items-center gap-1.5 text-[11px] sm:text-xs">
                                <span class="text-white/75">Est. Win:</span>
                                <span id="potential-payout" class="font-extrabold text-[#F4D77B]">--</span>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-12 gap-2 items-center">
                            <div class="sm:col-span-5 flex items-center gap-1.5">
                                <button type="button" onclick="adjustStake(-{{ max(10, $game->min_coins) }})" aria-label="Decrease stake"
                                    class="w-9 h-10 sm:w-10 sm:h-11 shrink-0 rounded-xl bg-black/35 border border-[#F4D77B]/40 text-white text-xs sm:text-sm font-bold hover:border-[#F4D77B] transition">-{{ max(10, $game->min_coins) }}</button>
                                <input type="number" name="coins" id="stake-input" value="{{ $game->min_coins }}" min="{{ $game->min_coins }}" max="{{ $game->max_coins }}" required
                                    class="w-full h-10 sm:h-11 px-2.5 rounded-xl bg-white text-[#8B0000] font-extrabold text-center text-sm sm:text-base border-2 border-[#F4D77B] focus:outline-none">
                                <button type="button" onclick="adjustStake({{ max(10, $game->min_coins) }})" aria-label="Increase stake"
                                    class="w-9 h-10 sm:w-10 sm:h-11 shrink-0 rounded-xl bg-black/35 border border-[#F4D77B]/40 text-white text-xs sm:text-sm font-bold hover:border-[#F4D77B] transition">+{{ max(10, $game->min_coins) }}</button>
                            </div>

                            <div class="sm:col-span-7">
                                <button type="button" id="submit-prediction-btn" onclick="submitRoyalPrediction()"
                                    class="lp-royal-play-btn w-full min-h-[44px] px-4 py-2 text-xs sm:text-base disabled:opacity-50 disabled:cursor-not-allowed">
                                    <svg class="w-4 h-4 sm:w-5 sm:h-5 text-[#720000] shrink-0" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                        <circle cx="12" cy="12" r="10" fill="#8B0000"/>
                                        <path d="M9.5 8v8l7-4-7-4z" fill="#FFF2B8"/>
                                    </svg>
                                    <span id="submit-prediction-label">Play Coins ({{ $game->min_coins }})</span>
                                </button>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-2 text-[10px] sm:text-[11px]">
                            <span id="payout-meta" class="text-white/80">Select an option to play</span>
                            <span id="stake-warning" class="hidden font-bold text-[#FFE39A]"></span>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </div>

    <!-- Compact Round Entries Panel Below Arena -->
    <div class="lp-royal-card p-4 sm:p-5">
        <h2 class="font-extrabold text-[#191316] text-sm sm:text-base mb-2.5">Your Entries This Round</h2>
        <div id="my-predictions-list" class="space-y-2 text-sm">
            @forelse ($myPredictions as $p)
                <div class="p-2.5 lp-royal-surface-inset flex justify-between items-center">
                    <span class="text-[#191316] font-semibold">{{ $p->option?->label }} ({{ number_format($p->coins_staked) }} coins)</span>
                    <span class="text-[#168B48] font-bold">Est: {{ number_format($p->potential_reward) }}</span>
                </div>
            @empty
                <p class="text-[#77717A] text-xs sm:text-sm">No entries placed in this round yet.</p>
            @endforelse
        </div>
    </div>
</div>

<script>
const isLionArena = @json($isLionArena);
let serverOffsetMs = {{ now()->getTimestampMs() }} - Date.now();
let locksAtMs = {{ $round?->locks_at?->getTimestampMs() ?? 'null' }};
let currentRoundNumber = {{ (int) ($round?->round_number ?? 0) }};
let roundStatus = @json($round?->status ?? 'open');
let reloadedAfterLock = false;
let syncingRound = false;
let submittingBet = false;
let wheelRotationDegrees = 0;
let highlightedOptionId = null;
let selectedPreviewOptionId = @json($firstOption?->id);
let winningLightOn = false;
let winningLightTimer = null;
let announcementTimer = null;
let selectedMultiplier = {{ (float) ($firstOption?->multiplierDecimal() ?? 0) }};
let selectedLabel = @json($firstOption?->label ?? null);
let optionTotalsMap = @json($optionTotals);

const gameSlug = @json($game->slug);
const roundDurationSec = Math.max(1, {{ (int) ($game->round_duration_seconds ?: 60) }});
const minCoins = {{ (int) $game->min_coins }};
const maxCoins = {{ (int) $game->max_coins }};
let userBalance = {{ $userBalance }};
const stateUrl = @json(route('play.game.state', $game->slug));
const predictUrl = @json(route('play.predict', $game->slug));
const wheelSegments = @json($wheelSegments);
const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

function selectOption(id, btn) {
    document.getElementById('selected-option-id').value = id;
    selectedPreviewOptionId = id;
    selectedMultiplier = parseFloat(btn.dataset.multiplier || '0');
    selectedLabel = btn.dataset.optionLabel || '';

    document.querySelectorAll('.option-btn').forEach((b) => {
        b.classList.remove('border-[#F4D77B]', 'bg-black/35', 'ring-2', 'ring-[#F4D77B]/70', 'shadow-xl');
        b.classList.add('border-white/25', 'bg-black/25');
    });

    btn.classList.remove('border-white/25', 'bg-black/25');
    btn.classList.add('border-[#F4D77B]', 'bg-black/35', 'ring-2', 'ring-[#F4D77B]/70', 'shadow-xl');

    const hintEl = document.getElementById('selected-option-hint');
    if (hintEl) hintEl.textContent = selectedLabel + ' (' + selectedMultiplier + 'x)';
    if (typeof window.redrawRoyalWheel === 'function') {
        window.redrawRoyalWheel();
    }
    updateStakeCalculator();
}

function setStakeValue(val) {
    const input = document.getElementById('stake-input');
    const clamped = Math.max(minCoins, Math.min(maxCoins, Math.round(Number(val) || minCoins)));
    input.value = clamped;
    updateStakeCalculator();
}

function adjustStake(delta) {
    const input = document.getElementById('stake-input');
    setStakeValue((Number(input.value) || minCoins) + delta);
}

function doubleStake() {
    const input = document.getElementById('stake-input');
    setStakeValue((Number(input.value) || minCoins) * 2);
}

function updateStakeCalculator() {
    const input = document.getElementById('stake-input');
    if (!input) return;
    const stake = Number(input.value) || 0;
    const payoutEl = document.getElementById('potential-payout');
    const metaEl = document.getElementById('payout-meta');
    const warningEl = document.getElementById('stake-warning');

    document.querySelectorAll('.stake-preset-btn').forEach((btn) => {
        const active = Number(btn.dataset.preset) === stake;
        btn.classList.toggle('bg-[#D4AF37]', active);
        btn.classList.toggle('text-[#191316]', active);
        btn.classList.toggle('border-[#FFF2B8]', active);
        btn.classList.toggle('bg-white/10', !active);
        btn.classList.toggle('text-white', !active);
    });

    if (payoutEl && metaEl) {
        if (selectedMultiplier && selectedLabel) {
            const estimate = Math.round(stake * selectedMultiplier);
            payoutEl.textContent = estimate.toLocaleString() + ' Coins';
            metaEl.textContent = selectedLabel + ' • ' + selectedMultiplier + 'x multiplier';
        } else {
            payoutEl.textContent = '--';
            metaEl.textContent = 'Select an option to preview payout';
        }
    }

    let warn = '';
    if (stake < minCoins || stake > maxCoins) {
        warn = 'Stake must be between ' + minCoins + ' and ' + maxCoins + ' coins.';
    } else if (stake > userBalance) {
        warn = 'Insufficient Lucky Coins (' + userBalance.toLocaleString() + ' available).';
    }
    if (warningEl) {
        if (warn) {
            warningEl.textContent = warn;
            warningEl.classList.remove('hidden');
        } else {
            warningEl.classList.add('hidden');
        }
    }

    syncSubmitButtonState();
}

function syncSubmitButtonState() {
    const btn = document.getElementById('submit-prediction-btn');
    const labelEl = document.getElementById('submit-prediction-label');
    const timerEl = document.getElementById('round-timer');
    const input = document.getElementById('stake-input');
    if (!btn || !timerEl || !input) return;

    const remSec = parseInt(timerEl.textContent, 10);
    const isLocked = roundStatus !== 'open' || (Number.isFinite(remSec) && remSec <= 0);
    const stake = Number(input.value) || 0;
    const invalidStake = stake < minCoins || stake > maxCoins || stake > userBalance;

    btn.disabled = submittingBet || isLocked || invalidStake;
    const nextText = isLocked
        ? 'Round Locked'
        : ('Play ' + (selectedLabel ? selectedLabel + ' • ' : '') + stake.toLocaleString() + ' Coins');

    if (labelEl) {
        labelEl.textContent = nextText;
    } else {
        btn.textContent = nextText;
    }
}

function updateOptionCornerTotals(totalsMap) {
    if (!totalsMap || typeof totalsMap !== 'object') return;
    optionTotalsMap = Object.assign({}, totalsMap);
    document.querySelectorAll('[id^="option-total-"]').forEach((span) => {
        const optId = span.id.replace('option-total-', '');
        const total = Number(optionTotalsMap[optId] || 0);
        span.textContent = total.toLocaleString();
        const pile = document.getElementById('coin-pile-' + optId);
        const tray = pile?.querySelector('.coin-stack-tray');
        if (tray) {
            tray.classList.toggle('hidden', total <= 0);
        }
    });
}

function spawnCoinBurst(optionId) {
    const pile = document.getElementById('coin-pile-' + optionId);
    const playBtn = document.getElementById('submit-prediction-btn');
    if (!pile) return;

    let originY = 120;
    let originX = 0;
    if (playBtn) {
        const btnRect = playBtn.getBoundingClientRect();
        const pileRect = pile.getBoundingClientRect();
        originX = (btnRect.left + btnRect.width / 2) - (pileRect.left + pileRect.width / 2);
        originY = (btnRect.top + btnRect.height / 2) - (pileRect.top + pileRect.height / 2);
    }

    const coinSvg = '<svg viewBox="0 0 24 24" class="w-full h-full drop-shadow"><circle cx="12" cy="12" r="10.5" fill="#D4AF37" stroke="#720000" stroke-width="1.5"/><circle cx="12" cy="12" r="7.5" fill="#F4D77B"/><path d="M12 7.5l1.35 2.75 3.03.44-2.19 2.13.52 3.02L12 14.42l-2.71 1.42.52-3.02-2.19-2.13 3.03-.44L12 7.5z" fill="#8B0000"/></svg>';

    for (let i = 0; i < 8; i++) {
        const coin = document.createElement('div');
        coin.className = 'lp-flying-coin';
        coin.innerHTML = coinSvg;
        coin.style.left = '50%';
        coin.style.top = '50%';
        coin.style.marginLeft = '-12px';
        coin.style.marginTop = '-12px';
        coin.style.setProperty('--coin-tx', Math.round(originX + (Math.random() - 0.5) * 44) + 'px');
        coin.style.setProperty('--coin-ty', Math.round(originY) + 'px');
        coin.style.setProperty('--coin-ex', Math.round((Math.random() - 0.5) * 44) + 'px');
        coin.style.setProperty('--coin-ey', Math.round((Math.random() - 0.5) * 26) + 'px');
        coin.style.animationDelay = (i * 42) + 'ms';
        pile.appendChild(coin);
        window.setTimeout(() => coin.remove(), 950 + i * 42);
    }

    const badge = document.getElementById('option-badge-' + optionId);
    if (badge) {
        badge.classList.remove('lp-coin-badge-pop');
        void badge.offsetWidth;
        badge.classList.add('lp-coin-badge-pop');
    }
}

function submitRoyalPrediction() {
    if (submittingBet) return;
    const optionId = document.getElementById('selected-option-id')?.value;
    const stake = Number(document.getElementById('stake-input')?.value) || 0;
    const warningEl = document.getElementById('stake-warning');

    if (!optionId) {
        if (warningEl) {
            warningEl.textContent = 'Please select an option first.';
            warningEl.classList.remove('hidden');
        }
        return;
    }

    if (stake < minCoins || stake > maxCoins || stake > userBalance) {
        updateStakeCalculator();
        return;
    }

    const key = (crypto && crypto.randomUUID)
        ? crypto.randomUUID()
        : ('web-' + Date.now() + '-' + Math.random().toString(36).slice(2));
    document.getElementById('idempotency-key').value = key;

    submittingBet = true;
    syncSubmitButtonState();

    spawnCoinBurst(optionId);
    const prevOptionTotal = Number(optionTotalsMap[optionId] || 0);
    const nextTotals = Object.assign({}, optionTotalsMap, { [optionId]: prevOptionTotal + stake });
    updateOptionCornerTotals(nextTotals);

    const prevBalance = userBalance;
    updateWalletDisplays(Math.max(0, userBalance - stake));

    fetch(predictUrl, {
        method: 'POST',
        headers: {
            'Accept': 'application/json',
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrfToken,
            'X-Requested-With': 'XMLHttpRequest',
        },
        credentials: 'same-origin',
        body: JSON.stringify({
            option_id: Number(optionId),
            coins: stake,
            idempotency_key: key,
        }),
    })
        .then(async (response) => {
            const data = await response.json().catch(() => ({}));
            if (!response.ok) {
                throw { status: response.status, data };
            }
            return data;
        })
        .then((data) => {
            if (typeof data.wallet_balance === 'number') {
                updateWalletDisplays(data.wallet_balance);
            }
            if (data.option_totals) {
                updateOptionCornerTotals(data.option_totals);
            }
            if (Array.isArray(data.my_predictions)) {
                renderMyPredictions(data.my_predictions);
            }
            if (data.round) {
                const poolEl = document.getElementById('round-pool-stats');
                if (poolEl) {
                    poolEl.textContent = (data.round.total_predictions || 0) + ' predictions • ' + Number(data.round.total_coins_staked || 0).toLocaleString() + ' coins';
                }
            }
        })
        .catch((err) => {
            updateWalletDisplays(prevBalance);
            updateOptionCornerTotals(Object.assign({}, nextTotals, { [optionId]: prevOptionTotal }));
            if (err?.data?.redirect) {
                window.location.assign(err.data.redirect);
                return;
            }
            if (warningEl) {
                warningEl.textContent = err?.data?.message || 'Could not place bet right now. Please try again.';
                warningEl.classList.remove('hidden');
            }
        })
        .finally(() => {
            submittingBet = false;
            syncSubmitButtonState();
        });
}

const stakeInputEl = document.getElementById('stake-input');
if (stakeInputEl) {
    stakeInputEl.addEventListener('input', updateStakeCalculator);
    stakeInputEl.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') {
            e.preventDefault();
            submitRoyalPrediction();
        }
    });
}

function tickTimer() {
    if (!locksAtMs) return;
    const remMs = locksAtMs - (Date.now() + serverOffsetMs);
    const remSec = Math.max(0, Math.ceil(remMs / 1000));
    const el = document.getElementById('round-timer');
    const isLocked = remSec === 0 || roundStatus !== 'open';
    const isWarn = !isLocked && remSec <= 5;

    if (el) {
        el.textContent = remSec + 's';
        el.className = 'text-base sm:text-xl font-extrabold ' + (isWarn ? 'text-[#F4D77B]' : (isLocked ? 'text-[#F4D77B]' : 'text-white'));
    }

    syncSubmitButtonState();

    if (remSec === 0 && !reloadedAfterLock) {
        reloadedAfterLock = true;
        syncCurrentRound();
    }
}
tickTimer();
setInterval(tickTimer, 400);
updateStakeCalculator();

function addRecentResult(result) {
    const roundId = String(result.round_id ?? result.round_number ?? '');
    const recentResults = document.getElementById('recent-results');
    if (!recentResults || !roundId) return false;

    if (Array.from(recentResults.querySelectorAll('.recent-result')).some((item) => item.dataset.roundId === roundId)) {
        return false;
    }

    const payload = result.result_payload || result.result || {};
    const resultLabel = payload.label || result.label || '';
    if (!resultLabel) return false;

    const resultColor = payload.color_hex || '#8B0000';
    const item = document.createElement('div');
    item.className = 'recent-result shrink-0';
    item.dataset.roundId = roundId;

    const label = document.createElement('span');
    label.className = 'inline-block px-2 py-0.5 rounded-md text-[11px] font-extrabold text-white shadow-sm';
    label.style.background = resultColor;
    label.textContent = resultLabel;
    item.appendChild(label);
    recentResults.querySelector('.empty-results')?.remove();
    recentResults.prepend(item);

    while (recentResults.querySelectorAll('.recent-result').length > 10) {
        recentResults.lastElementChild.remove();
    }

    return true;
}

function showResultAnnouncement(label) {
    const announcement = document.getElementById('result-announcement');
    if (!announcement) return;
    announcement.textContent = 'Official Result: ' + label;
    announcement.classList.remove('hidden');
    window.clearTimeout(announcementTimer);
    announcementTimer = window.setTimeout(() => announcement.classList.add('hidden'), 3800);
}

function brightenColor(color) {
    if (!/^#[0-9a-f]{6}$/i.test(color)) return color;
    const channels = [1, 3, 5].map((offset) => parseInt(color.slice(offset, offset + 2), 16));
    return '#' + channels.map((channel) => Math.round(channel + (255 - channel) * 0.5).toString(16).padStart(2, '0')).join('');
}

function darkenColor(color) {
    if (!/^#[0-9a-f]{6}$/i.test(color)) return color;
    const channels = [1, 3, 5].map((offset) => parseInt(color.slice(offset, offset + 2), 16));
    return '#' + channels.map((channel) => Math.round(channel * 0.65).toString(16).padStart(2, '0')).join('');
}

@if (! $isLionArena)
(function setupRoyal3DWheel() {
    const canvas = document.getElementById('luckyWheelCanvas');
    if (!canvas || !wheelSegments.length) return;
    const ctx = canvas.getContext('2d');
    const cx = 160, cy = 154, outerRadius = 146, radius = 126;
    const arc = (2 * Math.PI) / Math.max(1, wheelSegments.length);

    function drawWheel() {
        ctx.clearRect(0, 0, canvas.width, canvas.height);

        const depthGrad = ctx.createLinearGradient(0, cy, 0, cy + outerRadius + 12);
        depthGrad.addColorStop(0, '#5A0000');
        depthGrad.addColorStop(0.5, '#8A6A16');
        depthGrad.addColorStop(1, '#3D0000');
        ctx.beginPath();
        ctx.arc(cx, cy + 10, outerRadius, 0, Math.PI * 2);
        ctx.fillStyle = depthGrad;
        ctx.fill();

        const bezelGrad = ctx.createLinearGradient(0, 0, canvas.width, canvas.height);
        bezelGrad.addColorStop(0, '#F4D77B');
        bezelGrad.addColorStop(0.35, '#D4AF37');
        bezelGrad.addColorStop(0.7, '#720000');
        bezelGrad.addColorStop(1, '#F4D77B');
        ctx.beginPath();
        ctx.arc(cx, cy, outerRadius, 0, 2 * Math.PI);
        ctx.fillStyle = bezelGrad;
        ctx.fill();
        ctx.strokeStyle = '#F4D77B';
        ctx.lineWidth = 2;
        ctx.stroke();

        ctx.beginPath();
        ctx.arc(cx, cy, radius + 6, 0, 2 * Math.PI);
        ctx.fillStyle = '#4A0008';
        ctx.fill();

        ctx.save();
        ctx.translate(cx, cy);
        ctx.rotate(wheelRotationDegrees * Math.PI / 180);
        wheelSegments.forEach((seg, i) => {
            const start = i * arc - Math.PI / 2;
            const isWinner = highlightedOptionId !== null && String(seg.id) === String(highlightedOptionId);
            const isSelected = selectedPreviewOptionId !== null && String(seg.id) === String(selectedPreviewOptionId);

            ctx.beginPath();
            ctx.moveTo(0, 0);
            ctx.arc(0, 0, radius, start, start + arc);
            ctx.closePath();

            const segGrad = ctx.createRadialGradient(0, 0, 18, 0, 0, radius);
            const baseCol = isWinner && winningLightOn ? brightenColor(seg.color) : seg.color;
            segGrad.addColorStop(0, darkenColor(baseCol));
            segGrad.addColorStop(0.75, baseCol);
            segGrad.addColorStop(1, darkenColor(baseCol));
            ctx.fillStyle = segGrad;
            ctx.fill();

            ctx.strokeStyle = isWinner && winningLightOn ? '#FFFFFF' : (isSelected ? '#F4D77B' : '#720000');
            ctx.lineWidth = isWinner && winningLightOn ? 4 : (isSelected ? 3 : 2);
            ctx.stroke();

            ctx.save();
            ctx.rotate(start + arc / 2);
            ctx.fillStyle = '#FFFFFF';
            ctx.shadowColor = 'rgba(0,0,0,0.6)';
            ctx.shadowBlur = 3;
            ctx.font = 'bold 11px sans-serif';
            ctx.textAlign = 'right';
            ctx.fillText(String(seg.label).slice(0, 11), radius - 14, 4);
            ctx.restore();
        });
        ctx.restore();

        const glossGrad = ctx.createRadialGradient(cx - 38, cy - 48, 8, cx, cy, radius);
        glossGrad.addColorStop(0, 'rgba(255,255,255,0.28)');
        glossGrad.addColorStop(0.45, 'rgba(255,255,255,0.06)');
        glossGrad.addColorStop(1, 'rgba(0,0,0,0.22)');
        ctx.beginPath();
        ctx.arc(cx, cy, radius, 0, 2 * Math.PI);
        ctx.fillStyle = glossGrad;
        ctx.fill();

        for (let index = 0; index < 24; index++) {
            const angle = index * Math.PI / 12;
            const bx = cx + Math.cos(angle) * (outerRadius - 9);
            const by = cy + Math.sin(angle) * (outerRadius - 9);
            ctx.beginPath();
            ctx.arc(bx, by, highlightedOptionId !== null ? 3.5 : 2.5, 0, 2 * Math.PI);
            if (highlightedOptionId !== null) {
                ctx.fillStyle = winningLightOn ? '#FFFFFF' : '#F4D77B';
                ctx.shadowColor = ctx.fillStyle;
                ctx.shadowBlur = winningLightOn ? 10 : 4;
            } else {
                ctx.fillStyle = index % 2 === 0 ? '#F4D77B' : '#8B0000';
                ctx.shadowBlur = 0;
            }
            ctx.fill();
        }
        ctx.shadowBlur = 0;

        const hubGrad = ctx.createRadialGradient(cx - 6, cy - 6, 3, cx, cy, 26);
        hubGrad.addColorStop(0, '#FFF2B2');
        hubGrad.addColorStop(0.5, '#D4AF37');
        hubGrad.addColorStop(1, '#7A5900');
        ctx.beginPath();
        ctx.arc(cx, cy, 24, 0, 2 * Math.PI);
        ctx.fillStyle = hubGrad;
        ctx.fill();

        ctx.beginPath();
        ctx.arc(cx, cy, 16, 0, 2 * Math.PI);
        ctx.fillStyle = '#8B0000';
        ctx.fill();

        ctx.beginPath();
        ctx.arc(cx, cy, 6, 0, 2 * Math.PI);
        ctx.fillStyle = '#F4D77B';
        ctx.fill();
    }

    window.redrawRoyalWheel = drawWheel;

    window.spinWheelTo = function (optionId) {
        const matchingIndices = wheelSegments
            .map((segment, index) => (String(segment.id) === String(optionId) ? index : -1))
            .filter((idx) => idx >= 0);
        if (!matchingIndices.length) return;

        const winnerIndex = matchingIndices[Math.floor(Math.random() * matchingIndices.length)];
        const segmentDegrees = 360 / wheelSegments.length;
        const targetAngle = ((-((winnerIndex + 0.5) * segmentDegrees) % 360) + 360) % 360;
        const currentAngle = ((wheelRotationDegrees % 360) + 360) % 360;
        const delta = (targetAngle - currentAngle + 360) % 360;
        const startRotation = wheelRotationDegrees;
        const targetRotation = startRotation + 1440 + delta;
        const startTime = performance.now();

        function animate(now) {
            const progress = Math.min(1, (now - startTime) / 1700);
            const eased = 1 - Math.pow(1 - progress, 4);
            wheelRotationDegrees = startRotation + (targetRotation - startRotation) * eased;
            drawWheel();

            if (progress < 1) {
                requestAnimationFrame(animate);
                return;
            }

            wheelRotationDegrees = targetRotation;
            highlightedOptionId = optionId;
            winningLightOn = true;
            drawWheel();
            window.clearInterval(winningLightTimer);
            window.clearTimeout(window.wheelHighlightTimeout);
            winningLightTimer = window.setInterval(() => {
                winningLightOn = !winningLightOn;
                drawWheel();
            }, 240);
            window.wheelHighlightTimeout = window.setTimeout(() => {
                window.clearInterval(winningLightTimer);
                highlightedOptionId = null;
                winningLightOn = false;
                drawWheel();
            }, 4000);
        }

        requestAnimationFrame(animate);
    };

    drawWheel();
})();
@endif

function handlePublishedResult(result, alreadyAdded = false) {
    const payload = result.result_payload || result.result || {};
    if (!alreadyAdded && !addRecentResult(result)) return;

    const label = payload.label || result.label || 'Result published';
    showResultAnnouncement(label);

    const optionId = result.winning_option_id || payload.option_id;
    if (optionId && typeof window.spinWheelTo === 'function') {
        window.spinWheelTo(optionId);
    }
}

function updateWalletDisplays(balance) {
    if (!Number.isFinite(balance)) return;
    userBalance = balance;
    const formatted = Number(balance).toLocaleString() + ' Coins';
    const arenaEl = document.getElementById('arena-wallet-balance');
    const navEl = document.getElementById('nav-wallet-balance');
    if (arenaEl) arenaEl.textContent = formatted;
    if (navEl) navEl.textContent = formatted;
    updateStakeCalculator();
}

function renderMyPredictions(predictions) {
    const container = document.getElementById('my-predictions-list');
    if (!container || !Array.isArray(predictions)) return;
    container.replaceChildren();
    if (predictions.length === 0) {
        const empty = document.createElement('p');
        empty.className = 'text-[#77717A] text-xs sm:text-sm';
        empty.textContent = 'No entries placed in this round yet.';
        container.appendChild(empty);
        return;
    }
    predictions.forEach((p) => {
        const row = document.createElement('div');
        row.className = 'p-2.5 lp-royal-surface-inset flex justify-between items-center';
        const left = document.createElement('span');
        left.className = 'text-[#191316] font-semibold';
        left.textContent = (p.option_label || '') + ' (' + Number(p.coins_staked || 0).toLocaleString() + ' coins)';
        const right = document.createElement('span');
        right.className = 'text-[#168B48] font-bold';
        right.textContent = 'Est: ' + Number(p.potential_reward || 0).toLocaleString();
        row.appendChild(left);
        row.appendChild(right);
        container.appendChild(row);
    });
}

function syncCurrentRound() {
    if (syncingRound) return;
    syncingRound = true;

    fetch(stateUrl, {
        headers: { Accept: 'application/json' },
        credentials: 'same-origin'
    })
        .then((response) => {
            if (!response.ok) throw new Error('Unable to sync round');
            return response.json();
        })
        .then((data) => {
            const serverTime = Date.parse(data.server_time_utc || '');
            if (Number.isFinite(serverTime)) serverOffsetMs = serverTime - Date.now();

            if (typeof data.wallet_balance === 'number') {
                updateWalletDisplays(data.wallet_balance);
            }
            if (Array.isArray(data.my_predictions)) {
                renderMyPredictions(data.my_predictions);
            }
            if (data.option_totals) {
                updateOptionCornerTotals(data.option_totals);
            }

            const results = data.recent_results || [];
            results.slice().reverse().forEach((result) => {
                const isNew = addRecentResult({
                    round_id: result.round_id,
                    round_number: result.round_number,
                    result_payload: result.result
                });
                if (isNew && results[0] && String(result.round_id) === String(results[0].round_id)) {
                    handlePublishedResult({
                        round_id: result.round_id,
                        round_number: result.round_number,
                        result_payload: result.result
                    }, true);
                }
            });

            if (data.round) {
                roundStatus = data.round.status;
                const poolEl = document.getElementById('round-pool-stats');
                if (poolEl) {
                    poolEl.textContent = (data.round.total_predictions || 0) + ' predictions • ' + Number(data.round.total_coins_staked || 0).toLocaleString() + ' coins';
                }
                if (data.round.status === 'open') {
                    const nextLock = Date.parse(data.round.locks_at_utc || '');
                    if (Number.isFinite(nextLock)) {
                        locksAtMs = nextLock;
                        currentRoundNumber = data.round.round_number;
                        const roundEl = document.getElementById('round-number');
                        if (roundEl) roundEl.textContent = data.round.round_number;
                        reloadedAfterLock = false;
                    }
                } else {
                    window.setTimeout(syncCurrentRound, 1000);
                }
            } else {
                window.setTimeout(syncCurrentRound, 1000);
            }
        })
        .catch(() => window.setTimeout(syncCurrentRound, 1500))
        .finally(() => { syncingRound = false; });
}

window.addEventListener('DOMContentLoaded', () => {
    if (window.Echo && typeof window.Echo.channel === 'function') {
        window.Echo.channel('game.' + gameSlug).listen('.ResultPublished', handlePublishedResult);
    }
    window.setInterval(() => {
        if (document.visibilityState === 'visible') {
            syncCurrentRound();
        }
    }, 10000);
});
</script>
@endsection
