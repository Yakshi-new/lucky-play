@extends('public.layouts.app')
@section('title', 'FAQs — LuckyPlay')

@section('content')
<div class="max-w-4xl mx-auto px-4 sm:px-6 py-14">
    <h1 class="text-3xl font-extrabold text-white mb-6">Frequently Asked Questions</h1>
    <div class="space-y-4">
        @foreach ([
            ['Does LuckyPlay involve real money?', 'No. LuckyPlay is strictly a free-to-play virtual coin entertainment platform. Lucky Coins cannot be deposited, withdrawn, transferred, or redeemed for cash.'],
            ['How do I get started?', 'Open the Android app or click Start Playing Free on our website. A guest account with 500 free Lucky Coins is created automatically.'],
            ['What happens when I verify my email?', 'Your guest coin balance and full game history are preserved, and you receive a one-time +2,000 Lucky Coins verification bonus.'],
            ['Are game results fair?', 'Yes. Every 60-second round locks on the server and generates a single official result via server-side CSPRNG so every player receives the exact same outcome.'],
        ] as [$q, $a])
            <div class="bg-slate-900 border border-slate-800 rounded-2xl p-5">
                <h2 class="font-bold text-white mb-1">{{ $q }}</h2>
                <p class="text-sm text-slate-400">{{ $a }}</p>
            </div>
        @endforeach
    </div>
</div>
@endsection
