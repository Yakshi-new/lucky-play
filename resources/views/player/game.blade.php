@extends('public.layouts.app')
@section('title', $game->name . ' — LuckyPlay')

@section('content')
@php
    $gameImage = $game->slug === 'lion_vs_elephant' ? 'lion_elephant.png' : $game->slug . '.png';
    $latestResult = $recentResults->first();
    $presets = $game->rules_json['presets'] ?? [10, 50, 100, 250, 500];
    $userBalance = (int) ($user->wallet?->balance ?? 0);
@endphp

<div class="max-w-5xl mx-auto px-4 sm:px-6 py-8 space-y-5">
    <!-- Arena Top Header & Live Countdown -->
    <div id="round-countdown-card" class="lp-card p-5 space-y-4 transition">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-3.5">
                <img src="{{ asset('images/games/' . $gameImage) }}" alt="{{ $game->name }}" class="w-14 h-14 rounded-xl object-cover border border-obsidian-border">
                <div>
                    <div class="flex items-center gap-2">
                        <h1 class="text-xl font-extrabold text-lucky-text">{{ $game->name }}</h1>
                        <span id="round-status-badge" class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-lucky-emerald/15 border border-lucky-green/40 text-lucky-green">
                            Round Open
                        </span>
                    </div>
                    <div class="text-xs text-lucky-muted mt-1">
                        Round #<span id="round-number">{{ $round?->round_number ?? '—' }}</span>
                        • {{ $game->min_coins }}–{{ $game->max_coins }} coins
                        • <span id="round-pool-stats">{{ $round?->total_predictions ?? 0 }} predictions • {{ number_format($round?->total_coins_staked ?? 0) }} coins</span>
                    </div>
                </div>
            </div>

            <div class="flex items-center gap-3">
                <div class="px-4 py-2 rounded-xl bg-obsidian-900 border border-gold-500/40 text-right">
                    <div class="text-[10px] uppercase tracking-wider text-lucky-muted">Your Balance</div>
                    <div id="arena-wallet-balance" class="text-base sm:text-lg font-extrabold text-gold-400">{{ number_format($userBalance) }} Coins</div>
                </div>
                <div class="px-4 py-2 rounded-xl bg-obsidian-950 border border-obsidian-border text-center min-w-[88px]">
                    <div class="text-[10px] uppercase tracking-wider text-lucky-muted">Lock In</div>
                    <div id="round-timer" class="text-xl font-extrabold text-lucky-green">--s</div>
                </div>
            </div>
        </div>

        <div class="w-full h-2 rounded-full bg-obsidian-950 overflow-hidden border border-obsidian-border">
            <div id="round-progress-bar" class="h-full rounded-full bg-lucky-green transition-all duration-300" style="width: 100%"></div>
        </div>
    </div>

    <!-- Last Result Strip -->
    <div class="flex items-center justify-between gap-3 lp-surface-inset px-4 py-3" aria-live="polite">
        <span class="text-xs font-bold uppercase tracking-wider text-lucky-muted">Last result</span>
        <span id="last-result-label" class="rounded-lg px-3 py-1 text-sm font-extrabold text-white border border-white/10" style="background: {{ $latestResult?->result?->result_payload['color_hex'] ?? '#1D263B' }}">
            {{ $latestResult?->result?->result_payload['label'] ?? 'Waiting for result' }}
        </span>
    </div>

    <div id="result-announcement" class="fixed left-1/2 top-20 z-50 hidden -translate-x-1/2 rounded-2xl border border-gold-500/60 bg-obsidian-800 px-6 py-3.5 text-center text-sm font-extrabold text-lucky-text shadow-2xl" role="status" aria-live="assertive"></div>

    @if ($game->slug === 'lucky_wheel')
        <div class="lp-card p-6 flex flex-col items-center">
            <div class="relative flex flex-col items-center w-full max-w-[300px]">
                <div class="w-0 h-0 border-l-[11px] border-r-[11px] border-t-[20px] border-l-transparent border-r-transparent border-t-gold-500 mb-1 drop-shadow"></div>
                <canvas id="luckyWheelCanvas" width="300" height="300" class="w-full max-w-[280px] h-auto aspect-square" aria-label="Lucky Wheel"></canvas>
            </div>
        </div>
    @endif

    <form method="POST" action="{{ route('play.predict', $game->slug) }}" id="prediction-form" class="lp-card p-6 space-y-6">
        @csrf
        <input type="hidden" name="idempotency_key" id="idempotency-key">
        <input type="hidden" name="option_id" id="selected-option-id" required>

        <div>
            <div class="flex items-center justify-between mb-3">
                <label class="text-sm font-bold text-lucky-text">1. Choose Your Prediction</label>
                <span id="selected-option-hint" class="text-xs text-lucky-muted">No option selected</span>
            </div>

            @if ($game->slug === 'lion_vs_elephant' && $game->activeOptions->count() === 2)
                <div class="relative grid grid-cols-1 sm:grid-cols-2 gap-4 items-center">
                    @foreach ($game->activeOptions as $opt)
                        @php($crest = strtolower($opt->option_key) === 'lion' ? 'L' : 'E')
                        <button type="button"
                            data-option-id="{{ $opt->id }}"
                            data-option-label="{{ $opt->label }}"
                            data-multiplier="{{ $opt->multiplierDecimal() }}"
                            data-color="{{ $opt->color_hex ?: '#F5B731' }}"
                            onclick="selectOption({{ $opt->id }}, this)"
                            class="option-btn group relative p-5 rounded-2xl border-2 border-obsidian-border bg-obsidian-900 hover:border-gold-500/70 text-center transition duration-150">
                            <div class="w-12 h-12 rounded-full mx-auto mb-3 flex items-center justify-center font-extrabold text-xl border-2"
                                style="background: {{ ($opt->color_hex ?: '#F5B731') }}28; border-color: {{ $opt->color_hex ?: '#F5B731' }}; color: {{ $opt->color_hex ?: '#F5B731' }}">
                                {{ $crest }}
                            </div>
                            <div class="font-extrabold text-lg text-lucky-text uppercase tracking-wide">{{ $opt->label }}</div>
                            <div class="text-xs text-gold-400 font-bold mt-1">{{ $opt->multiplierDecimal() }}x Reward</div>
                        </button>
                    @endforeach
                    <div class="hidden sm:flex absolute left-1/2 top-1/2 -translate-x-1/2 -translate-y-1/2 w-10 h-10 rounded-full bg-obsidian-950 border-2 border-gold-500 items-center justify-center text-xs font-extrabold text-gold-400 pointer-events-none shadow-lg">
                        VS
                    </div>
                </div>
            @else
                <div class="grid {{ $game->slug === 'lucky_number' ? 'grid-cols-5 gap-2.5' : ($game->activeOptions->count() === 2 ? 'grid-cols-2 gap-3' : 'grid-cols-2 sm:grid-cols-4 gap-3') }}">
                    @foreach ($game->activeOptions as $opt)
                        <button type="button"
                            data-option-id="{{ $opt->id }}"
                            data-option-label="{{ $opt->label }}"
                            data-multiplier="{{ $opt->multiplierDecimal() }}"
                            data-color="{{ $opt->color_hex ?: '#F5B731' }}"
                            onclick="selectOption({{ $opt->id }}, this)"
                            class="option-btn p-3.5 sm:p-4 rounded-2xl border-2 border-obsidian-border bg-obsidian-900 hover:border-gold-500/70 text-center transition duration-150">
                            @if ($game->slug !== 'lucky_number')
                                <div class="w-5 h-5 rounded-full mx-auto mb-2 border border-white/20" style="background: {{ $opt->color_hex ?: '#F5B731' }}"></div>
                            @endif
                            <div class="font-extrabold text-lucky-text {{ $game->slug === 'lucky_number' ? 'text-lg' : 'text-sm sm:text-base' }}">{{ $opt->label }}</div>
                            <div class="text-xs text-gold-400 font-bold mt-0.5">{{ $opt->multiplierDecimal() }}x</div>
                        </button>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <label for="stake-input" class="text-sm font-bold text-lucky-text">2. Lucky Coins Stake</label>
                <div class="flex items-center gap-1.5">
                    <button type="button" onclick="setStakeValue({{ $game->min_coins }})" class="px-2.5 py-1 rounded-lg bg-obsidian-900 border border-obsidian-border text-xs font-bold text-gold-400 hover:border-gold-500 transition">Min</button>
                    <button type="button" onclick="adjustStake(-{{ max(10, $game->min_coins) }})" class="px-2.5 py-1 rounded-lg bg-obsidian-900 border border-obsidian-border text-xs font-bold text-lucky-secondary hover:border-gold-500 transition">-{{ max(10, $game->min_coins) }}</button>
                    <button type="button" onclick="adjustStake({{ max(10, $game->min_coins) }})" class="px-2.5 py-1 rounded-lg bg-obsidian-900 border border-obsidian-border text-xs font-bold text-lucky-secondary hover:border-gold-500 transition">+{{ max(10, $game->min_coins) }}</button>
                    <button type="button" onclick="doubleStake()" class="px-2.5 py-1 rounded-lg bg-obsidian-900 border border-obsidian-border text-xs font-bold text-gold-400 hover:border-gold-500 transition">2x</button>
                </div>
            </div>

            <div class="flex flex-wrap gap-2">
                @foreach ($presets as $preset)
                    <button type="button" data-preset="{{ $preset }}" onclick="setStakeValue({{ $preset }})"
                        class="stake-preset-btn px-3.5 py-1.5 rounded-xl bg-obsidian-900 border border-obsidian-border hover:border-gold-500 text-xs font-bold text-lucky-secondary transition">
                        {{ $preset }}
                    </button>
                @endforeach
            </div>

            <input type="number" name="coins" id="stake-input" value="{{ $game->min_coins }}" min="{{ $game->min_coins }}" max="{{ $game->max_coins }}" required
                class="lp-input font-extrabold text-base text-gold-400">

            <div class="lp-surface-inset px-4 py-3 flex items-center justify-between gap-3">
                <div>
                    <div class="text-xs font-semibold text-lucky-secondary">Potential Win (Estimate)</div>
                    <div id="payout-meta" class="text-[11px] text-lucky-muted">Select an option to preview payout</div>
                </div>
                <div id="potential-payout" class="text-base sm:text-lg font-extrabold text-lucky-green">--</div>
            </div>
            <p id="stake-warning" class="hidden text-xs font-semibold text-lucky-red"></p>
        </div>

        <button type="submit" id="submit-prediction-btn" class="w-full py-3.5 lp-btn-gold text-base">
            Confirm Prediction
        </button>
    </form>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div class="lp-card p-5">
            <h2 class="font-bold text-lucky-text mb-3">Recent Results</h2>
            <div id="recent-results" class="flex flex-wrap gap-2">
                @forelse ($recentResults as $r)
                    <div class="recent-result px-3 py-2 rounded-xl bg-obsidian-900 border border-obsidian-border text-xs text-center" data-round-id="{{ $r->id }}">
                        <span class="px-2 py-0.5 rounded font-bold text-white" style="background: {{ $r->result?->result_payload['color_hex'] ?? '#26324B' }}">
                            {{ $r->result?->result_payload['label'] ?? '' }}
                        </span>
                    </div>
                @empty
                    <p class="empty-results text-lucky-muted text-sm">Waiting for first official result.</p>
                @endforelse
            </div>
        </div>

        <div class="lp-card p-5">
            <h2 class="font-bold text-lucky-text mb-3">Your Entries This Round</h2>
            <div id="my-predictions-list" class="space-y-2 text-sm">
                @forelse ($myPredictions as $p)
                    <div class="p-3 lp-surface-inset flex justify-between items-center">
                        <span class="text-lucky-text font-medium">{{ $p->option?->label }} ({{ number_format($p->coins_staked) }} coins)</span>
                        <span class="text-lucky-green font-bold">Est: {{ number_format($p->potential_reward) }}</span>
                    </div>
                @empty
                    <p class="text-lucky-muted text-sm">No entries placed in this round yet.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>

