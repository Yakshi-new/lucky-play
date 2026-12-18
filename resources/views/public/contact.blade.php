@extends('public.layouts.app')
@section('title', 'Contact Us — LuckyPlay')

@section('content')
<div class="max-w-xl mx-auto px-4 sm:px-6 py-10 sm:py-14">
    <div class="mb-6">
        <span class="text-xs font-bold uppercase tracking-wider text-[#C8102E]">Support</span>
        <h1 class="mt-1 text-3xl font-extrabold text-[#191316]">Contact LuckyPlay</h1>
        <p class="text-sm text-[#77717A] mt-1">Questions or feedback? Send a message to our support team.</p>
    </div>
    <form method="POST" action="{{ route('contact.submit') }}" class="lp-royal-card p-6 sm:p-7 space-y-4 text-sm">
        @csrf
        <div>
            <label class="block text-[#191316] font-semibold mb-1.5">Full Name</label>
            <input type="text" name="name" required class="lp-royal-input">
        </div>
        <div>
            <label class="block text-[#191316] font-semibold mb-1.5">Email Address</label>
            <input type="email" name="email" required class="lp-royal-input">
        </div>
        <div>
            <label class="block text-[#191316] font-semibold mb-1.5">Message</label>
            <textarea name="message" rows="4" required class="lp-royal-input"></textarea>
        </div>
        <button class="w-full py-3 lp-btn-royal-red text-sm">Send Message</button>
    </form>
</div>
@endsection
