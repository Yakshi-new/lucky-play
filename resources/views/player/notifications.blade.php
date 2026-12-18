@extends('public.layouts.app')
@section('title', 'Notifications — LuckyPlay')

@section('content')
<div class="max-w-3xl mx-auto px-4 sm:px-6 py-10">
    <h1 class="text-2xl font-extrabold text-[#191316] mb-6">Notifications</h1>
    <div class="space-y-3">
        @forelse ($notifications as $n)
            <div class="lp-royal-card p-5">
                <div class="flex items-center justify-between mb-1">
                    <span class="font-bold text-[#191316]">{{ $n->title }}</span>
                    <span class="text-xs text-[#77717A]">{{ $n->created_at?->setTimezone('Asia/Kolkata')->format('d M Y, h:i A') }} IST</span>
                </div>
                <p class="text-sm text-[#77717A]">{{ $n->message }}</p>
            </div>
        @empty
            <div class="lp-royal-card p-6 text-center text-[#77717A]">No notifications yet.</div>
        @endforelse
    </div>
    <div class="mt-4">{{ $notifications->links() }}</div>
</div>
@endsection
