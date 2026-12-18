@extends('admin.layouts.app')
@section('title', 'Admin Plans')

@section('content')
<div class="flex flex-wrap items-center justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-white">Partner Admin Plans</h1>
        <p class="text-xs text-slate-400">Super User Only — Create and configure plans controlling Partner Admin player seats, coin quotas, duration, and enabled games.</p>
    </div>
</div>

<!-- Create New Plan -->
<div class="bg-slate-900 border border-slate-800 rounded-2xl p-5 mb-8">
    <h2 class="font-semibold text-white mb-4">Create New Admin Plan</h2>
    <form method="POST" action="{{ route('admin.plans.store') }}" class="grid grid-cols-1 md:grid-cols-3 gap-4 text-sm">
        @csrf
        <div>
            <label class="block text-xs text-slate-400 mb-1">Plan Name *</label>
            <input type="text" name="name" required placeholder="e.g. Platinum Club" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-white">
        </div>
        <div>
            <label class="block text-xs text-slate-400 mb-1">Price / Tier Label</label>
            <input type="text" name="price_label" placeholder="e.g. Monthly Tier" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-white">
        </div>
        <div>
            <label class="block text-xs text-slate-400 mb-1">Duration (Days, blank = Lifetime)</label>
            <input type="number" name="duration_days" min="1" placeholder="30" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-white">
        </div>
        <div>
            <label class="block text-xs text-slate-400 mb-1">Max Referred Players *</label>
            <input type="number" name="max_players" value="250" min="1" required class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-white">
        </div>
        <div>
            <label class="block text-xs text-slate-400 mb-1">Included Coin Quota *</label>
            <input type="number" name="coin_quota" value="100000" min="0" required class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-white">
        </div>
        <div>
            <label class="block text-xs text-slate-400 mb-1">Description</label>
            <input type="text" name="description" placeholder="Short summary" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-white">
        </div>
        <div class="md:col-span-3">
            <label class="block text-xs text-slate-400 mb-2">Allowed Games for This Plan</label>
            <div class="flex flex-wrap gap-3">
                @foreach ($games as $game)
                    <label class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl bg-slate-950 border border-slate-700 text-slate-200 cursor-pointer">
                        <input type="checkbox" name="allowed_game_slugs[]" value="{{ $game->slug }}" checked class="accent-amber-500">
                        <span>{{ $game->name }}</span>
                    </label>
                @endforeach
            </div>
        </div>
        <div class="md:col-span-3">
            <button class="px-5 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-semibold">Create Plan</button>
        </div>
    </form>
</div>

<!-- Existing Plans -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    @foreach ($plans as $plan)
        <form method="POST" action="{{ route('admin.plans.update', $plan) }}" class="bg-slate-900 border border-slate-800 rounded-2xl p-5 space-y-4 text-sm">
            @csrf
            @method('PUT')
            <div class="flex items-center justify-between gap-2">
                <div>
                    <div class="text-lg font-bold text-white">{{ $plan->name }}</div>
                    <div class="text-xs text-slate-400">Slug: {{ $plan->slug }} • Assigned to {{ $plan->admins_count }} admins</div>
                </div>
                <label class="inline-flex items-center gap-2 text-xs font-semibold {{ $plan->is_active ? 'text-emerald-400' : 'text-slate-400' }}">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1" @checked($plan->is_active) class="accent-emerald-500">
                    <span>Active</span>
                </label>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs text-slate-400 mb-1">Name</label>
                    <input type="text" name="name" value="{{ $plan->name }}" required class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-white">
                </div>
                <div>
                    <label class="block text-xs text-slate-400 mb-1">Tier Label</label>
                    <input type="text" name="price_label" value="{{ $plan->price_label }}" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-white">
                </div>
                <div>
                    <label class="block text-xs text-slate-400 mb-1">Max Players</label>
                    <input type="number" name="max_players" value="{{ $plan->max_players }}" min="1" required class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-white">
                </div>
                <div>
                    <label class="block text-xs text-slate-400 mb-1">Coin Quota</label>
                    <input type="number" name="coin_quota" value="{{ $plan->coin_quota }}" min="0" required class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-white">
                </div>
                <div>
                    <label class="block text-xs text-slate-400 mb-1">Duration (Days)</label>
                    <input type="number" name="duration_days" value="{{ $plan->duration_days }}" min="1" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-white">
                </div>
                <div>
                    <label class="block text-xs text-slate-400 mb-1">Description</label>
                    <input type="text" name="description" value="{{ $plan->description }}" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-white">
                </div>
            </div>

            <div>
                <div class="text-xs text-slate-400 mb-1.5">Allowed Games</div>
                <div class="flex flex-wrap gap-2">
                    @foreach ($games as $game)
                        <label class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-slate-950 border border-slate-800 text-xs text-slate-300">
                            <input type="checkbox" name="allowed_game_slugs[]" value="{{ $game->slug }}" @checked(in_array($game->slug, $plan->allowed_game_slugs ?? [], true)) class="accent-amber-500">
                            <span>{{ $game->name }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <button class="px-4 py-2 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-semibold">Save Plan Changes</button>
        </form>
    @endforeach
</div>
@endsection
