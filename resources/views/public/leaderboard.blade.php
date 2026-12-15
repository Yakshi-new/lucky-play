@extends('public.layouts.app')
@section('title', 'Leaderboard — LuckyPlay')

@section('content')
<div class="max-w-5xl mx-auto px-4 sm:px-6 py-14">
    <h1 class="text-3xl font-extrabold text-lucky-text mb-2">Lucky Coins Leaderboard</h1>
    <p class="text-sm text-lucky-muted mb-6">Top virtual coin players across LuckyPlay.</p>
    <div class="lp-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-obsidian-900 text-lucky-muted uppercase text-xs">
                    <tr>
                        <th class="px-4 py-3">Rank</th>
                        <th class="px-4 py-3">Player</th>
                        <th class="px-4 py-3">Wins</th>
                        <th class="px-4 py-3 text-right">Lucky Coins</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-obsidian-border">
                    @forelse ($leaders as $idx => $wallet)
                        <tr class="hover:bg-obsidian-900/60 transition">
                            <td class="px-4 py-3 font-bold text-gold-400">#{{ $idx + 1 }}</td>
                            <td class="px-4 py-3 text-lucky-text font-medium">{{ $wallet->user?->profile?->full_name ?? $wallet->user?->name }}</td>
                            <td class="px-4 py-3 text-lucky-secondary">{{ $wallet->user?->profile?->total_wins ?? 0 }}</td>
                            <td class="px-4 py-3 text-right font-bold text-lucky-green">{{ number_format($wallet->balance) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-4 py-8 text-center text-lucky-muted">No players on the leaderboard yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
