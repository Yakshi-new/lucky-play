@extends('public.layouts.app')
@section('title', 'Player Dashboard — LuckyPlay')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 py-8 sm:py-10 space-y-8">
    @if ($user->admin && ! $user->admin->isPlanActive())
        <div class="p-4 rounded-2xl bg-[#FFF3F3] border border-[#C8102E]/40 text-sm font-semibold text-[#8B0000]">
            Your assigned Partner Admin's plan is currently expired or suspended. Game play is paused until your Admin renews their plan.
        </div>
    @endif

    <div class="lp-royal-wallet rounded-3xl p-6 sm:p-8 text-white border border-[#D4AF37]/45 flex flex-wrap items-center justify-between gap-4">
        <div>
            <div class="text-xs text-[#F4D77B] uppercase tracking-wider font-bold">Welcome, {{ $user->profile?->full_name ?? $user->name }}</div>
            <div class="text-3xl sm:text-4xl font-extrabold text-[#F4D77B] mt-1">{{ number_format($user->wallet?->balance ?? 0) }} Lucky Coins</div>
            <div class="text-xs text-white/80 mt-1">Account Type: <span class="font-semibold text-white">{{ ucfirst($user->account_type) }}</span> • Free-to-Play Virtual Coins</div>
        </div>
        <div class="flex flex-wrap gap-2.5">
            @if ($dailyReward['can_claim'])
                <form method="POST" action="{{ route('play.daily-reward') }}">
                    @csrf
                    <button class="lp-btn-royal-gold px-4 text-sm font-bold">
                        Claim Daily +{{ $dailyReward['reward_amount'] }} Coins
                    </button>
                </form>
            @else
                <span class="inline-flex items-center min-h-[44px] px-4 rounded-xl bg-white/10 border border-[#F4D77B]/35 text-[#F4D77B] text-sm font-semibold">
                    Daily Reward Claimed (Streak: {{ $dailyReward['current_streak'] }})
                </span>
            @endif
            <a href="{{ route('play.history') }}" class="lp-btn-royal-outline px-4 text-sm">History</a>
            <a href="{{ route('play.notifications') }}" class="lp-btn-royal-outline px-4 text-sm">Notifications</a>
        </div>
    </div>

    @if (! empty($referralSummary['enabled']) && ! empty($referralSummary['code']))
        <div class="lp-royal-card p-5 sm:p-6 border border-[#D4AF37]/50 bg-[#FFFDF8]">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <span class="text-xs font-bold uppercase tracking-wider text-[#C8102E]">Refer Friends &amp; Earn</span>
                    <h2 class="text-lg sm:text-xl font-extrabold text-[#191316] mt-0.5">
                        Invite Friends — Earn +{{ number_format($referralSummary['bonus_per_referral']) }} Coins Each!
                    </h2>
                    <p class="text-xs text-[#77717A] mt-1">
                        Share your invite link. Friends get welcome coins on signup, and you earn +{{ number_format($referralSummary['bonus_per_referral']) }} Lucky Coins once they play their first round.
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <code id="player-ref-url" class="px-3 py-2 rounded-xl bg-[#F7F4EF] border border-[#F0D9D5] text-xs font-mono font-bold text-[#8B0000] select-all">{{ $referralSummary['url'] }}</code>
                    <button type="button" onclick="navigator.clipboard?.writeText(document.getElementById('player-ref-url').textContent); this.textContent='Copied!';" class="lp-btn-royal-gold px-4 py-2 text-xs font-bold min-h-[40px]">
                        Copy Link ({{ $referralSummary['code'] }})
                    </button>
                </div>
            </div>
            <div class="mt-4 pt-3 border-t border-[#F0D9D5] flex flex-wrap gap-6 text-xs">
                <div><span class="text-[#77717A]">Friends Invited:</span> <strong class="text-[#191316]">{{ $referralSummary['total_invited'] }}</strong></div>
                <div><span class="text-[#77717A]">Completed 1st Play:</span> <strong class="text-[#168B48]">{{ $referralSummary['rewarded_count'] }}</strong></div>
                <div><span class="text-[#77717A]">Bonus Earned:</span> <strong class="text-[#8B0000]">+{{ number_format($referralSummary['total_earned']) }} Coins</strong></div>
            </div>
        </div>
    @endif

    <div>
        <div class="flex items-center justify-between mb-5">
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-[#C8102E]">Royal 3D Arenas</span>
                <h2 class="text-2xl font-extrabold text-[#191316]">All Games</h2>
            </div>
            <span class="text-xs text-[#77717A]">60s live rounds • Virtual Coins only</span>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
            @foreach ($games->filter(fn ($g) => $g->slug !== 'coming_soon') as $idx => $game)
                @include('public.partials.royal.game-card', ['game' => $game, 'index' => $idx])
            @endforeach
        </div>
    </div>

    <div class="lp-royal-card p-6">
        <h2 class="text-lg font-extrabold text-[#191316] mb-4">Recent Official Results</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-sm">
            @forelse ($recentResults as $r)
                <div class="p-3.5 lp-royal-surface-inset flex items-center justify-between">
                    <div>
                        <div class="font-bold text-[#191316]">{{ $r->game?->name }} #{{ $r->round_number }}</div>
                        <div class="text-xs text-[#77717A]">{{ $r->published_at?->setTimezone('Asia/Kolkata')->format('d M, h:i:s A') }} IST</div>
                    </div>
                    <span class="px-3 py-1 rounded-lg text-xs font-bold text-white shadow-sm" style="background: {{ $r->result?->result_payload['color_hex'] ?? '#8B0000' }}">
                        {{ $r->result?->result_payload['label'] ?? '' }}
                    </span>
                </div>
            @empty
                <p class="text-[#77717A] text-sm">No results published yet.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
