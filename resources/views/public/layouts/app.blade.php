<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="@yield('meta_description', 'LuckyPlay — Free-to-Play Virtual Coin Entertainment Gaming Platform. Play Color Prediction, Lion vs Elephant, Lucky Wheel, and Lucky Number with virtual Lucky Coins.')">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'LuckyPlay — Free-to-Play Virtual Coin Gaming')</title>
    @stack('head')
    @php
        $cssVersion = @filemtime(public_path('css/luckyplay.css')) ?: 1;
    @endphp
    <link rel="stylesheet" href="{{ asset('css/luckyplay.css') }}?v={{ $cssVersion }}">
    @if (config('broadcasting.default') === 'reverb')
        <script src="{{ asset('vendor/luckyplay/pusher.min.js') }}" defer></script>
        <script src="{{ asset('vendor/luckyplay/echo.iife.js') }}" defer></script>
    @endif
</head>
@php
    $isRoyalTheme = ! View::hasSection('dark_theme');
    $navUser = Auth::guard('web')->check() ? Auth::guard('web')->user()->loadMissing('wallet') : null;
    $walletHref = $navUser ? route('play.dashboard') : (request()->routeIs('home') ? '#wallet-panel' : route('login'));
    $hasApkDownload = is_file(public_path('downloads/luckyplay-release.apk')) || is_file(storage_path('app/luckyplay-release.apk')) || app()->isLocal() || config('app.debug');
