@extends('public.layouts.app')
@section('title', 'Notifications — LuckyPlay')

@section('content')
<div class="max-w-3xl mx-auto px-4 sm:px-6 py-10">
    <h1 class="text-2xl font-extrabold text-lucky-text mb-6">Notifications</h1>
    <div class="space-y-3">
        @forelse ($notifications as $n)
            <div class="lp-card p-4">
                <div class="flex items-center justify-between mb-1">
                    <span class="font-bold text-lucky-text">{{ $n->title }}</span>
                    <span class="text-xs text-lucky-muted">{{ $n->created_at?->setTimezone('Asia/Kolkata')->format('d M Y, h:i A') }}</span>
                </div>
                <p class="text-sm text-lucky-secondary">{{ $n->message }}</p>
            </div>
        @empty
            <div class="lp-card p-6 text-center text-lucky-muted">No notifications yet.</div>
        @endforelse
    </div>
    <div class="mt-4">{{ $notifications->links() }}</div>
</div>
@endsection
