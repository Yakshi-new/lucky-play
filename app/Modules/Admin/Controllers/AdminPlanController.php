<?php

namespace App\Modules\Admin\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Admin\Models\AdminPlan;
use App\Modules\Admin\Services\AdminAuditService;
use App\Modules\Admin\Support\OperatorContext;
use App\Modules\Games\Models\Game;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AdminPlanController extends Controller
{
    public function index(): View
    {
        $plans = AdminPlan::query()->withCount('admins')->orderBy('id')->get();
        $games = Game::query()->where('is_coming_soon', false)->orderBy('sort_order')->get(['slug', 'name']);

        return view('admin.plans.index', compact('plans', 'games'));
    }

    public function store(Request $request, AdminAuditService $audit): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'slug' => ['nullable', 'string', 'max:64', 'unique:admin_plans,slug'],
            'description' => ['nullable', 'string', 'max:255'],
            'price_label' => ['nullable', 'string', 'max:64'],
            'duration_days' => ['nullable', 'integer', 'min:1', 'max:3650'],
            'max_players' => ['required', 'integer', 'min:1', 'max:1000000'],
            'coin_quota' => ['required', 'integer', 'min:0', 'max:1000000000'],
            'allowed_game_slugs' => ['nullable', 'array'],
            'allowed_game_slugs.*' => ['string', 'max:64'],
        ]);

        $slug = ! empty($validated['slug']) ? Str::slug($validated['slug'], '_') : Str::slug($validated['name'], '_');
        if (AdminPlan::query()->where('slug', $slug)->exists()) {
            $slug .= '_'.Str::lower(Str::random(4));
        }

        $plan = AdminPlan::query()->create([
            'name' => $validated['name'],
            'slug' => $slug,
            'description' => $validated['description'] ?? null,
            'price_label' => $validated['price_label'] ?? null,
            'duration_days' => ! empty($validated['duration_days']) ? (int) $validated['duration_days'] : null,
            'max_players' => (int) $validated['max_players'],
            'coin_quota' => (int) $validated['coin_quota'],
            'allowed_game_slugs' => array_values($validated['allowed_game_slugs'] ?? []),
            'is_active' => true,
        ]);

        $audit->log(OperatorContext::current(), 'plan.create', AdminPlan::class, $plan->id, null, $plan->toArray(), $request);

        return back()->with('success', "Plan '{$plan->name}' created.");
    }

    public function update(Request $request, AdminPlan $plan, AdminAuditService $audit): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:255'],
            'price_label' => ['nullable', 'string', 'max:64'],
            'duration_days' => ['nullable', 'integer', 'min:1', 'max:3650'],
            'max_players' => ['required', 'integer', 'min:1', 'max:1000000'],
            'coin_quota' => ['required', 'integer', 'min:0', 'max:1000000000'],
            'allowed_game_slugs' => ['nullable', 'array'],
            'allowed_game_slugs.*' => ['string', 'max:64'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $before = $plan->toArray();
        $plan->forceFill([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'price_label' => $validated['price_label'] ?? null,
            'duration_days' => ! empty($validated['duration_days']) ? (int) $validated['duration_days'] : null,
            'max_players' => (int) $validated['max_players'],
            'coin_quota' => (int) $validated['coin_quota'],
            'allowed_game_slugs' => array_values($validated['allowed_game_slugs'] ?? []),
            'is_active' => $request->boolean('is_active', true),
        ])->save();

        $audit->log(OperatorContext::current(), 'plan.update', AdminPlan::class, $plan->id, $before, $plan->fresh()->toArray(), $request);

        return back()->with('success', "Plan '{$plan->name}' updated.");
    }
}
