@extends('admin.layouts.app')
@section('title', 'Reports')

@section('content')
<h1 class="text-2xl font-bold text-white mb-6">Analytics & Coin Distribution Reports</h1>

<div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-8">
    <div class="bg-slate-900 border border-slate-800 rounded-2xl p-5">
        <div class="text-xs text-slate-400 uppercase">Current Guests</div>
        <div class="text-2xl font-bold text-white mt-1">{{ number_format($totalGuests) }}</div>
    </div>
    <div class="bg-slate-900 border border-slate-800 rounded-2xl p-5">
        <div class="text-xs text-slate-400 uppercase">Converted Guests</div>
        <div class="text-2xl font-bold text-emerald-400 mt-1">{{ number_format($convertedGuests) }}</div>
    </div>
    <div class="bg-slate-900 border border-slate-800 rounded-2xl p-5">
        <div class="text-xs text-slate-400 uppercase">Registered Players</div>
        <div class="text-2xl font-bold text-amber-400 mt-1">{{ number_format($totalRegistered) }}</div>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
    <div class="bg-slate-900 border border-slate-800 rounded-2xl p-5">
        <h2 class="font-semibold text-white mb-3">Game-Wise Participation</h2>
        <div class="space-y-2 text-sm">
            @foreach ($gameParticipation as $row)
                <div class="p-3 rounded-xl bg-slate-950 border border-slate-800 flex justify-between">
                    <span class="font-medium text-white">{{ $row->name }}</span>
                    <span class="text-slate-300">{{ number_format($row->predictions_count) }} entries • {{ number_format($row->coins_staked) }} staked • {{ number_format($row->coins_rewarded) }} rewarded</span>
                </div>
            @endforeach
        </div>
    </div>

    <div class="bg-slate-900 border border-slate-800 rounded-2xl p-5">
        <h2 class="font-semibold text-white mb-3">Coin Ledger Breakdown</h2>
        <div class="space-y-2 text-sm">
            @foreach ($coinBreakdown as $row)
                <div class="p-3 rounded-xl bg-slate-950 border border-slate-800 flex justify-between">
                    <span class="font-medium text-white">{{ $row->type }}</span>
                    <span class="text-slate-300">{{ number_format($row->tx_count) }} tx • Net {{ number_format($row->net_coins) }}</span>
                </div>
            @endforeach
        </div>
    </div>
</div>

<div class="bg-slate-900 border border-slate-800 rounded-2xl p-5">
    <h2 class="font-semibold text-white mb-3">Daily Registrations (Last 14 Days)</h2>
    <div class="grid grid-cols-2 sm:grid-cols-4 md:grid-cols-7 gap-2 text-xs">
        @forelse ($dailyRegistrations as $d)
            <div class="p-3 rounded-xl bg-slate-950 border border-slate-800 text-center">
                <div class="text-slate-400">{{ $d->day }}</div>
                <div class="text-lg font-bold text-amber-400">{{ $d->total }}</div>
            </div>
        @empty
            <p class="text-slate-400 col-span-full">No registrations recorded in the last 14 days.</p>
        @endforelse
    </div>
</div>
@endsection
