<?php

namespace App\Modules\Admin\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Admin\Models\AdminActivityLog;
use App\Modules\Admin\Models\SuperAdminActivityLog;
use App\Modules\Admin\Support\OperatorContext;
use App\Modules\Games\Models\Game;
use App\Modules\Wallet\Models\CoinTransaction;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdminReportController extends Controller
{
    public function index(): View
    {
        $admin = OperatorContext::current();
        $isSuper = OperatorContext::isSuperUser();

        $userBase = User::query()->when(! $isSuper, fn ($q) => $q->where('admin_user_id', $admin->id));
        $totalGuests = (clone $userBase)->where('account_type', 'guest')->count();
        $convertedGuests = (clone $userBase)->whereNotNull('guest_converted_at')->count();
        $totalRegistered = (clone $userBase)->where('account_type', 'registered')->count();

        $dailyRegistrations = (clone $userBase)
            ->select(DB::raw('DATE(created_at) as day'), DB::raw('COUNT(*) as total'))
            ->where('created_at', '>=', now()->subDays(14))
            ->groupBy('day')
            ->orderByDesc('day')
            ->get();

        $gameParticipation = $isSuper
            ? Game::query()
                ->leftJoin('game_rounds', 'games.id', '=', 'game_rounds.game_id')
                ->select(
                    'games.id',
                    'games.name',
                    'games.slug',
                    DB::raw('COALESCE(SUM(game_rounds.total_predictions), 0) as predictions_count'),
                    DB::raw('COALESCE(SUM(game_rounds.total_coins_staked), 0) as coins_staked'),
                    DB::raw('COALESCE(SUM(game_rounds.total_coins_rewarded), 0) as coins_rewarded')
                )
                ->groupBy('games.id', 'games.name', 'games.slug')
                ->get()
            : Game::query()
                ->leftJoin('game_rounds', 'games.id', '=', 'game_rounds.game_id')
                ->leftJoin('game_predictions', 'game_rounds.id', '=', 'game_predictions.round_id')
                ->leftJoin('users', function ($join) use ($admin): void {
                    $join->on('game_predictions.user_id', '=', 'users.id')
                        ->where('users.admin_user_id', '=', $admin->id);
                })
                ->select(
                    'games.id',
                    'games.name',
                    'games.slug',
                    DB::raw('COUNT(CASE WHEN users.id IS NOT NULL THEN game_predictions.id END) as predictions_count'),
                    DB::raw('COALESCE(SUM(CASE WHEN users.id IS NOT NULL THEN game_predictions.coins_staked ELSE 0 END), 0) as coins_staked'),
                    DB::raw('COALESCE(SUM(CASE WHEN users.id IS NOT NULL THEN game_predictions.coins_won ELSE 0 END), 0) as coins_rewarded')
                )
                ->groupBy('games.id', 'games.name', 'games.slug')
                ->get();

        $coinBreakdown = CoinTransaction::query()
            ->when(! $isSuper, fn ($q) => $q->whereHas('user', fn ($u) => $u->where('admin_user_id', $admin->id)))
            ->select('type', DB::raw('COUNT(*) as tx_count'), DB::raw('SUM(amount) as net_coins'))
            ->groupBy('type')
            ->get();

        return view('admin.reports.index', compact(
            'totalGuests',
            'convertedGuests',
            'totalRegistered',
            'dailyRegistrations',
            'gameParticipation',
            'coinBreakdown',
            'isSuper'
        ));
    }

    public function auditLogs(): View
    {
        $superLogs = OperatorContext::isSuperUser()
            ? SuperAdminActivityLog::query()
                ->with('superAdmin:id,name,email')
                ->latest('id')
                ->limit(40)
                ->get()
            : collect();

        $logs = AdminActivityLog::query()
            ->with('admin:id,name,email')
            ->latest('id')
            ->paginate(40);

        return view('admin.audit.index', compact('logs', 'superLogs'));
    }
}
