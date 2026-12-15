@extends('public.layouts.app')
@section('title', 'How To Play — LuckyPlay')

@section('content')
<div class="max-w-4xl mx-auto px-4 sm:px-6 py-14">
    <h1 class="text-3xl font-extrabold text-white mb-6">How To Play LuckyPlay</h1>
    <div class="space-y-4">
        @foreach ([
            ['1. Start Instantly with 500 Guest Coins', 'Launch the Android app or click Play Free on the website to receive 500 free Lucky Coins immediately without registration.'],
            ['2. Choose Any Live 60-Second Game', 'Pick Color Prediction (Red/Green/Violet), Lion vs Elephant, Lucky Wheel, or Lucky Number (0–9).'],
            ['3. Submit Before Round Lock', 'Each round stays open for 60 seconds synced with server UTC time. Once locked, the official result is generated via CSPRNG and rewards are credited atomically.'],
            ['4. Verify Email for +2,000 Bonus Coins', 'Verify your email with a 6-digit OTP anytime (or when your guest coins run low) to keep all your coins and history plus claim 2,000 bonus coins!'],
        ] as [$title, $desc])
            <div class="bg-slate-900 border border-slate-800 rounded-2xl p-5">
                <h2 class="font-bold text-amber-400 mb-1">{{ $title }}</h2>
                <p class="text-sm text-slate-300">{{ $desc }}</p>
            </div>
        @endforeach
    </div>
</div>
@endsection
