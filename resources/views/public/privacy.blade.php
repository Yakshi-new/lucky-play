@extends('public.layouts.app')
@section('title', 'Privacy Policy — LuckyPlay')

@section('content')
<div class="max-w-4xl mx-auto px-4 sm:px-6 py-10 sm:py-14">
    <div class="lp-royal-card p-6 sm:p-8 space-y-4 text-sm text-[#77717A] leading-relaxed">
        <span class="text-xs font-bold uppercase tracking-wider text-[#C8102E]">Legal</span>
        <h1 class="text-3xl font-extrabold text-[#191316]">Privacy Policy</h1>
        <p>LuckyPlay respects your privacy. Guest sessions use a hashed device identifier to preserve your virtual Lucky Coins without collecting personal details.</p>
        <p>When you voluntarily verify an email address via 6-digit Email OTP, we store your full name and email solely for account identification, security, and transactional verification emails.</p>
        <p>OTP codes are stored only as cryptographic hashes and expire automatically after 5 minutes. We never sell personal information or collect real-money payment data.</p>
    </div>
</div>
@endsection
