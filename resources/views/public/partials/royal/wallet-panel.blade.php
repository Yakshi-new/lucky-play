@props(['player' => null, 'dailyReward' => null])

<section id="wallet-panel" class="lp-royal-wallet relative overflow-hidden rounded-3xl p-6 sm:p-8 text-white border border-[#D4AF37]/45" aria-labelledby="wallet-heading">
    <!-- Decorative Coin Graphics -->
    <svg class="pointer-events-none absolute -right-8 -top-8 w-48 h-48 text-[#F4D77B] opacity-15" viewBox="0 0 180 180" fill="none" aria-hidden="true">
        <circle cx="95" cy="85" r="64" stroke="currentColor" stroke-width="3" stroke-dasharray="7 6"/>
        <circle cx="95" cy="85" r="46" stroke="currentColor" stroke-width="2"/>
        <circle cx="42" cy="132" r="22" stroke="currentColor" stroke-width="2"/>
    </svg>
    <svg class="pointer-events-none absolute right-20 bottom-4 w-20 h-20 text-[#F4D77B] opacity-15 hidden sm:block" viewBox="0 0 80 80" fill="none" aria-hidden="true">
        <circle cx="40" cy="40" r="30" fill="currentColor" fill-opacity="0.25" stroke="currentColor" stroke-width="2"/>
        <path d="M40 22l4.2 8.5 9.4 1.4-6.8 6.6 1.6 9.3L40 43.4l-8.4 4.4 1.6-9.3-6.8-6.6 9.4-1.4L40 22z" fill="currentColor"/>
    </svg>

    <!-- Loading Skeleton (shown only during live refresh) -->
    <div id="wallet-skeleton" class="hidden space-y-5" aria-hidden="true">
        <div class="flex items-center justify-between">
            <div class="lp-skeleton-dark h-5 w-36 rounded-lg"></div>
            <div class="lp-skeleton-dark h-7 w-24 rounded-full"></div>
        </div>
        <div class="lp-skeleton-dark h-12 w-56 rounded-xl"></div>
        <div class="flex flex-wrap gap-3 pt-1">
            <div class="lp-skeleton-dark h-11 w-44 rounded-xl"></div>
            <div class="lp-skeleton-dark h-11 w-36 rounded-xl"></div>
        </div>
    </div>

    <div id="wallet-content" class="relative space-y-6">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="flex items-center gap-3">
                <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-[#F4D77B] to-[#D4AF37] p-0.5 shadow-lg shrink-0">
                    <div class="w-full h-full rounded-[14px] bg-[#720000] flex items-center justify-center">
                        <svg class="w-7 h-7 text-[#F4D77B]" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                            <circle cx="12" cy="12" r="9.5" fill="#D4AF37"/>
                            <circle cx="12" cy="12" r="7" fill="#F4D77B"/>
                            <path d="M12 7.2l1.4 2.85 3.14.46-2.27 2.21.54 3.13L12 14.37l-2.81 1.48.54-3.13-2.27-2.21 3.14-.46L12 7.2z" fill="#8B0000"/>
                        </svg>
                    </div>
                </div>
                <div>
                    <h2 id="wallet-heading" class="text-xl sm:text-2xl font-extrabold text-white tracking-tight">My Wallet</h2>
                    <p class="text-xs text-[#F4D77B]/90 font-medium">
                        @if ($player)
                            {{ ucfirst($player->account_type) }} Account • Virtual Coins Only
                        @else
                            Free-to-Play Virtual Coin Balance
                        @endif
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2">
                @if ($player)
                    <span class="inline-flex items-center px-3 py-1 rounded-full bg-white/10 border border-[#F4D77B]/40 text-[#F4D77B] text-xs font-semibold">
                        {{ $player->isGuest() ? 'Guest Session' : 'Verified Player' }}
                    </span>
                    <button type="button" id="refresh-wallet-btn" title="Refresh wallet & activity"
                            class="inline-flex items-center justify-center w-11 h-11 rounded-xl bg-white/10 border border-white/20 text-white hover:border-[#F4D77B] hover:text-[#F4D77B] transition"
                            aria-label="Refresh wallet balance">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                        </svg>
                    </button>
                @else
                    <span class="inline-flex items-center px-3 py-1 rounded-full bg-white/10 border border-[#F4D77B]/35 text-[#F4D77B] text-xs font-semibold">
                        Not Signed In
                    </span>
                @endif
            </div>
        </div>

        <div class="rounded-2xl bg-black/20 border border-[#F4D77B]/25 p-5">
            <div class="text-xs uppercase tracking-wider text-white/75 font-semibold">Current Virtual Coin Balance</div>
            @if ($player)
                <div class="mt-1.5 flex items-baseline gap-2.5 flex-wrap">
                    <span class="text-3xl sm:text-4xl font-extrabold text-[#F4D77B] tracking-tight">
                        {{ number_format($player->wallet?->balance ?? 0) }}
                    </span>
                    <span class="text-sm sm:text-base font-semibold text-white/90">Lucky Coins</span>
                </div>
                <p class="mt-2 text-xs text-white/75">
                    Virtual entertainment balance for 60-second LuckyPlay rounds. Non-redeemable, zero cash value.
                </p>
            @else
                <div class="mt-1.5 flex items-baseline gap-2.5 flex-wrap">
                    <span class="text-3xl sm:text-4xl font-extrabold text-[#F4D77B] tracking-tight">0</span>
                    <span class="text-sm sm:text-base font-semibold text-white/90">Lucky Coins (No active session)</span>
                </div>
                <p class="mt-2 text-xs text-white/80 leading-relaxed">
                    Start a Guest session or sign in to track your virtual Lucky Coins wallet, daily streak, and round history.
                </p>
            @endif
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            @if ($player)
                @if ($dailyReward && $dailyReward['can_claim'])
                    <form method="POST" action="{{ route('play.daily-reward') }}">
                        @csrf
                        <button type="submit" class="lp-btn-royal-gold px-4 text-xs sm:text-sm whitespace-nowrap">
                            Claim Daily +{{ number_format($dailyReward['reward_amount']) }} Coins
                        </button>
                    </form>
                @elseif ($dailyReward)
                    <span class="inline-flex items-center min-h-[44px] px-3.5 rounded-xl bg-white/10 border border-[#F4D77B]/35 text-[#F4D77B] text-xs sm:text-sm font-semibold whitespace-nowrap">
                        Daily Claimed • Streak Day {{ $dailyReward['current_streak'] }}
                    </span>
                @endif

                <a href="{{ route('play.history') }}" class="lp-btn-royal-outline px-3.5 text-xs sm:text-sm whitespace-nowrap">
                    Transaction Ledger
                </a>
                <a href="{{ route('play.dashboard') }}" class="lp-btn-royal-outline px-3.5 text-xs sm:text-sm whitespace-nowrap">
                    Wallet History
                </a>
            @else
                <a href="{{ route('register') }}" class="lp-btn-royal-gold px-5 text-sm">
                    Register Under Admin
                </a>
                <a href="{{ route('login') }}" class="lp-btn-royal-outline px-5 text-sm">
                    Sign In (Phone / Email)
                </a>
            @endif
        </div>
    </div>
</section>
