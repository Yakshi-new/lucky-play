@extends('public.layouts.app')
@section('title', 'About Us — LuckyPlay')

@section('content')
<div class="max-w-4xl mx-auto px-4 sm:px-6 py-14 space-y-6">
    <h1 class="text-3xl font-extrabold text-white">About LuckyPlay</h1>
    <p class="text-slate-300 leading-relaxed">
        LuckyPlay is a pure entertainment virtual coin gaming platform built for fast, fair, 60-second casual prediction games across Android and Web.
    </p>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        <div class="bg-slate-900 border border-slate-800 rounded-2xl p-5">
            <h2 class="font-bold text-amber-400 mb-2">100% Free-to-Play</h2>
            <p class="text-sm text-slate-400">Lucky Coins are strictly virtual entertainment points. There are no real-money deposits, cash withdrawals, or redeemable prizes.</p>
        </div>
        <div class="bg-slate-900 border border-slate-800 rounded-2xl p-5">
            <h2 class="font-bold text-emerald-400 mb-2">Server-Authoritative Fairness</h2>
            <p class="text-sm text-slate-400">Every 60-second round is synchronized by the server and resolved using cryptographically secure server randomness (CSPRNG). All players receive the exact same official result.</p>
        </div>
    </div>
</div>
@endsection