<script>
let serverOffsetMs = {{ now()->getTimestampMs() }} - Date.now();
let locksAtMs = {{ $round?->locks_at?->getTimestampMs() ?? 'null' }};
let roundStatus = @json($round?->status ?? 'open');
let reloadedAfterLock = false;
let syncingRound = false;
let wheelRotationDegrees = 0;
let highlightedOptionId = null;
let winningLightOn = false;
let winningLightTimer = null;
let announcementTimer = null;
let selectedMultiplier = null;
let selectedLabel = null;

const gameSlug = @json($game->slug);
const roundDurationSec = Math.max(1, {{ (int) ($game->round_duration_seconds ?: 60) }});
const minCoins = {{ (int) $game->min_coins }};
const maxCoins = {{ (int) $game->max_coins }};
let userBalance = {{ $userBalance }};
const stateUrl = @json(route('play.game.state', $game->slug));
const wheelSegments = @json($game->activeOptions->map(fn ($option) => ['id' => $option->id, 'label' => $option->label, 'color' => $option->color_hex ?: '#F5B731'])->values());

function selectOption(id, btn) {
    document.getElementById('selected-option-id').value = id;
    selectedMultiplier = parseFloat(btn.dataset.multiplier || '0');
    selectedLabel = btn.dataset.optionLabel || '';
    const optionColor = btn.dataset.color || '#F5B731';

    document.querySelectorAll('.option-btn').forEach((b) => {
        b.classList.remove('border-gold-500', 'ring-2', 'ring-gold-500/40', 'bg-obsidian-800', 'scale-[1.02]');
        b.style.backgroundColor = '';
    });
    btn.classList.add('border-gold-500', 'ring-2', 'ring-gold-500/40', 'bg-obsidian-800', 'scale-[1.02]');
    if (/^#[0-9a-f]{6}$/i.test(optionColor)) {
        btn.style.backgroundColor = optionColor + '1F';
    }
    document.getElementById('selected-option-hint').textContent = selectedLabel + ' (' + selectedMultiplier + 'x)';
    updateStakeCalculator();
}

