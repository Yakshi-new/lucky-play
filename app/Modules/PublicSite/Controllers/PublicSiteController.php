<?php

namespace App\Modules\PublicSite\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Admin\Services\ReferralService;
use App\Modules\Games\Models\Game;
use App\Modules\Games\Models\GamePrediction;
use App\Modules\Games\Services\GameCacheService;
use App\Modules\Games\Services\RoundEngineService;
use App\Modules\Wallet\Services\DailyRewardService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class PublicSiteController extends Controller
{
    public function home(
        GameCacheService $cacheService,
        RoundEngineService $roundEngineService,
        DailyRewardService $dailyRewardService,
    ): View {
        $roundEngineService->tickExpiredRoundsIfNeeded();
        $games = $cacheService->getGamesCatalog();
        $featuredGames = $games
            ->filter(fn (Game $game): bool => $game->slug !== 'coming_soon')
            ->values();

        $recentResults = $cacheService->getRecentOfficialResults(8);

        $player = null;
        $dailyReward = null;
        $recentPredictions = collect();
        $playerStats = null;

        if (Auth::guard('web')->check()) {
            $player = Auth::guard('web')->user()->load(['wallet:id,user_id,balance', 'profile:id,user_id,full_name,total_games_played,total_wins']);
            $dailyReward = $dailyRewardService->status($player);
            $recentPredictions = GamePrediction::query()
                ->select(['id', 'round_id', 'user_id', 'game_option_id', 'coins_staked', 'coins_won', 'status', 'created_at'])
                ->with([
                    'round:id,game_id,round_number',
                    'round.game:id,slug,name',
                    'round.result:id,round_id,result_payload',
                    'option:id,label,color_hex',
                ])
                ->where('user_id', $player->id)
                ->latest('id')
                ->limit(6)
                ->get();

            $gamesPlayed = (int) ($player->profile?->total_games_played ?? 0);
            $totalWins = (int) ($player->profile?->total_wins ?? 0);
            $playerStats = [
                'total_games_played' => $gamesPlayed,
                'total_wins' => $totalWins,
                'win_percentage' => $gamesPlayed > 0 ? round(($totalWins / $gamesPlayed) * 100, 1) : null,
            ];
        }

        return view('public.home', compact(
            'games',
            'featuredGames',
            'recentResults',
            'player',
            'dailyReward',
            'recentPredictions',
            'playerStats',
        ));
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

    public function referralLanding(string $code, Request $request, ReferralService $referralService): View
    {
        $target = $referralService->findActiveLandingTarget($code);
        abort_if(! $target, 404, 'Referral link is invalid or expired.');

        session(['pending_referral_code' => $target['referral_code']]);

        return view('public.referral', [
            'admin' => $target['admin'],
            'referrer' => $target['referrer'],
            'referralType' => $target['type'],
            'referralCode' => $target['referral_code'],
            'displayName' => $target['display_name'],
        ]);
    }
}
