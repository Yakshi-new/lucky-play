@extends('public.layouts.app')
@section('title', 'Leaderboard — LuckyPlay')

@section('content')
<div class="max-w-5xl mx-auto px-4 sm:px-6 py-10 sm:py-14 space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <span class="text-xs font-bold uppercase tracking-wider text-[#C8102E]">Top Virtual Players</span>
            <h1 class="mt-1 text-3xl font-extrabold text-[#191316]">Lucky Coins Leaderboard</h1>
            <p class="text-sm text-[#77717A] mt-1">Top virtual coin players across LuckyPlay.</p>
        </div>
        <div class="w-full sm:w-64">
            <label for="leaderboard-search" class="sr-only">Filter players</label>
            <input type="search" id="leaderboard-search" placeholder="Search player..." class="lp-royal-input text-sm">
        </div>
    </div>

    <div class="lp-royal-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-[#F7F4EF] text-[#77717A] uppercase text-xs border-b border-[#F0D9D5]">
                    <tr>
                        <th class="px-5 py-3.5">Rank</th>
                        <th class="px-5 py-3.5">Player</th>
                        <th class="px-5 py-3.5">Wins</th>
                        <th class="px-5 py-3.5 text-right">Lucky Coins</th>
                    </tr>
                </thead>
                <tbody id="leaderboard-rows" class="divide-y divide-[#F0D9D5]">
                    @forelse ($leaders as $idx => $wallet)
                        <tr class="leaderboard-row hover:bg-[#F7F4EF]/70 transition" data-player-name="{{ strtolower($wallet->user?->profile?->full_name ?? $wallet->user?->name ?? '') }}">
                            <td class="px-5 py-3.5 font-extrabold text-[#8B0000]">#{{ $idx + 1 }}</td>
                            <td class="px-5 py-3.5 text-[#191316] font-semibold">{{ $wallet->user?->profile?->full_name ?? $wallet->user?->name }}</td>
                            <td class="px-5 py-3.5 text-[#77717A]">{{ $wallet->user?->profile?->total_wins ?? 0 }}</td>
                            <td class="px-5 py-3.5 text-right font-extrabold text-[#168B48]">{{ number_format($wallet->balance) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-5 py-8 text-center text-[#77717A]">No players on the leaderboard yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
<script>
(function () {
    const input = document.getElementById('leaderboard-search');
    if (!input) return;
    let timer = null;
    input.addEventListener('input', function () {
        window.clearTimeout(timer);
        timer = window.setTimeout(() => {
            const q = input.value.trim().toLowerCase();
            document.querySelectorAll('.leaderboard-row').forEach((row) => {
                const name = row.dataset.playerName || '';
                row.classList.toggle('hidden', q !== '' && !name.includes(q));
            });
        }, 200);
    });
})();
</script>
@endsection
