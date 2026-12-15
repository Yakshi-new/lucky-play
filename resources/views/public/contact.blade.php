@extends('public.layouts.app')
@section('title', 'Contact Us — LuckyPlay')

@section('content')
<div class="max-w-xl mx-auto px-4 sm:px-6 py-14">
    <h1 class="text-3xl font-extrabold text-white mb-2">Contact LuckyPlay</h1>
    <p class="text-sm text-slate-400 mb-6">Questions or feedback? Send a message to our support team.</p>
    <form method="POST" action="{{ route('contact.submit') }}" class="bg-slate-900 border border-slate-800 rounded-2xl p-6 space-y-4 text-sm">
        @csrf
        <div>
            <label class="block text-slate-300 mb-1">Full Name</label>
            <input type="text" name="name" required class="w-full px-3 py-2.5 rounded-xl bg-slate-950 border border-slate-700 text-white">
        </div>
        <div>
            <label class="block text-slate-300 mb-1">Email Address</label>
            <input type="email" name="email" required class="w-full px-3 py-2.5 rounded-xl bg-slate-950 border border-slate-700 text-white">
        </div>
        <div>
            <label class="block text-slate-300 mb-1">Message</label>
            <textarea name="message" rows="4" required class="w-full px-3 py-2.5 rounded-xl bg-slate-950 border border-slate-700 text-white"></textarea>
        </div>
        <button class="w-full py-2.5 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-bold">Send Message</button>
    </form>
</div>
@endsection