function setStakeValue(val) {
    const input = document.getElementById('stake-input');
    const clamped = Math.max(minCoins, Math.min(maxCoins, Math.round(Number(val) || minCoins)));
    input.value = clamped;
    updateStakeCalculator();
}

function adjustStake(delta) {
    const input = document.getElementById('stake-input');
    setStakeValue((Number(input.value) || minCoins) + delta);
}

function doubleStake() {
    const input = document.getElementById('stake-input');
    setStakeValue((Number(input.value) || minCoins) * 2);
}

function updateStakeCalculator() {
    const input = document.getElementById('stake-input');
    const stake = Number(input.value) || 0;
    const payoutEl = document.getElementById('potential-payout');
    const metaEl = document.getElementById('payout-meta');
    const warningEl = document.getElementById('stake-warning');

    document.querySelectorAll('.stake-preset-btn').forEach((btn) => {
        const active = Number(btn.dataset.preset) === stake;
        btn.classList.toggle('bg-gold-500', active);
        btn.classList.toggle('text-obsidian-950', active);
        btn.classList.toggle('border-gold-400', active);
        btn.classList.toggle('bg-obsidian-900', !active);
        btn.classList.toggle('text-lucky-secondary', !active);
    });

    if (selectedMultiplier && selectedLabel) {
        const estimate = Math.round(stake * selectedMultiplier);
        payoutEl.textContent = estimate.toLocaleString() + ' Coins';
        metaEl.textContent = selectedLabel + ' • ' + selectedMultiplier + 'x multiplier';
    } else {
        payoutEl.textContent = '--';
        metaEl.textContent = 'Select an option to preview payout';
    }

    let warn = '';
    if (stake < minCoins || stake > maxCoins) {
        warn = 'Stake must be between ' + minCoins + ' and ' + maxCoins + ' coins.';
    } else if (stake > userBalance) {
        warn = 'Insufficient Lucky Coins (' + userBalance.toLocaleString() + ' available).';
    }
    if (warn) {
        warningEl.textContent = warn;
        warningEl.classList.remove('hidden');
    } else {
        warningEl.classList.add('hidden');
    }

    syncSubmitButtonState();
}

