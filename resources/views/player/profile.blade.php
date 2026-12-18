@extends('public.layouts.app')
@section('title', 'Profile — LuckyPlay')

@section('content')
<div class="max-w-2xl mx-auto px-4 sm:px-6 py-10 space-y-6">
    <div class="lp-royal-card p-6 sm:p-8 space-y-5">
        <div class="flex items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-extrabold text-[#191316]">{{ $user->profile?->full_name ?? $user->name }}</h1>
                <p class="text-xs text-[#77717A] mt-1">{{ $user->email ?? 'Guest Account' }} • {{ ucfirst($user->account_type) }}</p>
            </div>
            <div class="text-right">
                <div class="text-xs text-[#77717A]">Lucky Coins</div>
                <div class="text-2xl font-extrabold text-[#8B0000]">{{ number_format($user->wallet?->balance ?? 0) }}</div>
            </div>
        </div>

        <form method="POST" action="{{ route('play.profile.update') }}" class="space-y-3 text-sm pt-2">
            @csrf
            @method('PUT')
            <div>
                <label class="block text-[#191316] font-semibold mb-1.5">Full Name</label>
                <input type="text" name="full_name" value="{{ old('full_name', $user->profile?->full_name ?? $user->name) }}" required class="lp-royal-input">
            </div>
            <button class="lp-btn-royal-red px-5 py-2.5 text-sm">Update Profile</button>
        </form>

        <form method="POST" action="{{ route('logout') }}" class="pt-4 border-t border-[#F0D9D5]">
            @csrf
            <button class="text-sm font-semibold text-[#C8102E] hover:underline">Sign Out</button>
        </form>
    </div>
</div>
@endsection
