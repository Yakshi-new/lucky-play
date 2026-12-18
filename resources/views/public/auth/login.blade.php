@extends('public.layouts.app')
@section('title', 'Sign In — LuckyPlay')

@section('content')
@php
    $activeTab = session('otp_sent_email') ? 'email' : old('auth_tab', 'phone');
@endphp
<div class="max-w-md mx-auto px-4 py-10 sm:py-14">
    <div class="lp-royal-card p-6 sm:p-8 space-y-5">
        <div class="flex items-center gap-3">
            <img src="{{ asset('images/luckyplay_logo.png') }}" alt="LuckyPlay" width="48" height="48" class="w-12 h-12 rounded-2xl border border-[#D4AF37]/70 object-cover shadow-sm">
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-[#C8102E]">Player Sign In</span>
                <h1 class="text-2xl font-extrabold text-[#191316]">Sign In to LuckyPlay</h1>
            </div>
        </div>

        <!-- Dual Auth Selector Tabs -->
        <div class="grid grid-cols-2 gap-2 p-1 rounded-xl bg-[#F7F4EF] border border-[#F0D9D5]">
            <button type="button" id="tab-btn-phone" onclick="switchAuthTab('phone')"
                class="py-2 rounded-lg text-xs sm:text-sm font-extrabold transition {{ $activeTab === 'phone' ? 'bg-[#8B0000] text-[#F4D77B] shadow' : 'text-[#191316]' }}">
                Mobile Number
            </button>
            <button type="button" id="tab-btn-email" onclick="switchAuthTab('email')"
                class="py-2 rounded-lg text-xs sm:text-sm font-extrabold transition {{ $activeTab === 'email' ? 'bg-[#8B0000] text-[#F4D77B] shadow' : 'text-[#191316]' }}">
                Email OTP
            </button>
        </div>

        <!-- Mobile Number + PIN Login -->
        <div id="panel-phone" class="{{ $activeTab === 'phone' ? '' : 'hidden' }} space-y-4">
            <form method="POST" action="{{ route('web.phone.login') }}" class="space-y-3 text-sm">
                @csrf
                <input type="hidden" name="auth_tab" value="phone">
                <div>
                    <label class="block text-[#191316] font-semibold mb-1.5">Mobile Number</label>
                    <input type="tel" name="phone" value="{{ old('phone') }}" placeholder="e.g. 9876543210 or +91..." required class="lp-royal-input">
                </div>
                <div>
                    <label class="block text-[#191316] font-semibold mb-1.5">PIN / Password</label>
                    <input type="password" name="pin" minlength="4" required placeholder="Enter your PIN or password" class="lp-royal-input">
                </div>
                <button class="w-full py-2.5 lp-btn-royal-red text-sm font-bold">Sign In with Mobile</button>
            </form>
            <p class="text-[11px] text-[#77717A] leading-relaxed">
                Forgot your mobile PIN? Contact your assigned Partner Admin to reset it instantly.
            </p>
        </div>

        <!-- Email OTP Login -->
        <div id="panel-email" class="{{ $activeTab === 'email' ? '' : 'hidden' }} space-y-4">
            <form method="POST" action="{{ route('web.otp.send') }}" class="space-y-3 text-sm">
                @csrf
                <input type="hidden" name="auth_tab" value="email">
                <input type="hidden" name="purpose" value="login">
                <div>
                    <label class="block text-[#191316] font-semibold mb-1.5">Email Address</label>
                    <input type="email" name="email" value="{{ old('email', session('otp_sent_email')) }}" required placeholder="you@example.com" class="lp-royal-input">
                </div>
                <button class="w-full py-2.5 lp-btn-royal-red text-sm font-bold">Send 6-Digit Email OTP</button>
            </form>

            @if (session('otp_sent_email'))
                <form method="POST" action="{{ route('web.otp.verify') }}" class="space-y-3 text-sm pt-4 border-t border-[#F0D9D5]">
                    @csrf
                    <input type="hidden" name="auth_tab" value="email">
                    <input type="hidden" name="purpose" value="login">
                    <input type="hidden" name="email" value="{{ session('otp_sent_email') }}">
                    <div>
                        <label class="block text-[#191316] font-semibold mb-1.5">Enter 6-Digit OTP</label>
                        <input type="text" name="otp" maxlength="6" required class="lp-royal-input border-[#168B48] tracking-widest text-center font-bold text-lg">
                    </div>
                    <button class="w-full py-2.5 min-h-[44px] rounded-xl bg-[#168B48] hover:bg-[#13753C] text-white font-bold transition">Verify &amp; Sign In</button>
                </form>
            @endif
        </div>

        <div class="pt-4 border-t border-[#F0D9D5] text-center text-xs text-[#77717A]">
            New player with an Admin referral code?
            <a href="{{ route('register', $referralCode ? ['ref' => $referralCode] : []) }}" class="font-bold text-[#8B0000] hover:underline">Register Account</a>
        </div>
    </div>
</div>

<script>
function switchAuthTab(tab) {
    const isPhone = tab === 'phone';
    document.getElementById('panel-phone').classList.toggle('hidden', !isPhone);
    document.getElementById('panel-email').classList.toggle('hidden', isPhone);
    const pBtn = document.getElementById('tab-btn-phone');
    const eBtn = document.getElementById('tab-btn-email');
    pBtn.className = 'py-2 rounded-lg text-xs sm:text-sm font-extrabold transition ' + (isPhone ? 'bg-[#8B0000] text-[#F4D77B] shadow' : 'text-[#191316]');
    eBtn.className = 'py-2 rounded-lg text-xs sm:text-sm font-extrabold transition ' + (!isPhone ? 'bg-[#8B0000] text-[#F4D77B] shadow' : 'text-[#191316]');
}
</script>
@endsection
