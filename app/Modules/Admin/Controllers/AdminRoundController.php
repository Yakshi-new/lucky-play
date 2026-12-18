<?php

namespace App\Modules\Admin\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Admin\Services\AdminAuditService;
use App\Modules\Admin\Support\OperatorContext;
use App\Modules\Games\Models\GameRound;
use App\Modules\Games\Services\RoundEngineService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminRoundController extends Controller
{
    public function index(Request $request, RoundEngineService $engine): View
    {
        $engine->tickAllGames();

        $gameId = $request->query('game_id');
        $status = $request->query('status');

        $liveRounds = GameRound::query()
            ->with(['game'])
            ->whereIn('status', [GameRound::STATUS_OPEN, GameRound::STATUS_LOCKED])
            ->orderBy('locks_at')
            ->get();

        $rounds = GameRound::query()
            ->with(['game', 'result'])
            ->when($gameId, fn ($q) => $q->where('game_id', $gameId))
            ->when($status, fn ($q) => $q->where('status', $status))
            ->latest('id')
            ->paginate(30)
            ->withQueryString();

        return view('admin.rounds.index', compact('liveRounds', 'rounds', 'gameId', 'status'));
    }

    public function cancel(Request $request, GameRound $round, RoundEngineService $engine, AdminAuditService $audit): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:3', 'max:255'],
        ]);

        if ($round->status === GameRound::STATUS_PUBLISHED) {
            return back()->withErrors(['round' => 'Published results cannot be cancelled or altered.']);
        }

        $before = ['status' => $round->status];
        $cancelled = $engine->cancelRound($round, $validated['reason']);

        $audit->log(
            OperatorContext::current(),
            'round.cancel',
            GameRound::class,
            $round->id,
            $before,
            ['status' => $cancelled->status, 'reason' => $validated['reason']],
            $request
        );

        return back()->with('success', "Round #{$round->round_number} cancelled and all entries refunded.");
    }
}
