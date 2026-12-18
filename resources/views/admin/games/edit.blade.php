@extends('admin.layouts.app')
@section('title', 'Edit ' . $game->name)

@section('content')
<div class="mb-6">
    <a href="{{ route('admin.games.index') }}" class="text-xs text-amber-400 hover:underline">&larr; Back to Games</a>
    <h1 class="text-2xl font-bold text-white mt-1">{{ $game->name }} Configuration</h1>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <div class="bg-slate-900 border border-slate-800 rounded-2xl p-6">
        <h2 class="font-semibold text-white mb-4">Game Settings & Limits</h2>
        <form method="POST" action="{{ route('admin.games.update', $game) }}" enctype="multipart/form-data" class="space-y-4 text-sm">
            @csrf
            @method('PUT')
            <div>
                <label class="block text-slate-400 mb-1">Name</label>
                <input type="text" name="name" value="{{ old('name', $game->name) }}" required class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-white">
            </div>
            <div>
                <label class="block text-slate-400 mb-1">Description</label>
                <textarea name="description" rows="2" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-white">{{ old('description', $game->description) }}</textarea>
            </div>
            <div class="grid grid-cols-3 gap-3">
                <div>
                    <label class="block text-slate-400 mb-1">Duration (s)</label>
                    <input type="number" name="round_duration_seconds" value="{{ $game->round_duration_seconds }}" min="15" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-white">
                </div>
                <div>
                    <label class="block text-slate-400 mb-1">Min Coins</label>
                    <input type="number" name="min_coins" value="{{ $game->min_coins }}" min="1" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-white">
                </div>
                <div>
                    <label class="block text-slate-400 mb-1">Max Coins</label>
                    <input type="number" name="max_coins" value="{{ $game->max_coins }}" min="1" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-white">
                </div>
            </div>
            <div>
                <label class="block text-slate-400 mb-1">Replace Logo</label>
                <input type="file" name="logo" accept="image/*" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-slate-300">
            </div>
            <div class="flex flex-wrap gap-4">
                <label class="flex items-center gap-2 text-slate-300"><input type="checkbox" name="is_enabled" value="1" @checked($game->is_enabled)> Enabled</label>
                <label class="flex items-center gap-2 text-slate-300"><input type="checkbox" name="is_paused" value="1" @checked($game->is_paused)> Pause Future Rounds</label>
                <label class="flex items-center gap-2 text-slate-300"><input type="checkbox" name="is_coming_soon" value="1" @checked($game->is_coming_soon)> Coming Soon</label>
            </div>
            @if (\App\Modules\Admin\Support\OperatorContext::current()?->hasPermission('games.manage'))
                <button class="px-5 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-semibold">Save Changes</button>
            @endif
        </form>
    </div>

    <div class="bg-slate-900 border border-slate-800 rounded-2xl p-6">
        <h2 class="font-semibold text-white mb-4">Options / Wheel Segments</h2>
        <div class="space-y-2 mb-5 text-sm">
            @foreach ($game->options as $opt)
                <div class="flex items-center justify-between p-3 rounded-xl bg-slate-950 border border-slate-800">
                    <div class="flex items-center gap-2.5">
                        <span class="w-4 h-4 rounded-full inline-block" style="background: {{ $opt->color_hex ?: '#6366f1' }}"></span>
                        <div>
                            <div class="font-medium text-white">{{ $opt->label }} <span class="text-xs text-slate-500">({{ $opt->option_key }})</span></div>
                            <div class="text-xs text-slate-400">{{ $opt->multiplierDecimal() }}x • Weight: {{ $opt->weight }}</div>
                        </div>
                    </div>
                    @if (\App\Modules\Admin\Support\OperatorContext::current()?->hasPermission('games.manage'))
                        <form method="POST" action="{{ route('admin.games.options.toggle', $opt) }}">
                            @csrf
                            <button class="px-2.5 py-1 rounded text-xs font-semibold {{ $opt->is_active ? 'bg-emerald-500/15 text-emerald-300' : 'bg-slate-700 text-slate-300' }}">
                                {{ $opt->is_active ? 'Active' : 'Inactive' }}
                            </button>
                        </form>
                    @endif
                </div>
            @endforeach
        </div>

        @if (\App\Modules\Admin\Support\OperatorContext::current()?->hasPermission('games.manage'))
        <form method="POST" action="{{ route('admin.games.options.store', $game) }}" class="grid grid-cols-2 gap-3 text-sm pt-4 border-t border-slate-800">
            @csrf
            <input type="text" name="option_key" placeholder="Option Key (e.g. seg_bonus)" required class="px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-white">
            <input type="text" name="label" placeholder="Display Label" required class="px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-white">
            <input type="number" name="multiplier_bp" placeholder="Multiplier BP (200=2x)" value="200" min="100" required class="px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-white">
            <input type="number" name="weight" placeholder="RNG Weight" value="10" min="1" required class="px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-white">
            <input type="text" name="color_hex" placeholder="#F59E0B" value="#F59E0B" class="px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-white">
            <button class="px-4 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-semibold">Add / Update Option</button>
        </form>
        @endif
    </div>
</div>
@endsection
