<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="@yield('meta_description', 'LuckyPlay — Free-to-Play Virtual Coin Entertainment Gaming Platform. Play Color Prediction, Lion vs Elephant, Lucky Wheel, and Lucky Number with virtual Lucky Coins.')">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'LuckyPlay — Free-to-Play Virtual Coin Gaming')</title>
    <link rel="stylesheet" href="{{ asset('css/luckyplay.css') }}">
    @if (config('broadcasting.default') === 'reverb')
        <script src="{{ asset('vendor/luckyplay/pusher.min.js') }}" defer></script>
        <script src="{{ asset('vendor/luckyplay/echo.iife.js') }}" defer></script>
    @endif
</head>
<body class="lp-body min-h-screen flex flex-col antialiased overflow-x-hidden">
<header class="sticky top-0 z-40 bg-obsidian-900/90 backdrop-blur-md border-b border-obsidian-border">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
        <div class="flex items-center gap-3 shrink-0">
            <button type="button" id="mobile-nav-toggle" aria-label="Open navigation menu" aria-expanded="false" aria-controls="mobile-nav-drawer"
                class="lg:hidden inline-flex items-center justify-center w-10 h-10 rounded-xl bg-obsidian-850 border border-obsidian-border text-lucky-text hover:border-gold-500 transition">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                </svg>
            </button>
            <a href="{{ route('home') }}" class="flex items-center gap-2.5 shrink-0 whitespace-nowrap">
                <img src="/images/luckyplay_logo.png" alt="LuckyPlay" class="w-9 h-9 rounded-xl border border-obsidian-border">
                <span class="text-lg font-extrabold tracking-tight text-lucky-text">Lucky<span class="text-gold-400">Play</span></span>
            </a>
        </div>

        <nav class="hidden lg:flex items-center gap-5 text-sm font-medium text-lucky-secondary whitespace-nowrap" aria-label="Primary navigation">
            <a href="{{ route('home') }}" class="hover:text-gold-400 transition whitespace-nowrap">Home</a>
            <a href="{{ route('games') }}" class="hover:text-gold-400 transition whitespace-nowrap">Games</a>
            <a href="{{ route('how-to-play') }}" class="hover:text-gold-400 transition whitespace-nowrap">How To Play</a>
            <a href="{{ route('leaderboard') }}" class="hover:text-gold-400 transition whitespace-nowrap">Leaderboard</a>
            <a href="{{ route('faqs') }}" class="hover:text-gold-400 transition whitespace-nowrap">FAQs</a>
            <a href="{{ route('about') }}" class="hover:text-gold-400 transition whitespace-nowrap">About</a>
            <a href="{{ route('contact') }}" class="hover:text-gold-400 transition whitespace-nowrap">Contact</a>
        </nav>

        <div class="flex items-center gap-2.5 shrink-0 whitespace-nowrap">
            @auth('web')
                @php($navUser = Auth::guard('web')->user()->loadMissing('wallet'))
                <a href="{{ route('play.dashboard') }}" id="nav-wallet-balance" class="px-3 py-1.5 rounded-xl bg-obsidian-850 border border-gold-500/50 text-gold-400 text-xs sm:text-sm font-extrabold hover:border-gold-400 transition whitespace-nowrap">
                    {{ number_format($navUser->wallet?->balance ?? 0) }} Coins
                </a>
                <a href="{{ route('play.history') }}" class="hidden sm:inline-block text-sm font-medium text-lucky-secondary hover:text-gold-400 px-2 transition whitespace-nowrap">History</a>
                <a href="{{ route('play.profile') }}" class="hidden sm:inline-block text-sm font-medium text-lucky-secondary hover:text-gold-400 px-2 transition whitespace-nowrap">Profile</a>
            @else
                <a href="{{ route('login') }}" class="px-3.5 py-2 rounded-xl text-sm font-semibold text-lucky-secondary hover:bg-obsidian-800 hover:text-lucky-text transition whitespace-nowrap">Login</a>
                <a href="{{ route('register') }}" class="lp-btn-gold px-4 py-2 text-sm whitespace-nowrap">Play Free</a>
            @endauth
        </div>
    </div>
</header>

