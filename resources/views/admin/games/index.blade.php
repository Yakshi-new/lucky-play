@extends('admin.layouts.app')
@section('title', 'Games Management')

@section('content')
<div class="flex flex-wrap items-center justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-white">Games & Wheel Management</h1>
        <p class="text-sm text-slate-400">Configure logos, round duration, coin limits, options, and pause/resume status.</p>
    </div>
</div>

<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 mb-8">
    @foreach ($games as $game)
        <div class="bg-slate-900 border border-slate-800 rounded-2xl p-5 flex flex-col justify-between">
            <div>
                <div class="flex items-center gap-3 mb-3">
                    <img src="{{ $game->logo_path ?: '/images/luckyplay_logo.png' }}" alt="{{ $game->name }}" class="w-12 h-12 rounded-xl object-cover">
                    <div>
                        <h3 class="font-bold text-white">{{ $game->name }}</h3>
                        <div class="text-xs text-slate-400">{{ $game->slug }} • {{ $game->round_duration_seconds }}s</div>
                    </div>
                </div>
                <p class="text-xs text-slate-400 mb-3">{{ $game->description }}</p>
                <div class="flex flex-wrap gap-1.5 text-xs mb-4">
                    <span class="px-2 py-0.5 rounded {{ $game->is_enabled ? 'bg-emerald-500/15 text-emerald-300' : 'bg-slate-700 text-slate-300' }}">{{ $game->is_enabled ? 'Enabled' : 'Disabled' }}</span>
                    @if ($game->is_paused)<span class="px-2 py-0.5 rounded bg-amber-500/15 text-amber-300">Paused</span>@endif
                    @if ($game->is_coming_soon)<span class="px-2 py-0.5 rounded bg-violet-500/15 text-violet-300">Coming Soon</span>@endif
                    <span class="px-2 py-0.5 rounded bg-slate-800 text-slate-300">{{ $game->min_coins }}–{{ $game->max_coins }} coins</span>
                </div>
            </div>
            <a href="{{ route('admin.games.edit', $game) }}" class="text-center py-2 rounded-xl bg-slate-800 hover:bg-amber-500 hover:text-slate-950 text-sm font-semibold transition">
                Configure Game & Options ({{ $game->options->count() }})
            </a>
        </div>
    @endforeach
</div>

@if (\App\Modules\Admin\Support\OperatorContext::current()?->hasPermission('games.manage'))
<div class="bg-slate-900 border border-slate-800 rounded-2xl p-6">
    <h2 class="text-lg font-semibold text-white mb-4">Create New Game</h2>
    <form method="POST" action="{{ route('admin.games.store') }}" enctype="multipart/form-data" class="grid grid-cols-1 md:grid-cols-3 gap-4 text-sm">
        @csrf
        <input type="text" name="name" placeholder="Game Name" required class="px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-white">
        <input type="text" name="slug" placeholder="Slug (optional)" class="px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-white">
        <input type="file" name="logo" accept="image/*" class="px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-slate-300">
        <input type="number" name="round_duration_seconds" value="60" min="15" required placeholder="Round Duration (sec)" class="px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-white">
        <input type="number" name="min_coins" value="10" min="1" required placeholder="Min Coins" class="px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-white">
        <input type="number" name="max_coins" value="5000" min="1" required placeholder="Max Coins" class="px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-white">
        <input type="text" name="description" placeholder="Short description" class="md:col-span-2 px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-white">
        <button class="px-4 py-2 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-semibold">Create Game</button>
    </form>
</div>
@endif
@endsection
