@extends('public.layouts.app')
@section('title', 'Profile — LuckyPlay')

@section('content')
<div class="max-w-2xl mx-auto px-4 sm:px-6 py-10 space-y-6">
    <div class="lp-card-elevated p-6 space-y-5">
        <div class="flex items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-extrabold text-lucky-text">{{ $user->profile?->full_name ?? $user->name }}</h1>
                <p class="text-xs text-lucky-muted mt-1">{{ $user->email ?? 'Guest Account' }} • {{ ucfirst($user->account_type) }}</p>
            </div>
            <div class="text-right">
                <div class="text-xs text-lucky-muted">Lucky Coins</div>
                <div class="text-2xl font-extrabold text-gold-400">{{ number_format($user->wallet?->balance ?? 0) }}</div>
            </div>
        </div>

        @if ($user->isGuest())
            <div class="p-4 rounded-xl bg-gold-500/10 border border-gold-500/35 flex flex-wrap items-center justify-between gap-3">
                <div class="text-sm text-gold-400 font-medium">Verify your email to protect your balance and earn +2,000 Lucky Coins!</div>
                <a href="{{ route('register') }}" class="lp-btn-gold px-4 py-2 text-xs">Verify Now</a>
            </div>
        @endif

        <form method="POST" action="{{ route('play.profile.update') }}" class="space-y-3 text-sm pt-2">
            @csrf
            @method('PUT')
            <div>
                <label class="block text-lucky-secondary font-medium mb-1">Full Name</label>
                <input type="text" name="full_name" value="{{ old('full_name', $user->profile?->full_name ?? $user->name) }}" required class="lp-input">
            </div>
            <button class="lp-btn-emerald px-5 py-2.5 text-sm">Update Profile</button>
        </form>

        <form method="POST" action="{{ route('logout') }}" class="pt-4 border-t border-obsidian-border">
            @csrf
            <button class="text-sm font-semibold text-lucky-red hover:underline">Sign Out</button>
        </form>
    </div>
</div>
@endsection