function syncSubmitButtonState() {
    const btn = document.getElementById('submit-prediction-btn');
    const remText = document.getElementById('round-timer').textContent;
    const remSec = parseInt(remText, 10);
    const isLocked = roundStatus !== 'open' || (Number.isFinite(remSec) && remSec <= 0);
    const stake = Number(document.getElementById('stake-input').value) || 0;
    const invalidStake = stake < minCoins || stake > maxCoins || stake > userBalance;

    btn.disabled = isLocked || invalidStake;
    if (isLocked) {
        btn.textContent = 'Round Locked';
    } else {
        btn.textContent = 'Confirm Prediction (' + stake.toLocaleString() + ' Coins)';
    }
}

document.getElementById('stake-input').addEventListener('input', updateStakeCalculator);

document.getElementById('prediction-form').addEventListener('submit', function(e) {
    if (!document.getElementById('selected-option-id').value) {
        e.preventDefault();
        document.getElementById('stake-warning').textContent = 'Please select an option first.';
        document.getElementById('stake-warning').classList.remove('hidden');
        return;
    }
    const key = (crypto && crypto.randomUUID) ? crypto.randomUUID() : ('web-' + Date.now() + '-' + Math.random().toString(36).slice(2));
    document.getElementById('idempotency-key').value = key;
    document.getElementById('submit-prediction-btn').disabled = true;
});

