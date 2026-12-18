@extends('admin.layouts.app')
@section('title', 'Coins & Ledger')

@section('content')
<div class="flex flex-wrap items-center justify-between gap-4 mb-6">
    <h1 class="text-2xl font-bold text-white">Virtual Coin Management & Ledger</h1>
    @if (\App\Modules\Admin\Support\OperatorContext::current()?->hasPermission('reports.view'))
        <a href="{{ route('admin.coins.export', ['type' => $type]) }}" class="px-4 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 text-sm font-semibold">Export Ledger CSV</a>
    @endif
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
    @if (\App\Modules\Admin\Support\OperatorContext::current()?->hasPermission('settings.manage'))
    <div class="bg-slate-900 border border-slate-800 rounded-2xl p-5">
        <h2 class="font-semibold text-white mb-4">Bonus, Join Credit &amp; Player Referral Settings</h2>
        <form method="POST" action="{{ route('admin.coins.bonuses') }}" class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-sm">
            @csrf
            <input type="hidden" name="player_referral_form" value="1">
            <div>
                <label class="block text-xs text-slate-400 mb-1">Guest Coins</label>
                <input type="number" name="guest_initial_coins" value="{{ $settings['guest_initial_coins']->value ?? 0 }}" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-white">
            </div>
            <div>
                <label class="block text-xs text-slate-400 mb-1">OTP Verification Bonus</label>
                <input type="number" name="registration_bonus_coins" value="{{ $settings['registration_bonus_coins']->value ?? 0 }}" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-white">
            </div>
            <div>
                <label class="block text-xs text-slate-400 mb-1">New Join Bonus</label>
                <input type="number" name="join_bonus_coins" value="{{ $settings['join_bonus_coins']->value ?? config('luckyplay.wallet.join_bonus_coins', 100) }}" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-white">
            </div>
            <div>
                <label class="block text-xs text-slate-400 mb-1">Daily Reward</label>
                <input type="number" name="daily_reward_coins" value="{{ $settings['daily_reward_coins']->value ?? 100 }}" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-white">
            </div>
            <div>
                <label class="block text-xs text-slate-400 mb-1">Player Referral Bonus</label>
                <input type="number" name="player_referral_bonus_coins" value="{{ $settings['player_referral_bonus_coins']->value ?? config('luckyplay.player_referrals.bonus_coins', 50) }}" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-white">
            </div>
            <div>
                <label class="block text-xs text-slate-400 mb-1">Referral Daily Cap</label>
                <input type="number" name="player_referral_daily_cap" value="{{ $settings['player_referral_daily_cap']->value ?? config('luckyplay.player_referrals.daily_cap', 10) }}" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-white">
            </div>
            <label class="sm:col-span-3 inline-flex items-center gap-2 text-xs text-slate-300">
                <input type="checkbox" name="player_referral_enabled" value="1" @checked(($settings['player_referral_enabled']->value ?? 'true') === 'true') class="accent-amber-500">
                <span>Enable Player-to-Player Referrals (awards bonus after invitee's 1st game entry)</span>
            </label>
            <button class="sm:col-span-3 py-2 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-semibold">Save Bonus Settings</button>
        </form>
    </div>
    @endif

    @if (\App\Modules\Admin\Support\OperatorContext::current()?->hasPermission('coins.adjust'))
    <div class="bg-slate-900 border border-slate-800 rounded-2xl p-5">
        <div class="flex items-center justify-between gap-2 mb-4">
            <h2 class="font-semibold text-white">Allocate / Revoke Player Coins</h2>
            @if (! ($isSuper ?? false))
                <span class="px-2.5 py-1 rounded-lg bg-amber-500/15 text-amber-400 text-xs font-bold">Pool: {{ number_format($admin->coin_pool_balance ?? 0) }}</span>
            @endif
        </div>
        <form method="POST" action="{{ route('admin.coins.adjust') }}" class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm">
            @csrf
            <select name="user_id" required class="px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-white">
                <option value="">Select Player...</option>
                @foreach ($myPlayers ?? [] as $p)
                    <option value="{{ $p->id }}">#{{ $p->id }} — {{ $p->name }} ({{ $p->phone ?? $p->email }})</option>
                @endforeach
            </select>
            <select name="action_type" class="px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-white">
                <option value="issue">Allocate Coins (+)</option>
                <option value="revoke">Revoke Coins (-)</option>
            </select>
            <input type="number" name="amount" placeholder="Coins Amount" min="1" required class="px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-white">
            <input type="text" name="reason" placeholder="Reason" required class="px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-white">
            <button class="sm:col-span-2 py-2 rounded-xl bg-violet-500 hover:bg-violet-400 text-white font-semibold">Apply Atomic Coin Update</button>
        </form>
    </div>
    @endif
</div>

<div class="bg-slate-900 border border-slate-800 rounded-2xl overflow-hidden">
    <table class="w-full text-sm text-left">
        <thead class="bg-slate-950 text-slate-400 uppercase text-xs">
            <tr>
                <th class="px-4 py-3">Player</th>
                <th class="px-4 py-3">Type</th>
                <th class="px-4 py-3">Amount</th>
                <th class="px-4 py-3">Before / After</th>
                <th class="px-4 py-3">Description</th>
                <th class="px-4 py-3">Time (IST)</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-800">
            @foreach ($transactions as $tx)
                <tr>
                    <td class="px-4 py-3 text-white">{{ $tx->user?->name ?? 'User #' . $tx->user_id }}</td>
                    <td class="px-4 py-3 text-xs text-slate-300">{{ $tx->type }}</td>
                    <td class="px-4 py-3 font-semibold {{ $tx->amount >= 0 ? 'text-emerald-400' : 'text-rose-400' }}">
                        {{ $tx->amount >= 0 ? '+' : '' }}{{ number_format($tx->amount) }}
                    </td>
                    <td class="px-4 py-3 text-xs text-slate-400">{{ number_format($tx->balance_before) }} &rarr; {{ number_format($tx->balance_after) }}</td>
                    <td class="px-4 py-3 text-xs text-slate-300">{{ $tx->description }}</td>
                    <td class="px-4 py-3 text-xs text-slate-400">{{ $tx->created_at?->setTimezone('Asia/Kolkata')->format('d M Y, h:i A') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $transactions->links() }}</div>
@endsection
