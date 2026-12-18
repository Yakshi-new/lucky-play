@extends('public.layouts.app')
@section('title', 'Register Account — LuckyPlay')

@section('content')
@php
    $activeTab = session('otp_sent_email') ? 'email' : old('auth_tab', 'phone');
    $prefillRef = old('referral_code', ($referralCode ?? '') !== '' ? $referralCode : ($referralAdmin?->referral_code ?? ''));
@endphp
<div class="max-w-md mx-auto px-4 py-10 sm:py-14">
    <div class="lp-royal-card p-6 sm:p-8 space-y-5">
        <div class="flex items-center gap-3">
            <img src="{{ asset('images/luckyplay_logo.png') }}" alt="LuckyPlay" width="48" height="48" class="w-12 h-12 rounded-2xl border border-[#D4AF37]/70 object-cover shadow-sm">
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-[#C8102E]">
                    @if (($joinBonusCoins ?? 100) > 0)
                        +{{ number_format($joinBonusCoins ?? 100) }} Join Bonus Coins
                    @else
                        Admin-Referred Registration
                    @endif
                </span>
                <h1 class="text-2xl font-extrabold text-[#191316]">Create Player Account</h1>
            </div>
        </div>

        @if (! empty($referralAdmin))
            <div class="p-3 rounded-xl bg-[#FFF9EB] border border-[#D4AF37]/60 text-xs text-[#8B0000] font-semibold">
                @if (! empty($isHouseFallback))
                    Joining Official House Club: <strong>{{ $referralAdmin->brand_name ?: $referralAdmin->name }}</strong> ({{ $referralAdmin->referral_code }}) — or enter a Partner / Friend code below.
                @else
                    Invited under: <strong>{{ $referralAdmin->brand_name ?: $referralAdmin->name }}</strong> ({{ $prefillRef }})
                @endif
            </div>
        @endif

        <!-- Dual Registration Tabs -->
        <div class="grid grid-cols-2 gap-2 p-1 rounded-xl bg-[#F7F4EF] border border-[#F0D9D5]">
            <button type="button" id="reg-tab-btn-phone" onclick="switchRegTab('phone')"
                class="py-2 rounded-lg text-xs sm:text-sm font-extrabold transition {{ $activeTab === 'phone' ? 'bg-[#8B0000] text-[#F4D77B] shadow' : 'text-[#191316]' }}">
                Mobile Number
            </button>
            <button type="button" id="reg-tab-btn-email" onclick="switchRegTab('email')"
                class="py-2 rounded-lg text-xs sm:text-sm font-extrabold transition {{ $activeTab === 'email' ? 'bg-[#8B0000] text-[#F4D77B] shadow' : 'text-[#191316]' }}">
                Email OTP
            </button>
        </div>

        <!-- Mobile Number Registration -->
        <div id="reg-panel-phone" class="{{ $activeTab === 'phone' ? '' : 'hidden' }} space-y-4">
            <form method="POST" action="{{ route('web.phone.register') }}" class="space-y-3 text-sm">
                @csrf
                <input type="hidden" name="auth_tab" value="phone">
                <div>
                    <label class="block text-[#191316] font-semibold mb-1">Referral / Club Code <span class="text-xs font-normal text-[#77717A]">(Optional for House Club)</span></label>
                    <input type="text" name="referral_code" value="{{ $prefillRef }}" placeholder="e.g. LPCLUB01 or Friend's PLY code" class="lp-royal-input uppercase font-mono font-bold">
                </div>
                <div>
                    <label class="block text-[#191316] font-semibold mb-1">Full Name <span class="text-[#C8102E]">*</span></label>
                    <input type="text" name="full_name" value="{{ old('full_name') }}" required placeholder="Your full name" class="lp-royal-input">
                </div>
                <div>
                    <label class="block text-[#191316] font-semibold mb-1">Mobile Number <span class="text-[#C8102E]">*</span></label>
                    <input type="tel" name="phone" value="{{ old('phone') }}" required placeholder="10-digit mobile number" class="lp-royal-input">
                </div>
                <div>
                    <label class="block text-[#191316] font-semibold mb-1">Create PIN / Password <span class="text-[#C8102E]">*</span></label>
                    <input type="password" name="pin" minlength="4" required placeholder="4 to 32 characters (remember for login)" class="lp-royal-input">
                </div>
                <div>
                    <label class="block text-[#191316] font-semibold mb-1">Recovery Email (Optional)</label>
                    <input type="email" name="email" value="{{ old('email') }}" placeholder="Optional email" class="lp-royal-input">
                </div>
                <button class="w-full py-2.5 lp-btn-royal-gold text-sm font-bold">Register with Mobile</button>
            </form>
        </div>

        <!-- Email OTP Registration -->
        <div id="reg-panel-email" class="{{ $activeTab === 'email' ? '' : 'hidden' }} space-y-4">
            <form method="POST" action="{{ route('web.otp.send') }}" class="space-y-3 text-sm">
                @csrf
                <input type="hidden" name="auth_tab" value="email">
                <input type="hidden" name="purpose" value="register_verify">
                <div>
                    <label class="block text-[#191316] font-semibold mb-1">Referral / Club Code <span class="text-xs font-normal text-[#77717A]">(Optional for House Club)</span></label>
                    <input type="text" name="referral_code" value="{{ $prefillRef }}" placeholder="e.g. LPCLUB01 or Friend's PLY code" class="lp-royal-input uppercase font-mono font-bold">
                </div>
                <div>
                    <label class="block text-[#191316] font-semibold mb-1">Full Name <span class="text-[#C8102E]">*</span></label>
                    <input type="text" name="full_name" value="{{ old('full_name') }}" required class="lp-royal-input">
                </div>
                <div>
                    <label class="block text-[#191316] font-semibold mb-1">Email Address <span class="text-[#C8102E]">*</span></label>
                    <input type="email" name="email" value="{{ old('email', session('otp_sent_email')) }}" required class="lp-royal-input">
                </div>
                <button class="w-full py-2.5 lp-btn-royal-gold text-sm font-bold">Send 6-Digit Email Code</button>
            </form>

            @if (session('otp_sent_email'))
                <form method="POST" action="{{ route('web.otp.verify') }}" class="space-y-3 text-sm pt-4 border-t border-[#F0D9D5]">
                    @csrf
                    <input type="hidden" name="auth_tab" value="email">
                    <input type="hidden" name="purpose" value="register_verify">
                    <input type="hidden" name="referral_code" value="{{ $prefillRef }}">
                    <input type="hidden" name="email" value="{{ session('otp_sent_email') }}">
                    <div>
                        <label class="block text-[#191316] font-semibold mb-1">6-Digit Code for {{ session('otp_sent_email') }}</label>
                        <input type="text" name="otp" maxlength="6" required class="lp-royal-input border-[#168B48] text-center text-lg tracking-widest font-bold">
                    </div>
                    <button class="w-full py-2.5 min-h-[44px] rounded-xl bg-[#168B48] hover:bg-[#13753C] text-white font-bold text-sm transition">Confirm &amp; Register</button>
                </form>
            @endif
        </div>

        <div class="pt-4 border-t border-[#F0D9D5] text-center text-xs text-[#77717A]">
            Already registered?
            <a href="{{ route('login', $prefillRef ? ['ref' => $prefillRef] : []) }}" class="font-bold text-[#8B0000] hover:underline">Sign In Here</a>
        </div>
    </div>
</div>

<script>
function switchRegTab(tab) {
    const isPhone = tab === 'phone';
    document.getElementById('reg-panel-phone').classList.toggle('hidden', !isPhone);
    document.getElementById('reg-panel-email').classList.toggle('hidden', isPhone);
    const pBtn = document.getElementById('reg-tab-btn-phone');
    const eBtn = document.getElementById('reg-tab-btn-email');
    pBtn.className = 'py-2 rounded-lg text-xs sm:text-sm font-extrabold transition ' + (isPhone ? 'bg-[#8B0000] text-[#F4D77B] shadow' : 'text-[#191316]');
    eBtn.className = 'py-2 rounded-lg text-xs sm:text-sm font-extrabold transition ' + (!isPhone ? 'bg-[#8B0000] text-[#F4D77B] shadow' : 'text-[#191316]');
}
</script>
@endsection
