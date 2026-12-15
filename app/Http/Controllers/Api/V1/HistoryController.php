<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Modules\Games\Models\GamePrediction;
use App\Modules\Games\Models\GameRound;
use App\Modules\Games\Services\GameCacheService;
use App\Modules\Games\Services\RoundEngineService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HistoryController extends Controller
{
    public function predictions(Request $request, RoundEngineService $roundEngineService): JsonResponse
    {
        $roundEngineService->tickExpiredRoundsIfNeeded();
        $gameSlug = $request->query('game');
        $status = $request->query('status');

        $predictions = GamePrediction::query()
            ->with(['round.game', 'round.result', 'option'])
            ->where('user_id', $request->user()->id)
            ->when($gameSlug, fn ($q) => $q->whereHas('round.game', fn ($gq) => $gq->where('slug', $gameSlug)))
            ->when($status, fn ($q) => $q->where('status', $status))
            ->latest('id')
            ->paginate(20);

        $predictions->getCollection()->transform(fn (GamePrediction $p) => [
            'id' => $p->id,
            'game_slug' => $p->round?->game?->slug,
            'game_name' => $p->round?->game?->name,
            'round_number' => $p->round?->round_number,
            'selected_option' => $p->option?->label,
            'selected_color' => $p->option?->color_hex,
            'winning_result' => $p->round?->result?->result_payload,
            'coins_staked' => $p->coins_staked,
            'potential_reward' => $p->potential_reward,
            'coins_won' => $p->coins_won,
            'status' => $p->status,
            'created_at_utc' => $p->created_at?->toIso8601ZuluString(),
            'created_at_ist' => $p->created_at?->setTimezone('Asia/Kolkata')->format('d M Y, h:i A'),
        ]);

        return response()->json(['predictions' => $predictions]);
    }

    public function allResults(Request $request, RoundEngineService $roundEngineService): JsonResponse
    {
        $roundEngineService->tickExpiredRoundsIfNeeded();
        $gameSlug = $request->query('game');

        $rounds = GameRound::query()
            ->with(['game', 'result'])
            ->where('status', GameRound::STATUS_PUBLISHED)
            ->when($gameSlug, fn ($q) => $q->whereHas('game', fn ($gq) => $gq->where('slug', $gameSlug)))
            ->latest('published_at')
            ->paginate(25);

        $rounds->getCollection()->transform(fn (GameRound $r) => [
            'round_id' => $r->id,
            'round_number' => $r->round_number,
            'game_slug' => $r->game?->slug,
            'game_name' => $r->game?->name,
            'result' => $r->result?->result_payload,
            'rng_proof_hash' => $r->result?->rng_proof_hash,
            'published_at_utc' => $r->published_at?->toIso8601ZuluString(),
            'published_at_ist' => $r->published_at?->setTimezone('Asia/Kolkata')->format('d M Y, h:i:s A'),
        ]);

        return response()->json(['results' => $rounds]);
    }

    public function leaderboard(GameCacheService $cacheService, RoundEngineService $roundEngineService): JsonResponse
    {
        $roundEngineService->tickExpiredRoundsIfNeeded();
        $leaders = $cacheService->getLeaderboard(50)->values()->map(function ($wallet, int $index) {
            return [
                'rank' => $index + 1,
                'player_name' => $wallet->user?->profile?->full_name ?? $wallet->user?->name ?? 'Player',
                'account_type' => $wallet->user?->account_type,
                'balance' => (int) $wallet->balance,
                'total_wins' => (int) ($wallet->user?->profile?->total_wins ?? 0),
                'total_games_played' => (int) ($wallet->user?->profile?->total_games_played ?? 0),
            ];
        });

        return response()->json(['leaderboard' => $leaders]);
    }
}
