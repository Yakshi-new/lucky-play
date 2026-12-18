@extends('public.layouts.app')
@section('title', 'Join via ' . ($admin->brand_name ?: $admin->name) . ' — LuckyPlay')

@section('content')
<div class="max-w-3xl mx-auto px-4 sm:px-6 py-10 sm:py-14 space-y-6">
    <div class="lp-royal-hero relative overflow-hidden rounded-3xl p-6 sm:p-10 text-white border border-[#D4AF37]/50 shadow-2xl text-center">
        <div class="pointer-events-none absolute -top-24 -right-24 w-72 h-72 rounded-full bg-[radial-gradient(circle,rgba(244,215,123,0.28)_0%,rgba(212,175,55,0)_70%)]"></div>

        <div class="relative flex flex-col items-center space-y-4">
            <img src="{{ asset('images/luckyplay_logo.png') }}" alt="LuckyPlay" width="96" height="96"
                 class="w-24 h-24 rounded-full border-4 border-[#F4D77B] shadow-xl object-cover bg-[#5C0009]">

            <span class="px-3.5 py-1 rounded-full bg-black/30 border border-[#F4D77B]/55 text-[#F4D77B] text-xs font-extrabold uppercase tracking-wider">
                {{ ($referralType ?? 'admin') === 'player' ? 'Friend & Player Invitation' : 'Official Admin Invitation' }}
            </span>

            <h1 class="text-3xl sm:text-4xl font-extrabold tracking-tight">
                Play Under <span class="text-[#F4D77B]">{{ $displayName ?? ($admin->brand_name ?: $admin->name) }}</span>
            </h1>

            <p class="text-sm sm:text-base text-white/90 max-w-xl leading-relaxed">
                Download the LuckyPlay Android App or register directly on the web with invite code
                <strong id="referral-code-display" class="text-[#F4D77B] tracking-widest">{{ $referralCode }}</strong>
                and receive <strong class="text-[#F4D77B]">+100 Welcome Coins</strong> to start playing!
            </p>

            <div class="flex flex-wrap items-center justify-center gap-3 pt-2 w-full sm:w-auto">
                <a href="{{ route('download.app', ['ref' => $referralCode]) }}"
                   onclick="copyReferralForApp('{{ $referralCode }}')"
                   class="lp-royal-play-btn px-6 py-3 text-sm sm:text-base">
                    <svg class="w-5 h-5 text-[#720000]" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5m0 0l5-5m-5 5V3"/>
                    </svg>
                    <span>Download Android App (APK)</span>
                </a>

                <a href="{{ route('register', ['ref' => $referralCode]) }}"
                   class="lp-btn-royal-outline px-6 py-3 text-sm sm:text-base">
                    Register &amp; Play on Web
                </a>
            </div>

            <div class="pt-3 flex items-center gap-2 text-xs text-white/80">
                <span>Referral Code:</span>
                <button type="button" onclick="copyReferralForApp('{{ $referralCode }}')"
                        class="px-3 py-1 rounded-lg bg-black/35 border border-[#F4D77B]/50 font-mono font-bold text-[#F4D77B] hover:bg-black/50 transition">
                    {{ $referralCode }} (Tap to Copy)
                </button>
            </div>
            <p id="copy-toast" class="hidden text-xs font-bold text-[#F4D77B]">Referral code copied for easy paste in the Android App!</p>
        </div>
    </div>

    <div class="lp-royal-card p-6 grid grid-cols-1 sm:grid-cols-3 gap-4 text-center text-sm">
        <div class="p-3 lp-royal-surface-inset">
            <div class="font-extrabold text-[#8B0000]">1. Download APK</div>
            <p class="text-xs text-[#77717A] mt-1">Install LuckyPlay on your Android phone with automatic referral attribution.</p>
        </div>
        <div class="p-3 lp-royal-surface-inset">
            <div class="font-extrabold text-[#8B0000]">2. Mobile or Email Sign-Up</div>
            <p class="text-xs text-[#77717A] mt-1">Register using your Mobile Number + PIN or Email OTP under {{ $referralCode }}.</p>
        </div>
        <div class="p-3 lp-royal-surface-inset">
            <div class="font-extrabold text-[#8B0000]">3. Play Under Your Admin</div>
            <p class="text-xs text-[#77717A] mt-1">Your Admin manages coin allocation and enabled 60-second arenas.</p>
        </div>
    </div>
</div>

<script>
function copyReferralForApp(code) {
    try {
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText('LP_REF:' + code).catch(() => {});
        }
        const toast = document.getElementById('copy-toast');
        if (toast) toast.classList.remove('hidden');
    } catch {}
}
</script>
@endsection
