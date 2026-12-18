@extends('public.layouts.app')
@section('title', 'Game & Coin History — LuckyPlay')

@section('content')
<div class="max-w-6xl mx-auto px-4 sm:px-6 py-10 space-y-8">
    <div>
        <span class="text-xs font-bold uppercase tracking-wider text-[#C8102E]">Account Ledger</span>
        <h1 class="mt-1 text-2xl sm:text-3xl font-extrabold text-[#191316]">Your Game &amp; Coin History</h1>
    </div>

    <div class="lp-royal-card overflow-hidden">
        <div class="px-5 py-4 border-b border-[#F0D9D5] font-extrabold text-[#191316] bg-white">Game Predictions</div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-[#F7F4EF] text-[#77717A] uppercase text-xs border-b border-[#F0D9D5]">
                    <tr>
                        <th class="px-4 py-3">Game / Round</th>
                        <th class="px-4 py-3">Your Pick</th>
                        <th class="px-4 py-3">Staked</th>
                        <th class="px-4 py-3">Official Result</th>
                        <th class="px-4 py-3">Status / Won</th>
                        <th class="px-4 py-3">Time (IST)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#F0D9D5]">
                    @forelse ($predictions as $p)
                        <tr class="hover:bg-[#F7F4EF]/65 transition">
                            <td class="px-4 py-3 text-[#191316] font-semibold">{{ $p->round?->game?->name }} #{{ $p->round?->round_number }}</td>
                            <td class="px-4 py-3 text-[#191316]">{{ $p->option?->label }}</td>
                            <td class="px-4 py-3 text-[#77717A]">{{ number_format($p->coins_staked) }}</td>
                            <td class="px-4 py-3 text-[#77717A]">{{ $p->round?->result?->result_payload['label'] ?? 'Pending' }}</td>
                            <td class="px-4 py-3 font-bold {{ $p->status === 'won' ? 'text-[#168B48]' : ($p->status === 'lost' ? 'text-[#C8102E]' : 'text-[#9A6700]') }}">
                                {{ ucfirst($p->status) }} @if($p->coins_won > 0) (+{{ number_format($p->coins_won) }}) @endif
                            </td>
                            <td class="px-4 py-3 text-xs text-[#77717A]">{{ $p->created_at?->setTimezone('Asia/Kolkata')->format('d M, h:i A') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-6 text-center text-[#77717A]">No game predictions yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    {{ $predictions->links() }}

    <div class="lp-royal-card overflow-hidden">
        <div class="px-5 py-4 border-b border-[#F0D9D5] font-extrabold text-[#191316] bg-white">Coin Transaction Ledger</div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-[#F7F4EF] text-[#77717A] uppercase text-xs border-b border-[#F0D9D5]">
                    <tr>
                        <th class="px-4 py-3">Type</th>
                        <th class="px-4 py-3">Description</th>
                        <th class="px-4 py-3">Amount</th>
                        <th class="px-4 py-3">Balance After</th>
                        <th class="px-4 py-3">Time (IST)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#F0D9D5]">
                    @foreach ($transactions as $tx)
                        <tr class="hover:bg-[#F7F4EF]/65 transition">
                            <td class="px-4 py-3 text-xs text-[#77717A]">{{ $tx->type }}</td>
                            <td class="px-4 py-3 text-[#191316]">{{ $tx->description }}</td>
                            <td class="px-4 py-3 font-bold {{ $tx->amount >= 0 ? 'text-[#168B48]' : 'text-[#C8102E]' }}">{{ $tx->amount >= 0 ? '+' : '' }}{{ number_format($tx->amount) }}</td>
                            <td class="px-4 py-3 text-[#8B0000] font-bold">{{ number_format($tx->balance_after) }}</td>
                            <td class="px-4 py-3 text-xs text-[#77717A]">{{ $tx->created_at?->setTimezone('Asia/Kolkata')->format('d M, h:i A') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    {{ $transactions->links() }}
</div>
@endsection