function tickTimer() {
    if (!locksAtMs) return;
    const remMs = locksAtMs - (Date.now() + serverOffsetMs);
    const remSec = Math.max(0, Math.ceil(remMs / 1000));
    const el = document.getElementById('round-timer');
    const bar = document.getElementById('round-progress-bar');
    const badge = document.getElementById('round-status-badge');
    const card = document.getElementById('round-countdown-card');
    const isLocked = remSec === 0 || roundStatus !== 'open';
    const isWarn = !isLocked && remSec <= 5;

    el.textContent = remSec + 's';
    el.className = 'text-xl font-extrabold ' + (isWarn ? 'text-lucky-red' : (isLocked ? 'text-gold-400' : 'text-lucky-green'));

    const pct = isLocked ? 0 : Math.min(100, Math.max(0, (remSec / roundDurationSec) * 100));
    bar.style.width = pct + '%';
    bar.className = 'h-full rounded-full transition-all duration-300 ' + (isWarn ? 'bg-lucky-red' : (isLocked ? 'bg-gold-500' : 'bg-lucky-green'));

    if (isLocked) {
        badge.textContent = 'Round Locked';
        badge.className = 'px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-gold-500/15 border border-gold-500/40 text-gold-400';
        card.classList.remove('lp-warn-pulse');
    } else if (isWarn) {
        badge.textContent = 'Closing Soon';
        badge.className = 'px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-lucky-red/15 border border-lucky-red/50 text-lucky-red';
        card.classList.add('lp-warn-pulse');
    } else {
        badge.textContent = 'Round Open';
        badge.className = 'px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-lucky-emerald/15 border border-lucky-green/40 text-lucky-green';
        card.classList.remove('lp-warn-pulse');
    }

    syncSubmitButtonState();

    if (remSec === 0 && !reloadedAfterLock) {
        reloadedAfterLock = true;
        syncCurrentRound();
    }
}
tickTimer();
setInterval(tickTimer, 400);
updateStakeCalculator();

