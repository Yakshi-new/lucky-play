@extends('public.layouts.app')
@section('title', 'FAQs — LuckyPlay')

@section('content')
<div class="max-w-4xl mx-auto px-4 sm:px-6 py-10 sm:py-14 space-y-6">
    <div>
        <span class="text-xs font-bold uppercase tracking-wider text-[#C8102E]">Help Center</span>
        <h1 class="mt-1 text-3xl font-extrabold text-[#191316]">Frequently Asked Questions</h1>
    </div>
    <div class="space-y-4">
        @foreach ([
            ['Does LuckyPlay involve real money?', 'No. LuckyPlay is strictly a free-to-play virtual coin entertainment platform. Lucky Coins cannot be deposited, withdrawn, transferred, or redeemed for cash.'],
            ['How do I get started?', 'Open the Android app or click Start Playing on our website to jump straight into a Guest session.'],
            ['How does my wallet work?', 'Your Lucky Coins balance, daily check-ins, and full prediction history are tracked in real time in your player wallet.'],
            ['Are game results fair?', 'Yes. Every 60-second round locks on the server and generates a single official result via server-side CSPRNG so every player receives the exact same outcome.'],
        ] as [$q, $a])
            <div class="lp-royal-card p-5 sm:p-6">
                <h2 class="font-bold text-[#8B0000] mb-1.5">{{ $q }}</h2>
                <p class="text-sm text-[#77717A] leading-relaxed">{{ $a }}</p>
            </div>
        @endforeach
    </div>
</div>
@endsection
