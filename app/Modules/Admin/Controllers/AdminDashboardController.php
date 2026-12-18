<?php

namespace App\Modules\Admin\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Admin\Models\AdminPlan;
use App\Modules\Admin\Models\AdminUser;
use App\Modules\Admin\Support\OperatorContext;
use App\Modules\Games\Models\Game;
use App\Modules\Games\Models\GamePrediction;
use App\Modules\Games\Models\GameRound;
use App\Modules\Games\Services\GameCacheService;
use App\Modules\Games\Services\RoundEngineService;
use App\Modules\Wallet\Models\CoinWallet;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    public function index(RoundEngineService $roundEngineService, GameCacheService $cacheService): View
    {
        $roundEngineService->tickExpiredRoundsIfNeeded();
        $operator = OperatorContext::current();
        abort_if(! $operator, 403);
        if ($operator instanceof AdminUser) {
            $operator->load(['role', 'plan']);
        }
        $isSuper = OperatorContext::isSuperUser();
        $admin = $operator;

        $userBase = User::query()->when(! $isSuper, fn ($q) => $q->where('admin_user_id', $operator->id));

        $userCounts = (clone $userBase)
            ->selectRaw("COUNT(*) as total_users, SUM(CASE WHEN account_type = 'guest' THEN 1 ELSE 0 END) as guest_users, SUM(CASE WHEN account_type = 'registered' THEN 1 ELSE 0 END) as verified_users")
            ->first();

        $scopedUserIdsQuery = User::query()->select('id')->where('admin_user_id', $operator->id);

        $coinsInCirculation = $isSuper
            ? (int) CoinWallet::query()->sum('balance')
            : (int) CoinWallet::query()->whereIn('user_id', $scopedUserIdsQuery)->sum('balance');

        $activePlayers24h = GamePrediction::query()
            ->where('created_at', '>=', now()->subDay())
            ->when(! $isSuper, fn ($q) => $q->whereIn('user_id', $scopedUserIdsQuery))
            ->distinct('user_id')
            ->count('user_id');

        $totalParticipation = GamePrediction::query()
            ->when(! $isSuper, fn ($q) => $q->whereIn('user_id', $scopedUserIdsQuery))
            ->count();

        $stats = [
            'total_users' => (int) ($userCounts?->total_users ?? 0),
            'guest_users' => (int) ($userCounts?->guest_users ?? 0),
            'verified_users' => (int) ($userCounts?->verified_users ?? 0),
            'active_players_24h' => $activePlayers24h,
            'available_games' => Game::query()->where('is_enabled', true)->where('is_coming_soon', false)->count(),
            'active_rounds' => GameRound::query()->whereIn('status', [GameRound::STATUS_OPEN, GameRound::STATUS_LOCKED])->count(),
            'coins_in_circulation' => $coinsInCirculation,
            'total_participation' => $totalParticipation,
            'total_admins' => $isSuper ? AdminUser::query()->count() : 1,
            'active_plans' => $isSuper ? AdminPlan::query()->where('is_active', true)->count() : 1,
        ];

        $recentResults = $cacheService->getRecentOfficialResults(10);

        $liveRounds = GameRound::query()
            ->select(['id', 'game_id', 'round_number', 'status', 'locks_at', 'total_predictions', 'total_coins_staked'])
            ->with('game:id,slug,name')
            ->whereIn('status', [GameRound::STATUS_OPEN, GameRound::STATUS_LOCKED])
            ->orderBy('locks_at')
            ->get();

        return view('admin.dashboard', compact('stats', 'recentResults', 'liveRounds', 'admin', 'isSuper'));
    }
}