@endphp
<body class="@yield('body_class', 'lp-royal-body') font-sans min-h-screen flex flex-col antialiased overflow-x-hidden">
<div id="lp-nav-progress" class="fixed top-0 left-0 z-50 h-0.5 w-0 bg-gradient-to-r from-[#F4D77B] via-[#D4AF37] to-[#C8102E] transition-all duration-300 pointer-events-none opacity-0" aria-hidden="true"></div>
<header class="lp-royal-header sticky top-0 z-40">
    <div class="max-w-7xl mx-auto px-3 sm:px-6 h-16 sm:h-[72px] flex items-center justify-between gap-2 sm:gap-4">
        <!-- Left: Hamburger (mobile) + Logo + Crown + Brand -->
        <div class="flex items-center gap-2 sm:gap-3 shrink-0 min-w-0">
            <button type="button" id="mobile-nav-toggle" aria-label="Open navigation menu" aria-expanded="false" aria-controls="mobile-nav-drawer"
                class="lg:hidden inline-flex items-center justify-center w-11 h-11 rounded-xl bg-[#F7F4EF] border border-[#F0D9D5] text-[#191316] hover:border-[#C8102E] hover:text-[#C8102E] transition shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                </svg>
            </button>

            <a href="{{ route('home') }}" class="flex items-center gap-2 sm:gap-2.5 shrink-0 whitespace-nowrap group">
                <div class="relative shrink-0">
                    <img src="{{ asset('images/luckyplay_logo.png') }}" alt="LuckyPlay Logo" width="38" height="38"
                        class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl border border-[#F0D9D5] shadow-sm object-cover">
                    <span class="absolute -top-1.5 -right-1.5 w-5 h-5 rounded-full bg-[#8B0000] border border-[#F4D77B] flex items-center justify-center shadow-sm" aria-hidden="true">
                        <svg class="w-3 h-3 text-[#F4D77B]" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M5 16L3 6l5.5 4L12 4l3.5 6L21 6l-2 10H5zm0 2h14v2H5v-2z"/>
                        </svg>
                    </span>
                </div>
                <div class="flex items-center gap-1.5">
                    <span class="text-lg sm:text-xl font-extrabold tracking-tight text-[#191316]">
                        Lucky<span class="text-[#C8102E]">Play</span>
                    </span>
                </div>
            </a>
        </div>

        <!-- Center: Primary Desktop Navigation -->
        <nav class="hidden lg:flex items-center gap-1.5 text-[14.5px] font-medium whitespace-nowrap" aria-label="Primary navigation">
            @php
                $navItems = [
                    ['label' => 'Home', 'href' => route('home'), 'active' => request()->routeIs('home')],
                    ['label' => 'Games', 'href' => route('games'), 'active' => request()->routeIs('games', 'play.game')],
                    ['label' => 'Wallet', 'href' => $walletHref, 'active' => request()->routeIs('play.dashboard', 'play.history')],
                    ['label' => 'Leaderboard', 'href' => route('leaderboard'), 'active' => request()->routeIs('leaderboard')],
                    ['label' => 'About', 'href' => route('about'), 'active' => request()->routeIs('about')],
                    ['label' => 'Help', 'href' => route('faqs'), 'active' => request()->routeIs('faqs', 'how-to-play', 'contact')],
                ];
            @endphp
            @foreach ($navItems as $item)
                <a href="{{ $item['href'] }}"
                   class="px-3.5 py-2 rounded-full transition duration-150 whitespace-nowrap {{ $item['active']
                       ? 'bg-[#C8102E]/10 text-[#8B0000] font-semibold ring-1 ring-[#C8102E]/25'
                       : 'text-[#191316]/80 hover:text-[#C8102E] hover:bg-[#F7F4EF]' }}">
                    {{ $item['label'] }}
                </a>
            @endforeach
        </nav>

        <!-- Right: Coin Balance, Add Coins, Profile & Account/Login -->
        <div class="flex items-center gap-1.5 sm:gap-2.5 shrink-0 whitespace-nowrap">
            @if ($navUser)
                <a href="{{ route('play.dashboard') }}" id="nav-wallet-balance-wrap"
                   title="View Wallet & Player Dashboard"
                   class="inline-flex items-center gap-1.5 px-2.5 sm:px-3.5 min-h-[44px] rounded-xl bg-[#F7F4EF] border border-[#D4AF37]/70 text-[#191316] text-xs sm:text-sm font-bold hover:border-[#C8102E] hover:bg-[#FFF9EB] transition whitespace-nowrap">
                    <svg class="w-4 h-4 text-[#D4AF37] shrink-0" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                        <circle cx="12" cy="12" r="10" fill="#D4AF37"/>
                        <circle cx="12" cy="12" r="7.5" fill="#F4D77B"/>
                        <path d="M12 7.5l1.35 2.75 3.03.44-2.19 2.13.52 3.02L12 14.42l-2.71 1.42.52-3.02-2.19-2.13 3.03-.44L12 7.5z" fill="#8B0000"/>
                    </svg>
                    <span id="nav-wallet-balance" class="font-extrabold text-[#8B0000]">{{ number_format($navUser->wallet?->balance ?? 0) }} Coins</span>
                </a>

                <a href="{{ route('play.profile') }}" aria-label="Player Profile" title="Player Profile"
                   class="inline-flex items-center justify-center w-11 h-11 rounded-xl bg-[#F7F4EF] border border-[#F0D9D5] text-[#191316] hover:border-[#C8102E] hover:text-[#C8102E] transition shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                    </svg>
                </a>

                <a href="{{ route('play.dashboard') }}"
                   class="hidden sm:inline-flex lp-btn-royal-red px-4 text-sm whitespace-nowrap">
                    Account
                </a>
            @else
                <a href="{{ route('login') }}" aria-label="Account Profile & Login" title="Sign In"
                   class="inline-flex items-center justify-center w-11 h-11 sm:w-auto sm:px-3.5 rounded-xl bg-[#F7F4EF] border border-[#F0D9D5] text-[#191316] text-sm font-semibold hover:border-[#C8102E] hover:text-[#C8102E] transition shrink-0">
                    <svg class="w-5 h-5 sm:mr-1.5 text-[#8B0000]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                    </svg>
                    <span class="hidden sm:inline">Login</span>
                </a>

                <a href="{{ route('games') }}"
                   class="lp-btn-royal-red px-3.5 sm:px-4 text-xs sm:text-sm whitespace-nowrap">
                    <span class="sm:hidden">Play</span>
                    <span class="hidden sm:inline">Play Now</span>
                </a>
            @endif
        </div>
    </div>
</header>

