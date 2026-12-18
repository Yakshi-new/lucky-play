@extends('public.layouts.app')
@section('title', 'How To Play — LuckyPlay')

@section('content')
<div class="max-w-4xl mx-auto px-4 sm:px-6 py-10 sm:py-14 space-y-6">
    <div>
        <span class="text-xs font-bold uppercase tracking-wider text-[#C8102E]">Quick Guide</span>
        <h1 class="mt-1 text-3xl font-extrabold text-[#191316]">How To Play LuckyPlay</h1>
    </div>
    <div class="space-y-4">
        @foreach ([
            ['1. Start Instantly as Guest', 'Launch the Android app or click Start Playing on the website to jump right into a live player session without complex onboarding.'],
            ['2. Choose Any Live 60-Second Game', 'Pick Color Prediction (Red/Green/Violet), Lion vs Elephant, Lucky Wheel, or Lucky Number (0–9) — each featuring live synchronized 60-second rounds.'],
            ['3. Submit Before Round Lock', 'Each round stays open for 60 seconds synced with server UTC time. Once locked, the official result is generated via CSPRNG and rewards are credited atomically.'],
            ['4. Track Wallet & History', 'View every settled prediction, round outcome, and coin ledger update live from your Player Dashboard and History pages.'],
        ] as [$title, $desc])
            <div class="lp-royal-card p-5 sm:p-6">
                <h2 class="font-bold text-[#8B0000] mb-1.5">{{ $title }}</h2>
                <p class="text-sm text-[#77717A] leading-relaxed">{{ $desc }}</p>
            </div>
        @endforeach
    </div>
</div>
@endsection