function addRecentResult(result) {
    const roundId = String(result.round_id ?? result.round_number ?? '');
    const recentResults = document.getElementById('recent-results');
    if (!recentResults || !roundId) return false;

    if (Array.from(recentResults.querySelectorAll('.recent-result')).some((item) => item.dataset.roundId === roundId)) {
        return false;
    }

    const payload = result.result_payload || result.result || {};
    const resultLabel = payload.label || result.label || 'Result published';
    const resultColor = payload.color_hex || '#26324B';
    const item = document.createElement('div');
    item.className = 'recent-result px-3 py-2 rounded-xl bg-obsidian-900 border border-obsidian-border text-xs text-center';
    item.dataset.roundId = roundId;

    const label = document.createElement('span');
    label.className = 'px-2 py-0.5 rounded font-bold text-white';
    label.style.background = resultColor;
    label.textContent = resultLabel;
    item.appendChild(label);
    recentResults.querySelector('.empty-results')?.remove();
    recentResults.prepend(item);

    while (recentResults.querySelectorAll('.recent-result').length > 10) {
        recentResults.lastElementChild.remove();
    }

    return true;
}

function showResultAnnouncement(label) {
    const announcement = document.getElementById('result-announcement');
    announcement.textContent = 'Official Result: ' + label;
    announcement.classList.remove('hidden');
    window.clearTimeout(announcementTimer);
    announcementTimer = window.setTimeout(() => announcement.classList.add('hidden'), 3800);
}