<!-- Mobile Navigation Drawer -->
<div id="mobile-nav-backdrop" class="fixed inset-0 z-50 hidden bg-[#191316]/60 backdrop-blur-sm lg:hidden" aria-hidden="true"></div>
<aside id="mobile-nav-drawer" class="fixed inset-y-0 left-0 z-50 w-72 max-w-[85vw] -translate-x-full bg-white border-r-2 border-[#C8102E] shadow-2xl transition-transform duration-200 lg:hidden flex flex-col" aria-label="Mobile navigation" aria-hidden="true">
    <div class="h-16 px-4 border-b border-[#F0D9D5] flex items-center justify-between">
        <a href="{{ route('home') }}" class="flex items-center gap-2.5">
            <img src="{{ asset('images/luckyplay_logo.png') }}" alt="LuckyPlay" width="32" height="32" class="w-8 h-8 rounded-xl border border-[#F0D9D5]">
            <span class="font-extrabold text-[#191316]">Lucky<span class="text-[#C8102E]">Play</span></span>
        </a>
        <button type="button" id="mobile-nav-close" aria-label="Close navigation menu"
            class="w-11 h-11 rounded-xl bg-[#F7F4EF] border border-[#F0D9D5] text-[#191316] hover:border-[#C8102E] hover:text-[#C8102E] flex items-center justify-center">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
            </svg>
        </button>
    </div>

    <nav class="p-4 space-y-1.5 text-sm font-semibold flex-1 overflow-y-auto">
        <a href="{{ route('home') }}" class="flex items-center min-h-[44px] px-3.5 rounded-xl {{ request()->routeIs('home') ? 'bg-[#C8102E]/10 text-[#8B0000]' : 'text-[#191316] hover:bg-[#F7F4EF] hover:text-[#C8102E]' }} transition">Home</a>
        <a href="{{ route('games') }}" class="flex items-center min-h-[44px] px-3.5 rounded-xl {{ request()->routeIs('games', 'play.game') ? 'bg-[#C8102E]/10 text-[#8B0000]' : 'text-[#191316] hover:bg-[#F7F4EF] hover:text-[#C8102E]' }} transition">Games</a>
        <a href="{{ $walletHref }}" class="flex items-center min-h-[44px] px-3.5 rounded-xl text-[#191316] hover:bg-[#F7F4EF] hover:text-[#C8102E] transition">Wallet</a>
        <a href="{{ route('leaderboard') }}" class="flex items-center min-h-[44px] px-3.5 rounded-xl {{ request()->routeIs('leaderboard') ? 'bg-[#C8102E]/10 text-[#8B0000]' : 'text-[#191316] hover:bg-[#F7F4EF] hover:text-[#C8102E]' }} transition">Leaderboard</a>
        <a href="{{ route('about') }}" class="flex items-center min-h-[44px] px-3.5 rounded-xl {{ request()->routeIs('about') ? 'bg-[#C8102E]/10 text-[#8B0000]' : 'text-[#191316] hover:bg-[#F7F4EF] hover:text-[#C8102E]' }} transition">About</a>
        <a href="{{ route('faqs') }}" class="flex items-center min-h-[44px] px-3.5 rounded-xl {{ request()->routeIs('faqs') ? 'bg-[#C8102E]/10 text-[#8B0000]' : 'text-[#191316] hover:bg-[#F7F4EF] hover:text-[#C8102E]' }} transition">Help & FAQs</a>
        <a href="{{ route('how-to-play') }}" class="flex items-center min-h-[44px] px-3.5 rounded-xl text-[#191316] hover:bg-[#F7F4EF] hover:text-[#C8102E] transition">How To Play</a>
        @if ($hasApkDownload)
            <a href="{{ route('download.app') }}" class="flex items-center min-h-[44px] px-3.5 rounded-xl text-[#168B48] bg-[#168B48]/10 hover:bg-[#168B48]/15 transition">Download Android APK</a>
        @endif

        @if ($navUser)
            <div class="pt-3 mt-3 border-t border-[#F0D9D5] space-y-1.5">
                <a href="{{ route('play.dashboard') }}" class="flex items-center min-h-[44px] px-3.5 rounded-xl lp-btn-royal-red text-sm">Player Dashboard</a>
                <a href="{{ route('play.history') }}" class="flex items-center min-h-[44px] px-3.5 rounded-xl text-[#191316] hover:bg-[#F7F4EF] hover:text-[#C8102E] transition">History & Ledger</a>
                <a href="{{ route('play.profile') }}" class="flex items-center min-h-[44px] px-3.5 rounded-xl text-[#191316] hover:bg-[#F7F4EF] hover:text-[#C8102E] transition">Profile</a>
            </div>
        @else
            <div class="pt-3 mt-3 border-t border-[#F0D9D5] space-y-2.5">
                <a href="{{ route('login') }}" class="flex items-center justify-center min-h-[44px] rounded-xl border border-[#F0D9D5] bg-[#F7F4EF] text-[#191316] font-semibold text-sm hover:border-[#C8102E]">Login / Guest Play</a>
                <a href="{{ route('games') }}" class="w-full lp-btn-royal-gold py-2.5 px-4 text-sm">Play Now</a>
            </div>
        @endif
    </nav>
