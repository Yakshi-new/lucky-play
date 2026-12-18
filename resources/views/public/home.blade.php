@extends('public.layouts.app')

@section('royal_theme', '1')
@section('body_class', 'lp-royal-body')
@section('title', 'LuckyPlay — Play. Win. Enjoy. | Free-to-Play Virtual Coin Gaming')
@section('meta_description', 'Welcome to LuckyPlay. Play fast 60-second virtual coin games — Color Prediction, Lion vs Elephant, Lucky Wheel, and Lucky Number — with free Lucky Coins and zero real money.')

@push('head')
    <link rel="preload" as="image" href="{{ asset('images/royal/hero-mascot.webp') }}" type="image/webp">
@endpush

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 py-6 sm:py-10 space-y-12 sm:space-y-16">
    <!-- 1. Hero Section -->
    <section class="lp-royal-hero relative overflow-hidden rounded-3xl px-5 py-8 sm:px-10 sm:py-12 lg:px-14 lg:py-14 border border-[#D4AF37]/40" aria-labelledby="hero-heading">
        <!-- Subtle Decorative Patterns & Gold Lighting -->
        <div class="lp-animate-aura pointer-events-none absolute -top-24 -right-20 w-96 h-96 rounded-full bg-[radial-gradient(circle,rgba(244,215,123,0.28)_0%,rgba(212,175,55,0)_70%)]"></div>
        <div class="pointer-events-none absolute -bottom-24 -left-20 w-80 h-80 rounded-full bg-[radial-gradient(circle,rgba(244,215,123,0.16)_0%,rgba(212,175,55,0)_72%)]"></div>
        <svg class="pointer-events-none absolute inset-0 w-full h-full opacity-[0.06]" viewBox="0 0 1200 500" fill="none" preserveAspectRatio="none" aria-hidden="true">
            <circle cx="140" cy="70" r="180" stroke="#F4D77B" stroke-width="1.5" stroke-dasharray="6 8"/>
            <circle cx="1060" cy="430" r="210" stroke="#F4D77B" stroke-width="1.5" stroke-dasharray="6 8"/>
        </svg>

        <div class="relative grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10 items-center">
            <!-- Left Content -->
            <div class="lg:col-span-7 lp-animate-hero text-center lg:text-left">
                <span class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-black/25 border border-[#F4D77B]/45 text-[#F4D77B] text-xs sm:text-sm font-semibold tracking-wide">
                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                        <path d="M5 16L3 6l5.5 4L12 4l3.5 6L21 6l-2 10H5zm0 2h14v2H5v-2z"/>
                    </svg>
                    <span>Welcome to LuckyPlay</span>
                </span>

                <h1 id="hero-heading" class="mt-4 text-4xl sm:text-5xl lg:text-[56px] xl:text-[62px] font-extrabold text-white tracking-tight leading-[1.07]">
                    Play. Win. <span class="text-[#F4D77B]">Enjoy.</span>
                </h1>

                <p class="mt-3 text-lg sm:text-xl font-semibold text-[#F4D77B]/95">
                    Your Ultimate Gaming Destination.
                </p>

                <p class="mt-3 text-sm sm:text-base text-white/90 leading-relaxed max-w-xl mx-auto lg:mx-0">
                    Experience fast 60-second virtual coin games on a Royal Red &amp; Gold stage — play Color Prediction, Lion vs Elephant, Lucky Wheel, and Lucky Number in real time with virtual Lucky Coins and zero real money.
                </p>

                <div class="mt-7 flex flex-wrap items-center justify-center lg:justify-start gap-3.5">
                    @auth('web')
                        <a href="#our-games" class="lp-btn-royal-gold px-7 py-3.5 text-sm sm:text-base font-bold">
                            <span>Start Playing</span>
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6"/>
                            </svg>
                        </a>
                        <a href="{{ route('play.dashboard') }}" class="lp-btn-royal-outline px-6 py-3.5 text-sm sm:text-base">
                            Open My Wallet
                        </a>
                    @else
                        <a href="{{ route('register') }}" class="lp-btn-royal-gold px-7 py-3.5 text-sm sm:text-base font-bold">
                            <span>Join &amp; Play (+100 Free Coins)</span>
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6"/>
                            </svg>
                        </a>
                        <a href="{{ route('login') }}" class="lp-btn-royal-outline px-6 py-3.5 text-sm sm:text-base">
                            Sign In
                        </a>
                    @endauth
                </div>

                <div class="mt-7 flex flex-wrap items-center justify-center lg:justify-start gap-2.5 text-xs text-white/85">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-white/10 border border-white/15">
                        <span class="w-2 h-2 rounded-full bg-[#168B48] ring-2 ring-white/60"></span>
                        60s Synchronized Rounds
                    </span>
                    <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-white/10 border border-white/15">
                        <span class="w-2 h-2 rounded-full bg-[#F4D77B]"></span>
                        Virtual Lucky Coins Only
                    </span>
                    <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-white/10 border border-white/15">
                        <span class="w-2 h-2 rounded-full bg-[#F4D77B]"></span>
                        +{{ number_format($dailyRewardCoins) }} Daily Streak Reward
                    </span>
                </div>
            </div>

            <!-- Right Content: Custom Gaming Mascot Illustration -->
            <div class="lg:col-span-5 lp-animate-hero-delay flex justify-center">
                <div class="relative w-full max-w-[320px] sm:max-w-[390px] lg:max-w-[430px]">
                    <div class="pointer-events-none absolute -inset-3 rounded-[2rem] bg-gradient-to-br from-[#F4D77B]/35 via-transparent to-[#D4AF37]/25 blur-md"></div>
                    <div class="lp-animate-float relative rounded-3xl p-2 bg-gradient-to-br from-[#F4D77B]/70 via-[#D4AF37]/30 to-[#F4D77B]/60 shadow-2xl">
                        <picture>
                            <source srcset="{{ asset('images/royal/hero-mascot.webp') }}" type="image/webp">
                            <img src="{{ asset('images/royal/hero-mascot.jpg') }}"
                                 alt="LuckyPlay royal lion mascot with gold crown, floating gold coins, playing cards, and prize wheel"
                                 width="760"
                                 height="760"
                                 fetchpriority="high"
                                 loading="eager"
                                 decoding="async"
                                 class="w-full h-auto aspect-square object-cover rounded-[1.25rem] bg-[#720000]">
                        </picture>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- 2. Featured Games Section -->
    <section id="our-games" class="space-y-6 scroll-mt-24" aria-labelledby="our-games-heading">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-[#C8102E]">Live 60-Second Arenas</span>
                <h2 id="our-games-heading" class="mt-1 text-[28px] sm:text-[34px] font-extrabold text-[#191316] tracking-tight leading-tight">
                    Our Games
                </h2>
                <p class="mt-1.5 text-sm sm:text-base text-[#77717A]">
                    Choose your favorite game and start playing now!
                </p>
            </div>
            <a href="{{ route('games') }}"
               class="inline-flex items-center gap-1.5 min-h-[44px] px-4 rounded-xl bg-white border border-[#F0D9D5] text-sm font-semibold text-[#8B0000] hover:border-[#D4AF37] hover:bg-[#FFF9EB] transition shadow-sm">
                <span>View All Games</span>
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                </svg>
            </a>
        </div>

        @if ($featuredGames->isNotEmpty())
            <div class="grid grid-cols-1 min-[420px]:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-6">
                @foreach ($featuredGames as $idx => $game)
                    @include('public.partials.royal.game-card', ['game' => $game, 'index' => $idx])
                @endforeach
            </div>
        @else
            <div class="lp-royal-card p-8 text-center">
                <h3 class="text-lg font-bold text-[#191316]">No games are currently active</h3>
                <p class="mt-1 text-sm text-[#77717A]">Please check back shortly when rounds open.</p>
            </div>
        @endif
    </section>

    <!-- 3. Wallet & Player Statistics -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-stretch">
        <div class="lg:col-span-7">
            @include('public.partials.royal.wallet-panel', ['player' => $player, 'dailyReward' => $dailyReward])
        </div>
        <div class="lg:col-span-5 flex">
            <div class="w-full flex">
                @include('public.partials.royal.player-stats', ['player' => $player, 'playerStats' => $playerStats])
            </div>
        </div>
    </div>

    <!-- 4. Recent Games Activity & Official Outcomes -->
    @include('public.partials.royal.recent-activity', [
        'player' => $player,
        'recentPredictions' => $recentPredictions,
        'recentResults' => $recentResults,
    ])

    <!-- 5. Supporting Feature Highlights -->
    <section class="space-y-6" aria-labelledby="features-heading">
        <div class="max-w-2xl">
            <span class="text-xs font-bold uppercase tracking-wider text-[#C8102E]">Platform Highlights</span>
            <h2 id="features-heading" class="mt-1 text-[28px] sm:text-[34px] font-extrabold text-[#191316] tracking-tight leading-tight">
                Why Players Choose LuckyPlay
            </h2>
            <p class="mt-1.5 text-sm sm:text-base text-[#77717A]">
                Built for transparent virtual coin entertainment across web and Android.
            </p>
        </div>

        @php
            $features = [
                [
                    'title' => 'Easy to Play',
                    'desc' => 'Start immediately as a Guest or sign in to your account — no complex onboarding.',
                    'icon' => 'M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
                ],
                [
                    'title' => 'Fast Game Rounds',
                    'desc' => 'Synchronized 60-second rounds lock cleanly and settle via server-authoritative cryptographic randomness.',
                    'icon' => 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z',
                ],
                [
                    'title' => 'Virtual Coin Entertainment',
                    'desc' => '100% virtual Lucky Coins for entertainment only, with daily streak check-ins and full round transparency.',
                    'icon' => 'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
                ],
                [
                    'title' => 'Player Account History',
                    'desc' => 'Every prediction, settled round outcome, and coin ledger movement is saved to your personal history.',
                    'icon' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2',
                ],
                [
                    'title' => 'Help and Support',
                    'desc' => 'Read clear game guides, check FAQs, or contact LuckyPlay Support anytime for assistance.',
                    'icon' => 'M18.364 5.636l-3.536 3.536m0 5.656l3.536 3.536M9.172 9.172L5.636 5.636m3.536 9.192l-3.536 3.536M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-5 0a4 4 0 11-8 0 4 4 0 018 0z',
                ],
            ];
        @endphp

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4 sm:gap-5">
            @foreach ($features as $feature)
                <div class="lp-royal-card p-5 flex flex-col gap-3">
                    <div class="w-11 h-11 rounded-2xl bg-gradient-to-br from-[#C8102E] to-[#8B0000] text-[#F4D77B] flex items-center justify-center shadow-md shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="{{ $feature['icon'] }}"/>
                        </svg>
                    </div>
                    <h3 class="text-base font-bold text-[#191316]">{{ $feature['title'] }}</h3>
                    <p class="text-xs sm:text-sm text-[#77717A] leading-relaxed">{{ $feature['desc'] }}</p>
                </div>
            @endforeach
        </div>
    </section>

    <!-- 6. Responsible Play & Policy Notice -->
    <section id="responsible-play" class="rounded-3xl bg-white border border-[#F0D9D5] p-6 sm:p-8 shadow-sm scroll-mt-24" aria-labelledby="responsible-play-heading">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-6">
            <div class="space-y-2 max-w-3xl">
                <div class="inline-flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-[#8B0000]">
                    <span class="px-2 py-0.5 rounded bg-[#C8102E]/10 border border-[#C8102E]/25">18+ Only</span>
                    <span>Responsible Virtual Play</span>
                </div>
                <h2 id="responsible-play-heading" class="text-xl sm:text-2xl font-extrabold text-[#191316]">
                    100% Free-to-Play Virtual Coin Entertainment
                </h2>
                <p class="text-sm text-[#77717A] leading-relaxed">
                    LuckyPlay does not support real-money gambling, cash deposits, withdrawals, peer-to-peer transfers, or redeemable prizes. Virtual Lucky Coins are strictly for entertainment and hold no monetary value, and outcomes are never guaranteed.
                </p>
            </div>
            <div class="flex flex-wrap gap-2.5 shrink-0">
                <a href="{{ route('how-to-play') }}" class="inline-flex items-center min-h-[44px] px-4 rounded-xl bg-[#F7F4EF] border border-[#F0D9D5] text-xs sm:text-sm font-semibold text-[#191316] hover:border-[#C8102E] hover:text-[#8B0000] transition">
                    How To Play
                </a>
                <a href="{{ route('terms') }}" class="inline-flex items-center min-h-[44px] px-4 rounded-xl bg-[#F7F4EF] border border-[#F0D9D5] text-xs sm:text-sm font-semibold text-[#191316] hover:border-[#C8102E] hover:text-[#8B0000] transition">
                    Terms &amp; Conditions
                </a>
                <a href="{{ route('privacy') }}" class="inline-flex items-center min-h-[44px] px-4 rounded-xl bg-[#F7F4EF] border border-[#F0D9D5] text-xs sm:text-sm font-semibold text-[#191316] hover:border-[#C8102E] hover:text-[#8B0000] transition">
                    Privacy Policy
                </a>
                <a href="{{ route('contact') }}" class="inline-flex items-center min-h-[44px] px-4 rounded-xl bg-[#F7F4EF] border border-[#F0D9D5] text-xs sm:text-sm font-semibold text-[#191316] hover:border-[#C8102E] hover:text-[#8B0000] transition">
                    Contact Support
                </a>
            </div>
        </div>
    </section>
</div>
@endsection

@push('scripts')
<script>
(function () {
    document.addEventListener('click', function (event) {
        const refreshBtn = event.target.closest('#refresh-wallet-btn');
        if (!refreshBtn) return;

        const walletSkeleton = document.getElementById('wallet-skeleton');
        const walletContent = document.getElementById('wallet-content');
        const activitySkeleton = document.getElementById('activity-skeleton');
        const activityContent = document.getElementById('activity-content');

        refreshBtn.disabled = true;
        walletContent?.classList.add('hidden');
        walletSkeleton?.classList.remove('hidden');
        activityContent?.classList.add('hidden');
        activitySkeleton?.classList.remove('hidden');

        fetch(window.location.href, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin'
        })
            .then((res) => {
                if (!res.ok) throw new Error('Refresh failed');
                return res.text();
            })
            .then((html) => {
                const doc = new DOMParser().parseFromString(html, 'text/html');
                const nextWallet = doc.getElementById('wallet-content');
                const nextActivity = doc.getElementById('activity-content');
                const nextNavBal = doc.getElementById('nav-wallet-balance');

                if (nextWallet && walletContent) walletContent.innerHTML = nextWallet.innerHTML;
                if (nextActivity && activityContent) activityContent.innerHTML = nextActivity.innerHTML;
                if (nextNavBal && document.getElementById('nav-wallet-balance')) {
                    document.getElementById('nav-wallet-balance').textContent = nextNavBal.textContent;
                }
            })
            .catch(() => {})
            .finally(() => {
                walletSkeleton?.classList.add('hidden');
                walletContent?.classList.remove('hidden');
                activitySkeleton?.classList.add('hidden');
                activityContent?.classList.remove('hidden');
                const reboundBtn = document.getElementById('refresh-wallet-btn');
                if (reboundBtn) reboundBtn.disabled = false;
            });
    });
})();
</script>
@endpush
