@extends('public.layouts.app')
@section('title', 'About Us — LuckyPlay')

@section('content')
<div class="max-w-4xl mx-auto px-4 sm:px-6 py-10 sm:py-14 space-y-6">
    <div class="lp-royal-hero rounded-3xl p-6 sm:p-8 text-white border border-[#D4AF37]/40">
        <span class="text-xs font-bold uppercase tracking-wider text-[#F4D77B]">Our Mission</span>
        <h1 class="mt-1 text-3xl font-extrabold">About LuckyPlay</h1>
        <p class="mt-2 text-white/90 leading-relaxed">
            LuckyPlay is a pure entertainment virtual coin gaming platform built for fast, fair, 60-second casual prediction games across Android and Web.
        </p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        <div class="lp-royal-card p-6">
            <h2 class="font-bold text-[#8B0000] text-lg mb-2">100% Free-to-Play</h2>
            <p class="text-sm text-[#77717A] leading-relaxed">Lucky Coins are strictly virtual entertainment points. There are no real-money deposits, cash withdrawals, or redeemable prizes.</p>
        </div>
        <div class="lp-royal-card p-6">
            <h2 class="font-bold text-[#168B48] text-lg mb-2">Server-Authoritative Fairness</h2>
            <p class="text-sm text-[#77717A] leading-relaxed">Every 60-second round is synchronized by the server and resolved using cryptographically secure server randomness (CSPRNG). All players receive the exact same official result.</p>
        </div>
    </div>
</div>
@endsection