</aside>

<main class="flex-1">
    @if (session('success'))
        <div class="max-w-7xl mx-auto px-4 sm:px-6 pt-4">
            <div class="p-3.5 rounded-xl text-sm font-medium {{ $isRoyalTheme ? 'bg-[#168B48]/10 border border-[#168B48]/35 text-[#168B48]' : 'bg-lucky-emerald/15 border border-lucky-green/40 text-lucky-green' }}">
                {{ session('success') }}
            </div>
        </div>
    @endif
    @if (session('warning'))
        <div class="max-w-7xl mx-auto px-4 sm:px-6 pt-4">
            <div class="p-3.5 rounded-xl text-sm font-medium {{ $isRoyalTheme ? 'bg-[#D4AF37]/15 border border-[#D4AF37]/50 text-[#7A5900]' : 'bg-gold-500/15 border border-gold-500/40 text-gold-400' }}">
                {{ session('warning') }}
            </div>
        </div>
    @endif
    @if ($errors->any())
        <div class="max-w-7xl mx-auto px-4 sm:px-6 pt-4">
            <div class="p-3.5 rounded-xl text-sm font-medium {{ $isRoyalTheme ? 'bg-[#C8102E]/10 border border-[#C8102E]/35 text-[#8B0000]' : 'bg-lucky-red/15 border border-lucky-red/40 text-lucky-red' }}">
                {{ $errors->first() }}
            </div>
        </div>
    @endif

    @yield('content')
</main>