function brightenColor(color) {
    if (!/^#[0-9a-f]{6}$/i.test(color)) return color;
    const channels = [1, 3, 5].map((offset) => parseInt(color.slice(offset, offset + 2), 16));
    return '#' + channels.map((channel) => Math.round(channel + (255 - channel) * 0.55).toString(16).padStart(2, '0')).join('');
}

(function setupWheel() {
    const canvas = document.getElementById('luckyWheelCanvas');
    if (!canvas) return;
    const ctx = canvas.getContext('2d');
    const cx = 150, cy = 150, outerRadius = 144, radius = 128;
    const arc = (2 * Math.PI) / Math.max(1, wheelSegments.length);

    function drawWheel() {
        ctx.clearRect(0, 0, canvas.width, canvas.height);

        // Metallic outer bezel
        const bezelGrad = ctx.createLinearGradient(0, 0, canvas.width, canvas.height);
        bezelGrad.addColorStop(0, '#1D263B');
        bezelGrad.addColorStop(0.5, '#26324B');
        bezelGrad.addColorStop(1, '#0E131F');
        ctx.beginPath();
        ctx.arc(cx, cy, outerRadius, 0, 2 * Math.PI);
        ctx.fillStyle = bezelGrad;
        ctx.fill();
        ctx.strokeStyle = '#F5B731';
        ctx.lineWidth = 2.5;
        ctx.stroke();

        ctx.save();
        ctx.translate(cx, cy);
        ctx.rotate(wheelRotationDegrees * Math.PI / 180);
        wheelSegments.forEach((seg, i) => {
            const start = i * arc - Math.PI / 2;
            ctx.beginPath();
            ctx.moveTo(0, 0);
            ctx.arc(0, 0, radius, start, start + arc);
            ctx.closePath();
            const isWinner = highlightedOptionId !== null && String(seg.id) === String(highlightedOptionId);
            ctx.fillStyle = isWinner && winningLightOn ? brightenColor(seg.color) : seg.color;
            ctx.fill();
            ctx.strokeStyle = isWinner && winningLightOn ? '#F8FAFC' : '#07090F';
            ctx.lineWidth = isWinner && winningLightOn ? 4.5 : 2;
            ctx.stroke();

            ctx.save();
            ctx.rotate(start + arc / 2);
            ctx.fillStyle = '#FFFFFF';
            ctx.font = 'bold 11px sans-serif';
            ctx.textAlign = 'right';
            ctx.fillText(seg.label, radius - 14, 4);
            ctx.restore();
        });
        ctx.restore();

        // 24 perimeter bezel bulbs
        for (let index = 0; index < 24; index++) {
            const angle = index * Math.PI / 12;
            const bx = cx + Math.cos(angle) * (outerRadius - 8);
            const by = cy + Math.sin(angle) * (outerRadius - 8);
            ctx.beginPath();
            ctx.arc(bx, by, highlightedOptionId !== null ? 3.2 : 2.2, 0, 2 * Math.PI);
            if (highlightedOptionId !== null) {
                ctx.fillStyle = winningLightOn ? '#F8FAFC' : '#F5B731';
                ctx.shadowColor = ctx.fillStyle;
                ctx.shadowBlur = winningLightOn ? 10 : 4;
            } else {
                ctx.fillStyle = index % 2 === 0 ? '#F5B731' : '#26324B';
                ctx.shadowBlur = 0;
            }
            ctx.fill();
        }
        ctx.shadowBlur = 0;

        // Gold center hub
        ctx.beginPath();
        ctx.arc(cx, cy, 22, 0, 2 * Math.PI);
        ctx.fillStyle = '#F5B731';
        ctx.fill();
        ctx.beginPath();
        ctx.arc(cx, cy, 15, 0, 2 * Math.PI);
        ctx.fillStyle = '#07090F';
        ctx.fill();
        ctx.beginPath();
        ctx.arc(cx, cy, 5, 0, 2 * Math.PI);
        ctx.fillStyle = '#FCD34D';
        ctx.fill();
    }

    window.spinWheelTo = function (optionId) {
        const winnerIndex = wheelSegments.findIndex((segment) => String(segment.id) === String(optionId));
        if (winnerIndex < 0) return;

        const segmentDegrees = 360 / wheelSegments.length;
        const targetAngle = ((-((winnerIndex + 0.5) * segmentDegrees) % 360) + 360) % 360;
        const currentAngle = ((wheelRotationDegrees % 360) + 360) % 360;
        const delta = (targetAngle - currentAngle + 360) % 360;
        const startRotation = wheelRotationDegrees;
        const targetRotation = startRotation + 1440 + delta;
        const startTime = performance.now();

        function animate(now) {
            const progress = Math.min(1, (now - startTime) / 1700);
            const eased = 1 - Math.pow(1 - progress, 4);
            wheelRotationDegrees = startRotation + (targetRotation - startRotation) * eased;
            drawWheel();

            if (progress < 1) {
                requestAnimationFrame(animate);
                return;
            }

            wheelRotationDegrees = targetRotation;
            highlightedOptionId = optionId;
            winningLightOn = true;
            drawWheel();
            window.clearInterval(winningLightTimer);
            window.clearTimeout(window.wheelHighlightTimeout);
            winningLightTimer = window.setInterval(() => {
                winningLightOn = !winningLightOn;
                drawWheel();
            }, 240);
            window.wheelHighlightTimeout = window.setTimeout(() => {
                window.clearInterval(winningLightTimer);
                highlightedOptionId = null;
                winningLightOn = false;
                drawWheel();
            }, 4000);
        }

        requestAnimationFrame(animate);
    };

    drawWheel();
})();

function handlePublishedResult(result, alreadyAdded = false) {
    const payload = result.result_payload || result.result || {};
    if (!alreadyAdded && !addRecentResult(result)) return;

    const label = payload.label || result.label || 'Result published';
    const color = payload.color_hex || '#1D263B';
    const latestLabel = document.getElementById('last-result-label');
    latestLabel.textContent = label;
    latestLabel.style.background = color;
    showResultAnnouncement(label);

    const optionId = result.winning_option_id || payload.option_id;
    if (optionId && typeof window.spinWheelTo === 'function') {
        window.spinWheelTo(optionId);
    }
}

function updateWalletDisplays(balance) {
    if (!Number.isFinite(balance)) return;
    userBalance = balance;
    const formatted = Number(balance).toLocaleString() + ' Coins';
    const arenaEl = document.getElementById('arena-wallet-balance');
    const navEl = document.getElementById('nav-wallet-balance');
    if (arenaEl) arenaEl.textContent = formatted;
    if (navEl) navEl.textContent = formatted;
    updateStakeCalculator();
}

function renderMyPredictions(predictions) {
    const container = document.getElementById('my-predictions-list');
    if (!container || !Array.isArray(predictions)) return;
    container.replaceChildren();
    if (predictions.length === 0) {
        const empty = document.createElement('p');
        empty.className = 'text-lucky-muted text-sm';
        empty.textContent = 'No entries placed in this round yet.';
        container.appendChild(empty);
        return;
    }
    predictions.forEach((p) => {
        const row = document.createElement('div');
        row.className = 'p-3 lp-surface-inset flex justify-between items-center';
        const left = document.createElement('span');
        left.className = 'text-lucky-text font-medium';
        left.textContent = (p.option_label || '') + ' (' + Number(p.coins_staked || 0).toLocaleString() + ' coins)';
        const right = document.createElement('span');
        right.className = 'text-lucky-green font-bold';
        right.textContent = 'Est: ' + Number(p.potential_reward || 0).toLocaleString();
        row.appendChild(left);
        row.appendChild(right);
        container.appendChild(row);
    });
}

function syncCurrentRound() {
    if (syncingRound) return;
    syncingRound = true;

    fetch(stateUrl, {
        headers: { Accept: 'application/json' },
        credentials: 'same-origin'
    })
        .then((response) => {
            if (!response.ok) throw new Error('Unable to sync round');
            return response.json();
        })
        .then((data) => {
            const serverTime = Date.parse(data.server_time_utc || '');
            if (Number.isFinite(serverTime)) serverOffsetMs = serverTime - Date.now();

            if (typeof data.wallet_balance === 'number') {
                updateWalletDisplays(data.wallet_balance);
            }
            if (Array.isArray(data.my_predictions)) {
                renderMyPredictions(data.my_predictions);
            }

            const results = data.recent_results || [];
            results.slice().reverse().forEach((result) => {
                const isNew = addRecentResult({
                    round_id: result.round_id,
                    round_number: result.round_number,
                    result_payload: result.result
                });
                if (isNew && results[0] && String(result.round_id) === String(results[0].round_id)) {
                    handlePublishedResult({
                        round_id: result.round_id,
                        round_number: result.round_number,
                        result_payload: result.result
                    }, true);
                }
            });

            if (data.round) {
                roundStatus = data.round.status;
                const poolEl = document.getElementById('round-pool-stats');
                if (poolEl) {
                    poolEl.textContent = (data.round.total_predictions || 0) + ' predictions • ' + Number(data.round.total_coins_staked || 0).toLocaleString() + ' coins';
                }
                if (data.round.status === 'open') {
                    const nextLock = Date.parse(data.round.locks_at_utc || '');
                    if (Number.isFinite(nextLock)) {
                        locksAtMs = nextLock;
                        document.getElementById('round-number').textContent = data.round.round_number;
                        reloadedAfterLock = false;
                    }
                } else {
                    window.setTimeout(syncCurrentRound, 1000);
                }
            } else {
                window.setTimeout(syncCurrentRound, 1000);
            }
        })
        .catch(() => window.setTimeout(syncCurrentRound, 1500))
        .finally(() => { syncingRound = false; });
}

window.addEventListener('DOMContentLoaded', () => {
    if (window.Echo && typeof window.Echo.channel === 'function') {
        window.Echo.channel('game.' + gameSlug).listen('.ResultPublished', handlePublishedResult);
    }
    window.setInterval(() => {
        if (document.visibilityState === 'visible') {
            syncCurrentRound();
        }
    }, 10000);
});
</script>
@endsection
