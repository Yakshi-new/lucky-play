@props(['player' => null, 'playerStats' => null])

<section class="lp-royal-card w-full p-6 sm:p-7 flex flex-col justify-between gap-5" aria-labelledby="player-stats-heading">
    <div class="flex items-start justify-between gap-3">
        <div>
            <span class="text-xs font-bold uppercase tracking-wider text-[#C8102E]">Account Overview</span>
            <h2 id="player-stats-heading" class="text-xl sm:text-2xl font-extrabold text-[#191316] mt-0.5">Player Statistics</h2>
        </div>
        <span class="inline-flex items-center px-3 py-1 rounded-full bg-[#F7F4EF] border border-[#F0D9D5] text-xs font-semibold text-[#77717A]">
            {{ $player ? 'Live Profile Data' : 'Session Required' }}
        </span>
    </div>

    @if ($player && $playerStats)
        <div class="grid grid-cols-3 gap-3">
            <div class="rounded-2xl bg-[#F7F4EF] border border-[#F0D9D5] p-3.5 sm:p-4 text-center">
                <div class="text-[11px] sm:text-xs font-semibold uppercase tracking-wide text-[#77717A]">Games Played</div>
                <div class="mt-1.5 text-2xl sm:text-3xl font-extrabold text-[#191316]">
                    {{ number_format($playerStats['total_games_played']) }}
                </div>
            </div>
            <div class="rounded-2xl bg-[#F7F4EF] border border-[#F0D9D5] p-3.5 sm:p-4 text-center">
                <div class="text-[11px] sm:text-xs font-semibold uppercase tracking-wide text-[#77717A]">Total Wins</div>
                <div class="mt-1.5 text-2xl sm:text-3xl font-extrabold text-[#168B48]">
                    {{ number_format($playerStats['total_wins']) }}
                </div>
            </div>
            <div class="rounded-2xl bg-[#F7F4EF] border border-[#F0D9D5] p-3.5 sm:p-4 text-center">
                <div class="text-[11px] sm:text-xs font-semibold uppercase tracking-wide text-[#77717A]">Win Rate</div>
                <div class="mt-1.5 text-2xl sm:text-3xl font-extrabold text-[#8B0000]">
                    {{ $playerStats['win_percentage'] !== null ? $playerStats['win_percentage'] . '%' : '—' }}
                </div>
            </div>
        </div>

        @if ($playerStats['total_games_played'] === 0)
            <div class="rounded-xl bg-[#F7F4EF] border border-[#F0D9D5] px-4 py-3 text-xs sm:text-sm text-[#77717A] flex flex-wrap items-center justify-between gap-2">
                <span>No settled rounds recorded on your profile yet. Play a 60-second round to see live stats.</span>
                <a href="#our-games" class="font-semibold text-[#C8102E] hover:underline">Choose a Game &rarr;</a>
            </div>
        @else
            <div class="flex items-center justify-between gap-2 text-xs text-[#77717A] pt-1">
                <span>Recorded directly from settled LuckyPlay rounds.</span>
                <a href="{{ route('play.profile') }}" class="font-semibold text-[#C8102E] hover:underline">View Profile &rarr;</a>
            </div>
        @endif
    @else
        <div class="grid grid-cols-3 gap-3">
            <div class="rounded-2xl bg-[#F7F4EF] border border-[#F0D9D5] p-3.5 sm:p-4 text-center">
                <div class="text-[11px] sm:text-xs font-semibold uppercase tracking-wide text-[#77717A]">Games Played</div>
                <div class="mt-1.5 text-2xl sm:text-3xl font-extrabold text-[#77717A]">—</div>
            </div>
            <div class="rounded-2xl bg-[#F7F4EF] border border-[#F0D9D5] p-3.5 sm:p-4 text-center">
                <div class="text-[11px] sm:text-xs font-semibold uppercase tracking-wide text-[#77717A]">Total Wins</div>
                <div class="mt-1.5 text-2xl sm:text-3xl font-extrabold text-[#77717A]">—</div>
            </div>
            <div class="rounded-2xl bg-[#F7F4EF] border border-[#F0D9D5] p-3.5 sm:p-4 text-center">
                <div class="text-[11px] sm:text-xs font-semibold uppercase tracking-wide text-[#77717A]">Win Rate</div>
                <div class="mt-1.5 text-2xl sm:text-3xl font-extrabold text-[#77717A]">—</div>
            </div>
        </div>

        <div class="rounded-xl bg-[#F7F4EF] border border-[#F0D9D5] px-4 py-3.5 text-xs sm:text-sm text-[#77717A] flex flex-wrap items-center justify-between gap-3">
            <span>Sign in or start a free Guest session to track your real games played, wins, and win percentage.</span>
            <a href="{{ route('login') }}" class="font-semibold text-[#C8102E] hover:underline whitespace-nowrap">Sign In &rarr;</a>
        </div>
    @endif
</section>
