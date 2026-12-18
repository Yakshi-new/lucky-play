@props(['player' => null, 'recentPredictions' => null, 'recentResults' => null])

<section id="recent-activity-panel" class="lp-royal-card overflow-hidden" aria-labelledby="recent-activity-heading">
    <div class="px-5 sm:px-7 py-5 border-b border-[#F0D9D5] bg-white flex flex-wrap items-center justify-between gap-3">
        <div>
            <span class="text-xs font-bold uppercase tracking-wider text-[#C8102E]">
                {{ $player ? 'Your Activity' : 'Official Round Feed' }}
            </span>
            <h2 id="recent-activity-heading" class="text-xl sm:text-2xl font-extrabold text-[#191316] mt-0.5">
                Recent Games
            </h2>
        </div>

        <div class="flex items-center gap-2.5">
            @if ($player)
                <a href="{{ route('play.history') }}"
                   class="inline-flex items-center gap-1.5 min-h-[44px] px-4 rounded-xl bg-[#F7F4EF] border border-[#F0D9D5] text-sm font-semibold text-[#8B0000] hover:border-[#D4AF37] hover:bg-[#FFF9EB] transition">
                    <span>View All</span>
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                    </svg>
                </a>
            @else
                <a href="{{ route('leaderboard') }}"
                   class="inline-flex items-center gap-1.5 min-h-[44px] px-4 rounded-xl bg-[#F7F4EF] border border-[#F0D9D5] text-sm font-semibold text-[#8B0000] hover:border-[#D4AF37] hover:bg-[#FFF9EB] transition">
                    <span>Leaderboard</span>
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                    </svg>
                </a>
            @endif
        </div>
    </div>

    <!-- Loading Skeleton (shown during refresh) -->
    <div id="activity-skeleton" class="hidden p-6 space-y-3" aria-hidden="true">
        @for ($i = 0; $i < 4; $i++)
            <div class="lp-skeleton h-12 w-full rounded-xl"></div>
        @endfor
    </div>

    <div id="activity-content">
        @if ($player)
            @if ($recentPredictions && $recentPredictions->isNotEmpty())
                <!-- Desktop Table -->
                <div class="hidden md:block overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-[#F7F4EF] text-[#77717A] uppercase text-xs font-semibold border-b border-[#F0D9D5]">
                            <tr>
                                <th class="px-6 py-3.5">Game</th>
                                <th class="px-6 py-3.5">Bet</th>
                                <th class="px-6 py-3.5">Result</th>
                                <th class="px-6 py-3.5 text-right">Time</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#F0D9D5]">
                            @foreach ($recentPredictions as $prediction)
                                @php
                                    $status = $prediction->status;
                                    $badgeClasses = match ($status) {
                                        'won' => 'bg-[#168B48]/10 text-[#168B48] border-[#168B48]/30',
                                        'lost' => 'bg-[#C8102E]/10 text-[#9E2A3B] border-[#C8102E]/25',
                                        'pending' => 'bg-[#D4AF37]/15 text-[#9A6700] border-[#D4AF37]/40',
                                        default => 'bg-[#F7F4EF] text-[#77717A] border-[#F0D9D5]',
                                    };
                                @endphp
                                <tr class="hover:bg-[#F7F4EF]/65 transition">
                                    <td class="px-6 py-4">
                                        <div class="font-bold text-[#191316]">{{ $prediction->round?->game?->name ?? 'LuckyPlay Game' }}</div>
                                        <div class="text-xs text-[#77717A]">
                                            Round #{{ $prediction->round?->round_number ?? '—' }} • Pick: <span class="font-semibold text-[#191316]">{{ $prediction->option?->label ?? '—' }}</span>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 font-semibold text-[#191316]">
                                        {{ number_format($prediction->coins_staked) }} Coins
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="flex items-center gap-2 flex-wrap">
                                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold border {{ $badgeClasses }}">
                                                {{ ucfirst($status) }}
                                                @if ($status === 'won' && $prediction->coins_won > 0)
                                                    (+{{ number_format($prediction->coins_won) }})
                                                @endif
                                            </span>
                                            @if ($prediction->round?->result?->result_payload['label'] ?? null)
                                                <span class="text-xs text-[#77717A]">
                                                    Outcome: <strong class="text-[#191316]">{{ $prediction->round->result->result_payload['label'] }}</strong>
                                                </span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 text-right text-xs text-[#77717A] whitespace-nowrap">
                                        {{ $prediction->created_at?->setTimezone('Asia/Kolkata')->format('d M, h:i A') }} IST
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <!-- Mobile Stacked Activity Cards -->
                <div class="md:hidden divide-y divide-[#F0D9D5]">
                    @foreach ($recentPredictions as $prediction)
                        @php
                            $status = $prediction->status;
                            $badgeClasses = match ($status) {
                                'won' => 'bg-[#168B48]/10 text-[#168B48] border-[#168B48]/30',
                                'lost' => 'bg-[#C8102E]/10 text-[#9E2A3B] border-[#C8102E]/25',
                                'pending' => 'bg-[#D4AF37]/15 text-[#9A6700] border-[#D4AF37]/40',
                                default => 'bg-[#F7F4EF] text-[#77717A] border-[#F0D9D5]',
                            };
                        @endphp
                        <div class="p-4 space-y-2.5 bg-white">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <div class="font-bold text-sm text-[#191316]">{{ $prediction->round?->game?->name ?? 'LuckyPlay Game' }}</div>
                                    <div class="text-xs text-[#77717A]">
                                        Round #{{ $prediction->round?->round_number ?? '—' }} • Pick: <span class="font-semibold text-[#191316]">{{ $prediction->option?->label ?? '—' }}</span>
                                    </div>
                                </div>
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold border shrink-0 {{ $badgeClasses }}">
                                    {{ ucfirst($status) }}
                                    @if ($status === 'won' && $prediction->coins_won > 0)
                                        (+{{ number_format($prediction->coins_won) }})
                                    @endif
                                </span>
                            </div>
                            <div class="flex items-center justify-between text-xs text-[#77717A] pt-1 border-t border-[#F0D9D5]/70">
                                <span>Bet: <strong class="text-[#191316]">{{ number_format($prediction->coins_staked) }} Coins</strong></span>
                                <span>{{ $prediction->created_at?->setTimezone('Asia/Kolkata')->format('d M, h:i A') }} IST</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="p-7 text-center space-y-3 bg-white">
                    <div class="w-12 h-12 rounded-2xl bg-[#F7F4EF] border border-[#F0D9D5] mx-auto flex items-center justify-center text-[#C8102E]">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                    <h3 class="text-base font-bold text-[#191316]">No personal predictions yet</h3>
                    <p class="text-sm text-[#77717A] max-w-md mx-auto">
                        Pick any of our 60-second virtual coin games above to place your first prediction. Every settled round appears here automatically.
                    </p>
                    <div class="pt-1">
                        <a href="#our-games" class="lp-btn-royal-red px-5 py-2.5 text-sm">Browse Games</a>
                    </div>
                </div>
            @endif
        @endif

        <!-- Real Official Round Outcomes Strip -->
        <div class="px-5 sm:px-7 py-5 bg-[#F7F4EF] border-t border-[#F0D9D5]">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-3.5">
                <h3 class="text-xs font-bold uppercase tracking-wider text-[#8B0000]">Latest Official Round Results</h3>
                <span class="text-xs text-[#77717A]">Server-authoritative CSPRNG • Asia/Kolkata (IST)</span>
            </div>
            @if ($recentResults && $recentResults->isNotEmpty())
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                    @foreach ($recentResults->take(4) as $r)
                        <div class="rounded-xl bg-white border border-[#F0D9D5] px-4 py-3 flex items-center justify-between gap-2">
                            <div class="min-w-0">
                                <div class="font-bold text-xs sm:text-sm text-[#191316] truncate">{{ $r->game?->name }}</div>
                                <div class="text-[11px] text-[#77717A]">#{{ $r->round_number }} • {{ $r->published_at?->setTimezone('Asia/Kolkata')->format('h:i:s A') }} IST</div>
                            </div>
                            <span class="px-2.5 py-1 rounded-lg text-xs font-bold text-white shrink-0 shadow-sm"
                                  style="background: {{ $r->result?->result_payload['color_hex'] ?? '#8B0000' }}">
                                {{ $r->result?->result_payload['label'] ?? 'Settled' }}
                            </span>
                        </div>
                    @endforeach
                </div>
            @else
                <p class="text-xs sm:text-sm text-[#77717A]">
                    Live 60-second rounds open automatically when players enter any game arena.
                </p>
            @endif
        </div>
    </div>
</section>
