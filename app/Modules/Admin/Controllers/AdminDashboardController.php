<?php

namespace App\Modules\Admin\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Games\Models\Game;
use App\Modules\Games\Models\GamePrediction;
use App\Modules\Games\Models\GameRound;
use App\Modules\Games\Services\RoundEngineService;
use App\Modules\Wallet\Models\CoinWallet;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    public function index(RoundEngineService $roundEngineService): View
    {
        $roundEngineService->tickExpiredRoundsIfNeeded();

        $stats = [
            'total_users' => User::query()->count(),
            'guest_users' => User::query()->where('account_type', 'guest')->count(),
            'verified_users' => User::query()->where('account_type', 'registered')->whereNotNull('email_verified_at')->count(),
            'active_players_24h' => GamePrediction::query()->where('created_at', '>=', now()->subDay())->distinct('user_id')->count('user_id'),
            'available_games' => Game::query()->where('is_enabled', true)->where('is_coming_soon', false)->count(),
            'active_rounds' => GameRound::query()->whereIn('status', [GameRound::STATUS_OPEN, GameRound::STATUS_LOCKED])->count(),
            'coins_in_circulation' => (int) CoinWallet::query()->sum('balance'),
            'total_participation' => GamePrediction::query()->count(),
        ];

        $recentResults = GameRound::query()
            ->with(['game', 'result'])
            ->where('status', GameRound::STATUS_PUBLISHED)
            ->latest('published_at')
            ->limit(10)
            ->get();

        $liveRounds = GameRound::query()
            ->with('game')
            ->whereIn('status', [GameRound::STATUS_OPEN, GameRound::STATUS_LOCKED])
            ->orderBy('locks_at')
            ->get();

        return view('admin.dashboard', compact('stats', 'recentResults', 'liveRounds'));
    }
}