<footer class="lp-royal-footer relative overflow-hidden text-white {{ $isRoyalTheme ? 'mt-0' : 'mt-16' }}">
    <!-- Subtle Gold Decorative Filigree -->
    <svg class="pointer-events-none absolute right-0 top-0 h-56 w-56 text-[#F4D77B] opacity-[0.07]" viewBox="0 0 200 200" fill="none" aria-hidden="true">
        <circle cx="150" cy="50" r="90" stroke="currentColor" stroke-width="2" stroke-dasharray="6 6"/>
        <circle cx="150" cy="50" r="62" stroke="currentColor" stroke-width="1.5"/>
        <path d="M126 62l-8-28 20 14 12-22 12 22 20-14-8 28h-48z" fill="currentColor"/>
    </svg>

    <div class="h-1 w-full bg-gradient-to-r from-[#8B0000] via-[#F4D77B] to-[#8B0000]"></div>

    <div class="relative max-w-7xl mx-auto px-4 sm:px-6 py-12 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-8 text-sm">
        <div class="space-y-3">
            <a href="{{ route('home') }}" class="inline-flex items-center gap-2.5">
                <img src="{{ asset('images/luckyplay_logo.png') }}" alt="LuckyPlay" width="36" height="36" class="w-9 h-9 rounded-xl border border-[#F4D77B]/60">
                <div>
                    <div class="flex items-center gap-1.5 font-extrabold text-lg text-white">
                        <span>LuckyPlay</span>
                        <svg class="w-4 h-4 text-[#F4D77B]" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                            <path d="M5 16L3 6l5.5 4L12 4l3.5 6L21 6l-2 10H5zm0 2h14v2H5v-2z"/>
                        </svg>
                    </div>
                    <div class="text-xs font-semibold tracking-wide text-[#F4D77B]">Play Smart. Win Big.</div>
                </div>
            </a>
            <p class="text-white/80 text-xs leading-relaxed">
                100% Free-to-Play Virtual Coin Entertainment Platform. Virtual Lucky Coins have zero monetary value and cannot be deposited, withdrawn, or redeemed.
            </p>
        </div>

        <div>
            <h4 class="font-bold text-[#F4D77B] uppercase tracking-wider text-xs mb-3">Quick Links</h4>
            <ul class="space-y-2 text-white/85">
                <li><a href="{{ route('games') }}" class="inline-flex items-center min-h-[32px] hover:text-[#F4D77B] transition">Games</a></li>
                <li><a href="{{ $walletHref }}" class="inline-flex items-center min-h-[32px] hover:text-[#F4D77B] transition">Wallet</a></li>
                <li><a href="{{ route('leaderboard') }}" class="inline-flex items-center min-h-[32px] hover:text-[#F4D77B] transition">Leaderboard</a></li>
                <li><a href="{{ route('how-to-play') }}" class="inline-flex items-center min-h-[32px] hover:text-[#F4D77B] transition">How To Play</a></li>
            </ul>
        </div>

        <div>
            <h4 class="font-bold text-[#F4D77B] uppercase tracking-wider text-xs mb-3">Support & Policies</h4>
            <ul class="space-y-2 text-white/85">
                <li><a href="{{ route('about') }}" class="inline-flex items-center min-h-[32px] hover:text-[#F4D77B] transition">About</a></li>
                <li><a href="{{ route('faqs') }}" class="inline-flex items-center min-h-[32px] hover:text-[#F4D77B] transition">Help & FAQs</a></li>
                <li><a href="{{ route('contact') }}" class="inline-flex items-center min-h-[32px] hover:text-[#F4D77B] transition">Contact Support</a></li>
                <li><a href="{{ route('home') }}#responsible-play" class="inline-flex items-center min-h-[32px] hover:text-[#F4D77B] transition">Responsible Play</a></li>
            </ul>
        </div>

        <div>
            <h4 class="font-bold text-[#F4D77B] uppercase tracking-wider text-xs mb-3">Legal & Account</h4>
            <ul class="space-y-2 text-white/85">
                <li><a href="{{ route('terms') }}" class="inline-flex items-center min-h-[32px] hover:text-[#F4D77B] transition">Terms and Conditions</a></li>
                <li><a href="{{ route('privacy') }}" class="inline-flex items-center min-h-[32px] hover:text-[#F4D77B] transition">Privacy Policy</a></li>
                <li><a href="{{ route('login') }}" class="inline-flex items-center min-h-[32px] hover:text-[#F4D77B] transition">Login / Guest Play</a></li>
                @if ($hasApkDownload)
                    <li><a href="{{ route('download.app') }}" class="inline-flex items-center min-h-[32px] text-[#F4D77B] font-semibold hover:underline transition">Download Android APK</a></li>
                @endif
            </ul>
        </div>
    </div>

    <div class="max-w-7xl mx-auto px-4 sm:px-6">
        <div class="lp-gold-divider"></div>
    </div>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 py-5 flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-white/80">
        <span>&copy; {{ date('Y') }} LuckyPlay Entertainment. All rights reserved.</span>
        <span>18+ Virtual Coins Only • Timezone: Asia/Kolkata (IST)</span>
    </div>
</footer>

