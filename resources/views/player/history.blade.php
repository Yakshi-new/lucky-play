@extends('public.layouts.app')
@section('title', 'Game & Coin History — LuckyPlay')

@section('content')
<div class="max-w-6xl mx-auto px-4 sm:px-6 py-10 space-y-8">
    <h1 class="text-2xl font-extrabold text-lucky-text">Your Game & Coin History</h1>

    <div class="lp-card overflow-hidden">
        <div class="px-5 py-3.5 border-b border-obsidian-border font-bold text-lucky-text">Game Predictions</div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-obsidian-900 text-lucky-muted uppercase text-xs">
                    <tr>
                        <th class="px-4 py-3">Game / Round</th>
                        <th class="px-4 py-3">Your Pick</th>
                        <th class="px-4 py-3">Staked</th>
                        <th class="px-4 py-3">Official Result</th>
                        <th class="px-4 py-3">Status / Won</th>
                        <th class="px-4 py-3">Time (IST)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-obsidian-border">
                    @forelse ($predictions as $p)
                        <tr class="hover:bg-obsidian-900/60 transition">
                            <td class="px-4 py-3 text-lucky-text font-medium">{{ $p->round?->game?->name }} #{{ $p->round?->round_number }}</td>
                            <td class="px-4 py-3 text-lucky-secondary">{{ $p->option?->label }}</td>
                            <td class="px-4 py-3 text-lucky-secondary">{{ number_format($p->coins_staked) }}</td>
                            <td class="px-4 py-3 text-lucky-secondary">{{ $p->round?->result?->result_payload['label'] ?? 'Pending' }}</td>
                            <td class="px-4 py-3 font-semibold {{ $p->status === 'won' ? 'text-lucky-green' : ($p->status === 'lost' ? 'text-lucky-red' : 'text-gold-400') }}">
                                {{ ucfirst($p->status) }} @if($p->coins_won > 0) (+{{ number_format($p->coins_won) }}) @endif
                            </td>
                            <td class="px-4 py-3 text-xs text-lucky-muted">{{ $p->created_at?->setTimezone('Asia/Kolkata')->format('d M, h:i A') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-6 text-center text-lucky-muted">No game predictions yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    {{ $predictions->links() }}

    <div class="lp-card overflow-hidden">
        <div class="px-5 py-3.5 border-b border-obsidian-border font-bold text-lucky-text">Coin Transaction Ledger</div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-obsidian-900 text-lucky-muted uppercase text-xs">
                    <tr>
                        <th class="px-4 py-3">Type</th>
                        <th class="px-4 py-3">Description</th>
                        <th class="px-4 py-3">Amount</th>
                        <th class="px-4 py-3">Balance After</th>
                        <th class="px-4 py-3">Time (IST)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-obsidian-border">
                    @foreach ($transactions as $tx)
                        <tr class="hover:bg-obsidian-900/60 transition">
                            <td class="px-4 py-3 text-xs text-lucky-muted">{{ $tx->type }}</td>
                            <td class="px-4 py-3 text-lucky-text">{{ $tx->description }}</td>
                            <td class="px-4 py-3 font-bold {{ $tx->amount >= 0 ? 'text-lucky-green' : 'text-lucky-red' }}">{{ $tx->amount >= 0 ? '+' : '' }}{{ number_format($tx->amount) }}</td>
                            <td class="px-4 py-3 text-gold-400 font-semibold">{{ number_format($tx->balance_after) }}</td>
                            <td class="px-4 py-3 text-xs text-lucky-muted">{{ $tx->created_at?->setTimezone('Asia/Kolkata')->format('d M, h:i A') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    {{ $transactions->links() }}
</div>
@endsection
