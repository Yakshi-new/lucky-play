@extends('admin.layouts.app')
@section('title', 'Inspect User')

@section('content')
<div class="mb-6 flex flex-wrap items-center justify-between gap-4">
    <div>
        <a href="{{ route('admin.users.index') }}" class="text-xs text-amber-400 hover:underline">&larr; Back to Users</a>
        <h1 class="text-2xl font-bold text-white mt-1">{{ $user->profile?->full_name ?? $user->name }}</h1>
        <p class="text-xs text-slate-400">UUID: {{ $user->uuid }} • Phone: {{ $user->phone ?? '—' }} • Email: {{ $user->email ?? '—' }} • Admin: {{ $user->admin?->referral_code ?? 'None' }} • Code: {{ $user->player_referral_code ?? '—' }} @if($user->referredBy) • Invited By: {{ $user->referredBy->name }} ({{ $user->referredBy->player_referral_code }}) @endif</p>
    </div>
    @if (\App\Modules\Admin\Support\OperatorContext::current()?->hasPermission('users.suspend'))
        <div class="flex flex-wrap gap-2">
            <form method="POST" action="{{ route('admin.users.reset-pin', $user) }}" class="flex gap-2">
                @csrf
                <input type="text" name="new_pin" minlength="4" placeholder="New Mobile PIN..." required class="px-3 py-2 rounded-xl bg-slate-900 border border-slate-700 text-sm text-white w-36">
                <button class="px-3 py-2 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 text-sm font-semibold">Reset PIN</button>
            </form>
            @if ($user->status === 'active')
                <form method="POST" action="{{ route('admin.users.suspend', $user) }}" class="flex gap-2">
                    @csrf
                    <input type="text" name="reason" placeholder="Suspension reason..." required class="px-3 py-2 rounded-xl bg-slate-900 border border-slate-700 text-sm text-white">
                    <button class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-500 text-white text-sm font-semibold">Suspend</button>
                </form>
            @else
                <form method="POST" action="{{ route('admin.users.unsuspend', $user) }}">
                    @csrf
                    <button class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-sm font-semibold">Reactivate Account</button>
                </form>
            @endif
        </div>
    @endif
</div>

<div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
    <div class="bg-slate-900 border border-slate-800 rounded-2xl p-4">
        <div class="text-xs text-slate-400">Wallet Balance</div>
        <div class="text-2xl font-bold text-amber-400">{{ number_format($user->wallet?->balance ?? 0) }} Coins</div>
    </div>
    <div class="bg-slate-900 border border-slate-800 rounded-2xl p-4">
        <div class="text-xs text-slate-400">Games Played / Wins</div>
        <div class="text-2xl font-bold text-white">{{ $user->profile?->total_games_played ?? 0 }} / {{ $user->profile?->total_wins ?? 0 }}</div>
    </div>
    <div class="bg-slate-900 border border-slate-800 rounded-2xl p-4">
        <div class="text-xs text-slate-400">Verification Bonus Claimed</div>
        <div class="text-2xl font-bold text-emerald-400">{{ $user->verification_bonus_claimed ? 'Yes' : 'No' }}</div>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <div class="bg-slate-900 border border-slate-800 rounded-2xl p-5">
        <h2 class="font-semibold text-white mb-3">Recent Predictions</h2>
        <div class="space-y-2 text-sm">
            @forelse ($predictions as $p)
                <div class="p-3 rounded-xl bg-slate-950 border border-slate-800 flex justify-between">
                    <div>
                        <div class="font-medium text-white">{{ $p->round?->game?->name }} #{{ $p->round?->round_number }}</div>
                        <div class="text-xs text-slate-400">Pick: {{ $p->option?->label }} • Staked: {{ $p->coins_staked }}</div>
                    </div>
                    <div class="text-right">
                        <div class="uppercase text-xs font-semibold {{ $p->status === 'won' ? 'text-emerald-400' : ($p->status === 'lost' ? 'text-slate-400' : 'text-amber-400') }}">{{ $p->status }}</div>
                        <div class="text-xs text-slate-300">Won: {{ $p->coins_won }}</div>
                    </div>
                </div>
            @empty
                <p class="text-slate-400 text-sm">No predictions yet.</p>
            @endforelse
        </div>
    </div>

    <div class="bg-slate-900 border border-slate-800 rounded-2xl p-5">
        <h2 class="font-semibold text-white mb-3">Recent Coin Ledger</h2>
        <div class="space-y-2 text-sm">
            @forelse ($transactions as $tx)
                <div class="p-3 rounded-xl bg-slate-950 border border-slate-800 flex justify-between">
                    <div>
                        <div class="font-medium text-white">{{ $tx->description ?? $tx->type }}</div>
                        <div class="text-xs text-slate-400">{{ $tx->created_at?->setTimezone('Asia/Kolkata')->format('d M Y, h:i A') }}</div>
                    </div>
                    <div class="text-right font-semibold {{ $tx->amount >= 0 ? 'text-emerald-400' : 'text-rose-400' }}">
                        {{ $tx->amount >= 0 ? '+' : '' }}{{ number_format($tx->amount) }}
                    </div>
                </div>
            @empty
                <p class="text-slate-400 text-sm">No transactions yet.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