<!-- Mobile Navigation Drawer -->
<div id="mobile-nav-backdrop" class="fixed inset-0 z-50 hidden bg-obsidian-950/75 backdrop-blur-sm lg:hidden" aria-hidden="true"></div>
<aside id="mobile-nav-drawer" class="fixed inset-y-0 left-0 z-50 w-72 max-w-[85vw] -translate-x-full bg-obsidian-900 border-r border-obsidian-border transition-transform duration-200 lg:hidden flex flex-col" aria-label="Mobile navigation" aria-hidden="true">
    <div class="h-16 px-4 border-b border-obsidian-border flex items-center justify-between">
        <a href="{{ route('home') }}" class="flex items-center gap-2.5">
            <img src="/images/luckyplay_logo.png" alt="LuckyPlay" class="w-8 h-8 rounded-xl border border-obsidian-border">
            <span class="font-extrabold text-lucky-text">Lucky<span class="text-gold-400">Play</span></span>
        </a>
        <button type="button" id="mobile-nav-close" aria-label="Close navigation menu"
            class="w-9 h-9 rounded-xl bg-obsidian-850 border border-obsidian-border text-lucky-secondary hover:text-gold-400 flex items-center justify-center">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
            </svg>
        </button>
    </div>

    <nav class="p-4 space-y-1.5 text-sm font-semibold flex-1 overflow-y-auto">
        <a href="{{ route('home') }}" class="block px-3.5 py-2.5 rounded-xl text-lucky-secondary hover:bg-obsidian-850 hover:text-gold-400 transition">Home</a>
        <a href="{{ route('games') }}" class="block px-3.5 py-2.5 rounded-xl text-lucky-secondary hover:bg-obsidian-850 hover:text-gold-400 transition">Games</a>
        <a href="{{ route('how-to-play') }}" class="block px-3.5 py-2.5 rounded-xl text-lucky-secondary hover:bg-obsidian-850 hover:text-gold-400 transition">How To Play</a>
        <a href="{{ route('leaderboard') }}" class="block px-3.5 py-2.5 rounded-xl text-lucky-secondary hover:bg-obsidian-850 hover:text-gold-400 transition">Leaderboard</a>
        @php($hasApkDownload = is_file(public_path('downloads/luckyplay-release.apk')) || is_file(storage_path('app/luckyplay-release.apk')) || app()->isLocal() || config('app.debug'))
        @if ($hasApkDownload)
            <a href="{{ route('download.app') }}" class="block px-3.5 py-2.5 rounded-xl text-lucky-green hover:bg-obsidian-850 transition">Download Android APK</a>
        @endif
        @auth('web')
            <div class="pt-3 mt-3 border-t border-obsidian-border space-y-1.5">
                <a href="{{ route('play.dashboard') }}" class="block px-3.5 py-2.5 rounded-xl text-gold-400 bg-obsidian-850 border border-obsidian-border">Player Dashboard</a>
                <a href="{{ route('play.history') }}" class="block px-3.5 py-2.5 rounded-xl text-lucky-secondary hover:bg-obsidian-850 hover:text-gold-400 transition">History</a>
                <a href="{{ route('play.profile') }}" class="block px-3.5 py-2.5 rounded-xl text-lucky-secondary hover:bg-obsidian-850 hover:text-gold-400 transition">Profile</a>
            </div>
        @else
            <div class="pt-3 mt-3 border-t border-obsidian-border space-y-2">
                <a href="{{ route('login') }}" class="block text-center lp-btn-ghost py-2.5 text-sm">Login / Guest Play</a>
                <a href="{{ route('register') }}" class="block text-center lp-btn-gold py-2.5 text-sm">Play Free (+2,000 Coins)</a>
            </div>
        @endauth
    </nav>
</aside>

<main class="flex-1">
    @if (session('success'))
        <div class="max-w-7xl mx-auto px-4 sm:px-6 pt-4">
            <div class="p-3.5 rounded-xl bg-lucky-emerald/15 border border-lucky-green/40 text-lucky-green text-sm font-medium">{{ session('success') }}</div>
        </div>
    @endif
    @if (session('warning'))
        <div class="max-w-7xl mx-auto px-4 sm:px-6 pt-4">
            <div class="p-3.5 rounded-xl bg-gold-500/15 border border-gold-500/40 text-gold-400 text-sm font-medium">{{ session('warning') }}</div>
        </div>
    @endif
    @if ($errors->any())
        <div class="max-w-7xl mx-auto px-4 sm:px-6 pt-4">
            <div class="p-3.5 rounded-xl bg-lucky-red/15 border border-lucky-red/40 text-lucky-red text-sm font-medium">{{ $errors->first() }}</div>
        </div>
    @endif

    @yield('content')
