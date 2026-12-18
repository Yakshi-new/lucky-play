@extends('admin.layouts.app')
@section('title', 'Live Rounds & Results')

@section('content')
<div class="flex flex-wrap items-center justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-white">Live Round Monitor & Official Results</h1>
        <p class="text-sm text-slate-400">Results are generated exclusively by server-side CSPRNG and are immutable once published.</p>
    </div>
    <span class="px-3 py-1 rounded-full bg-slate-800 text-slate-300 text-xs">Server UTC: {{ now()->toIso8601ZuluString() }}</span>
</div>

<div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-8">
    @foreach ($liveRounds as $round)
        <div class="bg-slate-900 border border-slate-800 rounded-2xl p-5">
            <div class="flex items-center justify-between mb-2">
                <div class="font-bold text-white">{{ $round->game->name }} — Round #{{ $round->round_number }}</div>
                <span class="px-2.5 py-0.5 rounded text-xs font-semibold bg-emerald-500/15 text-emerald-300 uppercase">{{ $round->status }}</span>
            </div>
            <div class="grid grid-cols-3 gap-2 text-xs text-slate-300 my-3">
                <div class="bg-slate-950 p-2.5 rounded-xl">
                    <div class="text-slate-500">Countdown</div>
                    <div class="text-lg font-bold text-amber-400 countdown-timer" data-locks-at="{{ $round->locks_at->toIso8601ZuluString() }}">--s</div>
                </div>
                <div class="bg-slate-950 p-2.5 rounded-xl">
                    <div class="text-slate-500">Entries</div>
                    <div class="text-lg font-bold text-white">{{ $round->total_predictions }}</div>
                </div>
                <div class="bg-slate-950 p-2.5 rounded-xl">
                    <div class="text-slate-500">Coins Used</div>
                    <div class="text-lg font-bold text-emerald-400">{{ number_format($round->total_coins_staked) }}</div>
                </div>
            </div>
            @if (\App\Modules\Admin\Support\OperatorContext::current()?->hasPermission('rounds.cancel'))
                <form method="POST" action="{{ route('admin.rounds.cancel', $round) }}" class="flex gap-2 mt-2">
                    @csrf
                    <input type="text" name="reason" placeholder="Cancel reason (refunds all entries)..." required class="flex-1 px-3 py-1.5 rounded-xl bg-slate-950 border border-slate-700 text-xs text-white">
                    <button class="px-3 py-1.5 rounded-xl bg-rose-600/80 hover:bg-rose-600 text-white text-xs font-semibold">Cancel & Refund</button>
                </form>
            @endif
        </div>
    @endforeach
</div>

<div class="bg-slate-900 border border-slate-800 rounded-2xl overflow-hidden">
    <table class="w-full text-sm text-left">
        <thead class="bg-slate-950 text-slate-400 uppercase text-xs">
            <tr>
                <th class="px-4 py-3">Game / Round</th>
                <th class="px-4 py-3">Status</th>
                <th class="px-4 py-3">Entries / Staked / Rewarded</th>
                <th class="px-4 py-3">Official Result</th>
                <th class="px-4 py-3">Published (IST)</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-800">
            @foreach ($rounds as $r)
                <tr>
                    <td class="px-4 py-3 text-white font-medium">{{ $r->game->name }} #{{ $r->round_number }}</td>
                    <td class="px-4 py-3 uppercase text-xs font-semibold text-slate-300">{{ $r->status }}</td>
                    <td class="px-4 py-3 text-xs text-slate-300">{{ $r->total_predictions }} entries • {{ number_format($r->total_coins_staked) }} staked • {{ number_format($r->total_coins_rewarded) }} rewarded</td>
                    <td class="px-4 py-3">
                        @if ($r->result)
                            <span class="px-2.5 py-1 rounded text-xs font-bold text-white" style="background: {{ $r->result->result_payload['color_hex'] ?? '#475569' }}">
                                {{ $r->result->result_payload['label'] ?? '' }}
                            </span>
                        @else
                            <span class="text-xs text-slate-500">—</span>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-xs text-slate-400">{{ $r->published_at?->setTimezone('Asia/Kolkata')->format('d M Y, h:i:s A') ?? '—' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $rounds->links() }}</div>

<script>
const serverOffsetMs = {{ now()->getTimestampMs() }} - Date.now();
function updateTimers() {
    const nowServer = Date.now() + serverOffsetMs;
    document.querySelectorAll('.countdown-timer').forEach(el => {
        const locksAt = Date.parse(el.dataset.locksAt);
        const rem = Math.max(0, Math.ceil((locksAt - nowServer) / 1000));
        el.textContent = rem + 's';
    });
}
updateTimers();
setInterval(updateTimers, 500);
</script>
@endsection
