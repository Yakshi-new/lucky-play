<?php

namespace App\Modules\PublicSite\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Games\Models\GameRound;
use App\Modules\Games\Services\GameCacheService;
use App\Modules\Games\Services\RoundEngineService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicSiteController extends Controller
{
    public function home(GameCacheService $cacheService, RoundEngineService $roundEngineService): View
    {
        $roundEngineService->tickExpiredRoundsIfNeeded();
        $games = $cacheService->getGamesCatalog();
        $recentResults = GameRound::query()
            ->with(['game', 'result'])
            ->where('status', GameRound::STATUS_PUBLISHED)
            ->latest('published_at')
            ->limit(8)
            ->get();

        return view('public.home', compact('games', 'recentResults'));
    }

    public function about(): View
    {
        return view('public.about');
    }

    public function games(GameCacheService $cacheService): View
    {
        $games = $cacheService->getGamesCatalog();

        return view('public.games', compact('games'));
    }

    public function howToPlay(): View
    {
        return view('public.how_to_play');
    }

    public function leaderboard(GameCacheService $cacheService, RoundEngineService $roundEngineService): View
    {
        $roundEngineService->tickExpiredRoundsIfNeeded();
        $leaders = $cacheService->getLeaderboard(50);

        return view('public.leaderboard', compact('leaders'));
    }

    public function faqs(): View
    {
        return view('public.faqs');
    }

    public function contact(): View
    {
        return view('public.contact');
    }

    public function submitContact(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255'],
            'message' => ['required', 'string', 'min:10', 'max:2000'],
        ]);

        return back()->with('success', 'Thank you for contacting LuckyPlay Support! We will respond by email shortly.');
    }

    public function privacy(): View
    {
        return view('public.privacy');
    }

    public function terms(): View
    {
        return view('public.terms');
    }
}
