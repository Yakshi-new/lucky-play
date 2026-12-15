<?php

namespace App\Modules\Admin\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Admin\Services\AdminAuditService;
use App\Modules\Games\Models\Game;
use App\Modules\Games\Models\GameOption;
use App\Modules\Games\Services\GameCacheService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AdminGameController extends Controller
{
    public function index(): View
    {
        $games = Game::query()->with('options')->orderBy('sort_order')->get();

        return view('admin.games.index', compact('games'));
    }

    public function store(Request $request, GameCacheService $cache, AdminAuditService $audit): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'slug' => ['nullable', 'string', 'max:64', 'unique:games,slug'],
            'description' => ['nullable', 'string', 'max:500'],
            'round_duration_seconds' => ['required', 'integer', 'min:15', 'max:3600'],
            'min_coins' => ['required', 'integer', 'min:1'],
            'max_coins' => ['required', 'integer', 'gte:min_coins'],
            'is_enabled' => ['nullable', 'boolean'],
            'is_coming_soon' => ['nullable', 'boolean'],
            'logo' => ['nullable', 'image', 'max:2048'],
        ]);

        $slug = $validated['slug'] ?: Str::slug($validated['name'], '_');
        $logoPath = '/images/games/coming_soon.png';
        if ($request->hasFile('logo')) {
            $filename = $slug . '_' . time() . '.' . $request->file('logo')->extension();
            $request->file('logo')->move(public_path('images/games'), $filename);
            $logoPath = '/images/games/' . $filename;
        }

        $game = Game::query()->create([
            'slug' => $slug,
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'logo_path' => $logoPath,
            'round_duration_seconds' => $validated['round_duration_seconds'],
            'min_coins' => $validated['min_coins'],
            'max_coins' => $validated['max_coins'],
            'is_enabled' => $request->boolean('is_enabled', true),
            'is_coming_soon' => $request->boolean('is_coming_soon', false),
            'sort_order' => (int) Game::query()->max('sort_order') + 1,
            'rules_json' => ['presets' => [10, 50, 100, 250, 500]],
        ]);

        $cache->invalidateGamesCatalog();
        $audit->log(Auth::guard('admin')->user(), 'game.create', Game::class, $game->id, null, $game->toArray(), $request);

        return back()->with('success', "Game '{$game->name}' created.");
    }

    public function edit(Game $game): View
    {
        $game->load('options');

        return view('admin.games.edit', compact('game'));
    }

    public function update(Request $request, Game $game, GameCacheService $cache, AdminAuditService $audit): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:500'],
            'round_duration_seconds' => ['required', 'integer', 'min:15', 'max:3600'],
            'min_coins' => ['required', 'integer', 'min:1'],
            'max_coins' => ['required', 'integer', 'gte:min_coins'],
            'is_enabled' => ['nullable', 'boolean'],
            'is_paused' => ['nullable', 'boolean'],
            'is_coming_soon' => ['nullable', 'boolean'],
            'logo' => ['nullable', 'image', 'max:2048'],
        ]);

        $before = $game->toArray();
        $logoPath = $game->logo_path;

        if ($request->hasFile('logo')) {
            $filename = $game->slug . '_' . time() . '.' . $request->file('logo')->extension();
            $request->file('logo')->move(public_path('images/games'), $filename);
            $logoPath = '/images/games/' . $filename;
        }

        $game->forceFill([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'logo_path' => $logoPath,
            'round_duration_seconds' => $validated['round_duration_seconds'],
            'min_coins' => $validated['min_coins'],
            'max_coins' => $validated['max_coins'],
            'is_enabled' => $request->boolean('is_enabled'),
            'is_paused' => $request->boolean('is_paused'),
            'is_coming_soon' => $request->boolean('is_coming_soon'),
        ])->save();

        $cache->invalidateGamesCatalog();
        $cache->invalidateActiveRound($game->slug);
        $audit->log(Auth::guard('admin')->user(), 'game.update', Game::class, $game->id, $before, $game->fresh()->toArray(), $request);

        return back()->with('success', "Game '{$game->name}' updated.");
    }

    public function storeOption(Request $request, Game $game, GameCacheService $cache, AdminAuditService $audit): RedirectResponse
    {
        $validated = $request->validate([
            'option_key' => ['required', 'string', 'max:64'],
            'label' => ['required', 'string', 'max:100'],
            'color_hex' => ['nullable', 'string', 'max:16'],
            'multiplier_bp' => ['required', 'integer', 'min:100', 'max:10000'],
            'weight' => ['required', 'integer', 'min:1', 'max:10000'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $option = GameOption::query()->updateOrCreate(
            ['game_id' => $game->id, 'option_key' => Str::slug($validated['option_key'], '_')],
            [
                'label' => $validated['label'],
                'color_hex' => $validated['color_hex'] ?? '#6366F1',
                'multiplier_bp' => $validated['multiplier_bp'],
                'weight' => $validated['weight'],
                'is_active' => $request->boolean('is_active', true),
                'sort_order' => (int) $game->options()->max('sort_order') + 1,
            ]
        );

        $cache->invalidateGamesCatalog();
        $audit->log(Auth::guard('admin')->user(), 'game.option.save', GameOption::class, $option->id, null, $option->toArray(), $request);

        return back()->with('success', "Option '{$option->label}' saved.");
    }

    public function toggleOption(Request $request, GameOption $option, GameCacheService $cache, AdminAuditService $audit): RedirectResponse
    {
        $before = ['is_active' => $option->is_active];
        $option->forceFill(['is_active' => ! $option->is_active])->save();
        $cache->invalidateGamesCatalog();

        $audit->log(Auth::guard('admin')->user(), 'game.option.toggle', GameOption::class, $option->id, $before, ['is_active' => $option->is_active], $request);

        return back()->with('success', "Option '{$option->label}' updated.");
    }
}
