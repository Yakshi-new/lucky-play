@extends('public.layouts.app')
@section('title', 'Email Registration (+2,000 Bonus Coins) — LuckyPlay')

@section('content')
<div class="max-w-md mx-auto px-4 py-14">
    <div class="lp-card-elevated p-7 space-y-6">
        <div>
            <span class="inline-block px-2.5 py-0.5 rounded-full bg-lucky-emerald/15 border border-lucky-green/35 text-lucky-green text-xs font-semibold mb-2">+2,000 Lucky Coins Bonus</span>
            <h1 class="text-2xl font-extrabold text-lucky-text">Verify Your Email</h1>
            <p class="text-xs text-lucky-muted mt-1">
                @auth('web')
                    Upgrade your guest account while preserving your current balance and full game history!
                @else
                    Verify with a 6-digit Email OTP to receive 2,000 free Lucky Coins.
                @endauth
            </p>
        </div>

        <form method="POST" action="{{ route('web.otp.send') }}" class="space-y-3 text-sm">
            @csrf
            <input type="hidden" name="purpose" value="register_verify">
            <div>
                <label class="block text-lucky-secondary font-medium mb-1">Full Name</label>
                <input type="text" name="full_name" value="{{ old('full_name') }}" required class="lp-input">
            </div>
            <div>
                <label class="block text-lucky-secondary font-medium mb-1">Email Address</label>
                <input type="email" name="email" value="{{ old('email', session('otp_sent_email')) }}" required class="lp-input">
            </div>
            <button class="w-full py-2.5 lp-btn-gold text-sm">Send 6-Digit OTP</button>
        </form>

        @if (session('otp_sent_email'))
            <form method="POST" action="{{ route('web.otp.verify') }}" class="space-y-3 text-sm pt-4 border-t border-obsidian-border">
                @csrf
                <input type="hidden" name="purpose" value="register_verify">
                <input type="hidden" name="email" value="{{ session('otp_sent_email') }}">
                <div>
                    <label class="block text-lucky-secondary font-medium mb-1">6-Digit OTP for {{ session('otp_sent_email') }}</label>
                    <input type="text" name="otp" maxlength="6" required class="lp-input border-lucky-emerald text-center text-lg tracking-widest font-bold">
                </div>
                <button class="w-full py-2.5 lp-btn-emerald text-sm">Verify & Claim +2,000 Coins</button>
            </form>
        @endif
    </div>
</div>
@endsection