<section id="cookie-consent" class="fixed inset-x-0 bottom-0 z-50 hidden border-t-2 border-[#D4AF37] bg-white text-[#191316] shadow-2xl" aria-label="Cookie preferences" aria-live="polite">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <p class="max-w-3xl text-sm text-[#191316]/85">
            LuckyPlay uses essential cookies for sign-in and guest play. Optional cookies are not active unless you choose to accept them.
        </p>
        <div class="flex flex-wrap items-center gap-2.5">
            <button type="button" data-cookie-choice="declined" class="px-4 min-h-[44px] rounded-xl border border-[#F0D9D5] bg-[#F7F4EF] text-[#191316] text-sm font-semibold hover:border-[#C8102E] transition">Decline optional</button>
            <button type="button" data-cookie-choice="accepted" class="lp-btn-royal-gold px-4 text-sm">Accept optional</button>
        </div>
    </div>
</section>

<script>
(function () {
    const toggleBtn = document.getElementById('mobile-nav-toggle');
    const closeBtn = document.getElementById('mobile-nav-close');
    const drawer = document.getElementById('mobile-nav-drawer');
    const backdrop = document.getElementById('mobile-nav-backdrop');

    function openDrawer() {
        if (!drawer || !backdrop) return;
        drawer.classList.remove('-translate-x-full');
        drawer.setAttribute('aria-hidden', 'false');
        backdrop.classList.remove('hidden');
        toggleBtn?.setAttribute('aria-expanded', 'true');
    }

    function closeDrawer() {
        if (!drawer || !backdrop) return;
        drawer.classList.add('-translate-x-full');
        drawer.setAttribute('aria-hidden', 'true');
        backdrop.classList.add('hidden');
        toggleBtn?.setAttribute('aria-expanded', 'false');
    }

    toggleBtn?.addEventListener('click', openDrawer);
    closeBtn?.addEventListener('click', closeDrawer);
    backdrop?.addEventListener('click', closeDrawer);
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') closeDrawer();
    });
})();

(function () {
    const banner = document.getElementById('cookie-consent');
    const choiceKey = 'luckyplay_optional_cookie_consent';

    function showBanner() {
        banner.classList.remove('hidden');
        document.body.style.paddingBottom = banner.offsetHeight + 'px';
    }

    function hideBanner() {
        banner.classList.add('hidden');
        document.body.style.paddingBottom = '';
    }

    try {
        if (!['accepted', 'declined'].includes(window.localStorage.getItem(choiceKey))) {
            showBanner();
        }
    } catch (error) {
        showBanner();
    }

    banner.querySelectorAll('[data-cookie-choice]').forEach((button) => {
        button.addEventListener('click', () => {
            try {
                window.localStorage.setItem(choiceKey, button.dataset.cookieChoice);
            } catch {}
            hideBanner();
        });
    });

    window.addEventListener('resize', () => {
        if (!banner.classList.contains('hidden')) {
            document.body.style.paddingBottom = banner.offsetHeight + 'px';
        }
    });
})();

(function () {
    const bar = document.getElementById('lp-nav-progress');
    if (bar) {
        const startProgress = () => {
            bar.style.opacity = '1';
            bar.style.width = '72%';
        };
        document.addEventListener('click', (event) => {
            const link = event.target.closest('a[href]');
            if (!link || link.target === '_blank' || event.metaKey || event.ctrlKey || event.shiftKey) return;
            const href = link.getAttribute('href') || '';
            if (href.startsWith('#') || href.startsWith('javascript:')) return;
            startProgress();
        });
        document.addEventListener('submit', () => startProgress());
        window.addEventListener('pageshow', () => {
            bar.style.opacity = '0';
            bar.style.width = '0%';
        });
    }

    window.addEventListener('load', () => {
        const recordPerf = () => {
            try {
                const nav = performance.getEntriesByType('navigation')[0];
                if (!nav) return;
                window.__luckyplayPerf = {
                    ttfbMs: Math.round(nav.responseStart - nav.requestStart),
                    domInteractiveMs: Math.round(nav.domInteractive),
                    loadMs: Math.round(nav.loadEventEnd || performance.now())
                };
            } catch {}
        };
        if ('requestIdleCallback' in window) {
            window.requestIdleCallback(recordPerf, { timeout: 1500 });
        } else {
            window.setTimeout(recordPerf, 50);
        }
    });
})();
</script>
@stack('scripts')
</body>
</html>
