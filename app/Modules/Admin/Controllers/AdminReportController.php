<?php

namespace App\Modules\Admin\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Admin\Models\AdminActivityLog;
use App\Modules\Games\Models\Game;
use App\Modules\Games\Models\GamePrediction;
use App\Modules\Wallet\Models\CoinTransaction;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdminReportController extends Controller
{
    public function index(): View
    {
        $totalGuests = User::query()->where('account_type', 'guest')->count();
        $convertedGuests = User::query()->whereNotNull('guest_converted_at')->count();
        $totalRegistered = User::query()->where('account_type', 'registered')->count();

        $dailyRegistrations = User::query()
            ->select(DB::raw('DATE(created_at) as day'), DB::raw('COUNT(*) as total'))
            ->where('created_at', '>=', now()->subDays(14))
            ->groupBy('day')
            ->orderByDesc('day')
            ->get();

        $gameParticipation = Game::query()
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
            ->get();

        $coinBreakdown = CoinTransaction::query()
            ->select('type', DB::raw('COUNT(*) as tx_count'), DB::raw('SUM(amount) as net_coins'))
            ->groupBy('type')
            ->get();

        return view('admin.reports.index', compact(
            'totalGuests',
            'convertedGuests',
            'totalRegistered',
            'dailyRegistrations',
            'gameParticipation',
            'coinBreakdown'
        ));
    }

    public function auditLogs(): View
    {
        $logs = AdminActivityLog::query()
            ->with('admin:id,name,email')
            ->latest('id')
            ->paginate(40);

        return view('admin.audit.index', compact('logs'));
    }
}