</main>

<footer class="bg-obsidian-900 border-t border-obsidian-border mt-16">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 py-10 grid grid-cols-1 md:grid-cols-4 gap-8 text-sm">
        <div>
            <div class="flex items-center gap-2 mb-3">
                <img src="/images/luckyplay_logo.png" alt="LuckyPlay" class="w-7 h-7 rounded-lg border border-obsidian-border">
                <span class="font-bold text-lucky-text">LuckyPlay</span>
            </div>
            <p class="text-lucky-muted text-xs leading-relaxed">
                100% Free-to-Play Virtual Coin Entertainment Gaming Platform. Lucky Coins have zero cash value and cannot be deposited, withdrawn, or redeemed.
            </p>
        </div>
        <div>
            <h4 class="font-semibold text-lucky-text mb-2">Explore</h4>
            <ul class="space-y-1.5 text-lucky-muted">
                <li><a href="{{ route('games') }}" class="hover:text-gold-400 transition">Games</a></li>
                <li><a href="{{ route('how-to-play') }}" class="hover:text-gold-400 transition">How To Play</a></li>
                <li><a href="{{ route('leaderboard') }}" class="hover:text-gold-400 transition">Leaderboard</a></li>
                <li><a href="{{ route('faqs') }}" class="hover:text-gold-400 transition">FAQs</a></li>
            </ul>
        </div>
        <div>
            <h4 class="font-semibold text-lucky-text mb-2">Company & Legal</h4>
            <ul class="space-y-1.5 text-lucky-muted">
                <li><a href="{{ route('about') }}" class="hover:text-gold-400 transition">About Us</a></li>
                <li><a href="{{ route('contact') }}" class="hover:text-gold-400 transition">Contact Support</a></li>
                <li><a href="{{ route('privacy') }}" class="hover:text-gold-400 transition">Privacy Policy</a></li>
                <li><a href="{{ route('terms') }}" class="hover:text-gold-400 transition">Terms & Conditions</a></li>
            </ul>
        </div>
        <div>
            <h4 class="font-semibold text-lucky-text mb-2">Player Account</h4>
            <ul class="space-y-1.5 text-lucky-muted">
                <li><a href="{{ route('login') }}" class="hover:text-gold-400 transition">Login / Guest Play</a></li>
                <li><a href="{{ route('register') }}" class="hover:text-gold-400 transition">Email OTP (+2,000 Coins)</a></li>
                <li><a href="{{ route('play.dashboard') }}" class="hover:text-gold-400 transition">Web Game Arena</a></li>
                @if ($hasApkDownload ?? false)
                    <li><a href="{{ route('download.app') }}" class="text-lucky-green hover:text-gold-400 transition">Download Android APK</a></li>
                @endif
            </ul>
        </div>
    </div>
    <div class="border-t border-obsidian-border py-4 text-center text-xs text-lucky-muted">
        &copy; {{ date('Y') }} LuckyPlay Entertainment. Virtual Coins Only • Timezone: Asia/Kolkata (IST)
    </div>
</footer>

<section id="cookie-consent" class="fixed inset-x-0 bottom-0 z-50 hidden border-t border-obsidian-border bg-obsidian-900 shadow-2xl" aria-label="Cookie preferences" aria-live="polite">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <p class="max-w-3xl text-sm text-lucky-secondary">
            LuckyPlay uses essential cookies for sign-in and guest play. Optional cookies are not active unless you choose to accept them.
        </p>
        <div class="flex flex-wrap items-center gap-2">
            <button type="button" data-cookie-choice="declined" class="lp-btn-ghost px-3.5 py-2 text-sm">Decline optional</button>
            <button type="button" data-cookie-choice="accepted" class="lp-btn-gold px-3.5 py-2 text-sm">Accept optional</button>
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
</script>
</body>
</html>
