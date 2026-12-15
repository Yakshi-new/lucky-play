@extends('public.layouts.app')
@section('title', 'Login — LuckyPlay')

@section('content')
<div class="max-w-md mx-auto px-4 py-14">
    <div class="lp-card-elevated p-7 space-y-6">
        <div>
            <h1 class="text-2xl font-extrabold text-lucky-text">Sign In to LuckyPlay</h1>
            <p class="text-xs text-lucky-muted mt-1">Sign in with your verified email OTP or jump right in as a Guest.</p>
        </div>

        <form method="POST" action="{{ route('web.otp.send') }}" class="space-y-3 text-sm">
            @csrf
            <input type="hidden" name="purpose" value="login">
            <div>
                <label class="block text-lucky-secondary font-medium mb-1">Email Address</label>
                <input type="email" name="email" value="{{ old('email', session('otp_sent_email')) }}" required class="lp-input">
            </div>
            <button class="w-full py-2.5 lp-btn-ghost">Send 6-Digit Login OTP</button>
        </form>

        @if (session('otp_sent_email'))
            <form method="POST" action="{{ route('web.otp.verify') }}" class="space-y-3 text-sm pt-4 border-t border-obsidian-border">
                @csrf
                <input type="hidden" name="purpose" value="login">
                <input type="hidden" name="email" value="{{ session('otp_sent_email') }}">
                <div>
                    <label class="block text-lucky-secondary font-medium mb-1">Enter 6-Digit OTP</label>
                    <input type="text" name="otp" maxlength="6" required class="lp-input border-lucky-emerald tracking-widest text-center font-bold">
                </div>
                <button class="w-full py-2.5 lp-btn-emerald">Verify & Sign In</button>
            </form>
        @endif

        <div class="pt-4 border-t border-obsidian-border">
            <form method="POST" action="{{ route('web.guest') }}">
                @csrf
                <button class="w-full py-2.5 lp-btn-gold text-sm">
                    Continue as Guest (500 Free Coins)
                </button>
            </form>
        </div>
    </div>
</div>
@endsection
