<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Games\Exceptions\RoundLockedException;
use App\Modules\Games\Models\Game;
use App\Modules\Games\Models\GameOption;
use App\Modules\Games\Models\GamePrediction;
use App\Modules\Games\Models\GameRound;
use App\Modules\Games\Services\GameCacheService;
use App\Modules\Games\Services\PredictionService;
use App\Modules\Games\Services\RoundEngineService;
use App\Modules\Wallet\Exceptions\InsufficientBalanceException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;

class GameController extends Controller
{
    public function index(Request $request, GameCacheService $cacheService, RoundEngineService $roundEngineService): JsonResponse
    {
        $roundEngineService->tickExpiredRoundsIfNeeded();
        $games = $cacheService->getGamesCatalog();
        $authUser = $this->resolveOptionalUser($request)?->loadMissing('admin.role', 'admin.plan');
        if ($authUser && $authUser->admin) {
            $games = $games->filter(fn (Game $g) => $g->is_coming_soon || $authUser->admin->allowsGame($g->slug))->values();
        }
        $baseHost = $request->getSchemeAndHttpHost();

        $payload = $games->map(function (Game $game) use ($cacheService, $roundEngineService, $baseHost) {
            $activeRound = null;
            if ($game->isPlayable()) {
                $activeRound = $cacheService->getActiveRound($game);
                if (! $activeRound || $activeRound->status !== GameRound::STATUS_OPEN || now()->gte($activeRound->locks_at)) {
                    $activeRound = $roundEngineService->ensureFreshOpenRound($game);
                }
            }

            return [
                'id' => $game->id,
                'slug' => $game->slug,
                'name' => $game->name,
                'description' => $game->description,
                'logo_url' => $baseHost.'/'.ltrim($game->logo_path ?: 'images/luckyplay_logo.png', '/'),
                'is_enabled' => $game->is_enabled,
                'is_coming_soon' => $game->is_coming_soon,
                'is_paused' => $game->is_paused,
                'round_duration_seconds' => $game->round_duration_seconds,
                'min_coins' => $game->min_coins,
                'max_coins' => $game->max_coins,
                'rules' => $game->rules_json,
                'options' => $game->activeOptions->map(fn (GameOption $opt) => [
                    'id' => $opt->id,
                    'option_key' => $opt->option_key,
                    'label' => $opt->label,
                    'color_hex' => $opt->color_hex,
                    'multiplier' => $opt->multiplierDecimal(),
                    'multiplier_bp' => $opt->multiplier_bp,
                ])->values(),
                'current_round' => $activeRound ? $this->formatRound($activeRound) : null,
            ];
        });

        return response()->json([
            'games' => $payload,
            'server_time_utc' => now()->toIso8601ZuluString(),
        ]);
    }

    public function currentRound(
        Request $request,
        string $slug,
        RoundEngineService $roundEngineService,
        GameCacheService $cacheService,
    ): JsonResponse {
        $game = $cacheService->getGamesCatalog()->firstWhere('slug', $slug)
            ?? Game::query()->with('activeOptions')->where('slug', $slug)->firstOrFail();

        $user = $this->resolveOptionalUser($request);
        if ($user && $user->admin_user_id) {
            $admin = $user->admin()->with(['role', 'plan'])->first();
            if (! $admin || ! $admin->isPlanActive()) {
                return response()->json([
                    'error_code' => 'PLAN_EXPIRED',
                    'message' => 'Your assigned Partner Admin\'s plan is currently expired or suspended.',
                ], 403);
            }
            if (! $admin->allowsGame($slug)) {
                return response()->json([
                    'error_code' => 'GAME_NOT_IN_PLAN',
                    'message' => 'This game is not enabled under your Partner Admin\'s plan.',
                ], 403);
            }
        }

        $round = $game->isPlayable()
            ? $roundEngineService->ensureFreshOpenRound($game)
            : null;

        $recentResults = GameRound::query()
            ->with('result.winningOption')
            ->where('game_id', $game->id)
            ->where('status', GameRound::STATUS_PUBLISHED)
            ->latest('round_number')
            ->limit(10)
            ->get()
            ->map(fn (GameRound $r) => [
                'round_id' => $r->id,
                'round_number' => $r->round_number,
                'result' => $r->result?->result_payload,
                'published_at_utc' => $r->published_at?->toIso8601ZuluString(),
                'published_at_ist' => $r->published_at?->setTimezone('Asia/Kolkata')->format('h:i A'),
            ]);

        $userPredictions = [];
        if ($user && $round) {
            $userPredictions = GamePrediction::query()
                ->with('option')
                ->where('round_id', $round->id)
                ->where('user_id', $user->id)
                ->latest('id')
                ->get()
                ->map(fn (GamePrediction $p) => [
                    'id' => $p->id,
                    'option_id' => $p->game_option_id,
                    'option_label' => $p->option?->label,
                    'color_hex' => $p->option?->color_hex,
                    'coins_staked' => $p->coins_staked,
                    'potential_reward' => $p->potential_reward,
                    'status' => $p->status,
                ]);
        }

        return response()->json([
            'game' => [
                'id' => $game->id,
                'slug' => $game->slug,
                'name' => $game->name,
                'logo_url' => $request->getSchemeAndHttpHost().'/'.ltrim($game->logo_path ?: 'images/luckyplay_logo.png', '/'),
                'min_coins' => $game->min_coins,
                'max_coins' => $game->max_coins,
                'round_duration_seconds' => $game->round_duration_seconds,
                'is_paused' => $game->is_paused,
                'is_enabled' => $game->is_enabled,
                'presets' => $game->rules_json['presets'] ?? [10, 50, 100, 250, 500],
                'options' => $game->activeOptions->map(fn (GameOption $opt) => [
                    'id' => $opt->id,
                    'option_key' => $opt->option_key,
                    'label' => $opt->label,
                    'color_hex' => $opt->color_hex,
                    'multiplier' => $opt->multiplierDecimal(),
                    'multiplier_bp' => $opt->multiplier_bp,
                ])->values(),
            ],
            'round' => $round ? $this->formatRound($round) : null,
            'my_predictions' => $userPredictions,
            'recent_results' => $recentResults,
            'server_time_utc' => now()->toIso8601ZuluString(),
        ]);
    }

    public function results(string $slug): JsonResponse
    {
        $game = Game::query()->where('slug', $slug)->firstOrFail();

        $rounds = GameRound::query()
            ->with('result')
            ->where('game_id', $game->id)
            ->where('status', GameRound::STATUS_PUBLISHED)
            ->latest('round_number')
            ->paginate(20);

        $rounds->getCollection()->transform(fn (GameRound $r) => [
            'round_id' => $r->id,
            'round_number' => $r->round_number,
            'result' => $r->result?->result_payload,
            'rng_proof_hash' => $r->result?->rng_proof_hash,
            'published_at_utc' => $r->published_at?->toIso8601ZuluString(),
            'published_at_ist' => $r->published_at?->setTimezone('Asia/Kolkata')->format('d M Y, h:i:s A'),
        ]);

        return response()->json([
            'game' => ['slug' => $game->slug, 'name' => $game->name],
            'results' => $rounds,
        ]);
    }

    public function predict(
        Request $request,
        string $slug,
        PredictionService $predictionService,
    ): JsonResponse {
        $validated = $request->validate([
            'option_id' => ['required', 'integer'],
            'coins' => ['required', 'integer', 'min:1'],
            'idempotency_key' => ['nullable', 'string', 'min:8', 'max:128'],
        ]);

        $idempotencyKey = (string) ($request->header('Idempotency-Key') ?? $validated['idempotency_key'] ?? '');
        if (trim($idempotencyKey) === '') {
            return response()->json([
                'message' => 'Idempotency-Key header or idempotency_key field is required.',
                'error_code' => 'IDEMPOTENCY_KEY_REQUIRED',
            ], 422);
        }

        try {
            $prediction = $predictionService->placePrediction(
                user: $request->user(),
                gameSlug: $slug,
                optionId: (int) $validated['option_id'],
                coinsStaked: (int) $validated['coins'],
                idempotencyKey: $idempotencyKey,
            );

            $walletBalance = $prediction->getAttribute('latest_wallet_balance');
            if ($walletBalance === null) {
                $walletBalance = (int) ($request->user()->wallet()->value('balance') ?? 0);
            }

            return response()->json([
                'message' => 'Prediction confirmed!',
                'prediction' => [
                    'id' => $prediction->id,
                    'round_id' => $prediction->round_id,
                    'round_number' => $prediction->round?->round_number,
                    'option_id' => $prediction->game_option_id,
                    'option_label' => $prediction->option?->label,
                    'coins_staked' => $prediction->coins_staked,
                    'potential_reward' => $prediction->potential_reward,
                    'status' => $prediction->status,
                ],
                'wallet_balance' => (int) $walletBalance,
            ], 201);
        } catch (InsufficientBalanceException $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'error_code' => $e->isGuest ? 'GUEST_REGISTRATION_REQUIRED' : 'INSUFFICIENT_BALANCE',
                'is_guest' => $e->isGuest,
                'current_balance' => $e->currentBalance,
                'required_amount' => $e->requiredAmount,
            ], 422);
        } catch (RoundLockedException $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'error_code' => 'ROUND_LOCKED',
            ], 422);
        }
    }

    protected function formatRound(GameRound $round): array
    {
        return [
            'id' => $round->id,
            'round_number' => $round->round_number,
            'status' => $round->status,
            'starts_at_utc' => $round->starts_at->toIso8601ZuluString(),
            'locks_at_utc' => $round->locks_at->toIso8601ZuluString(),
            'remaining_seconds' => max(0, (int) ceil(now()->diffInSeconds($round->locks_at, false))),
            'total_predictions' => $round->total_predictions,
            'total_coins_staked' => $round->total_coins_staked,
        ];
    }

    protected function resolveOptionalUser(Request $request): ?User
    {
        $user = $request->user('sanctum') ?? $request->user('web');
        if ($user instanceof User) {
            return $user;
        }
        $bearer = $request->bearerToken();
        if (! $bearer) {
            return null;
        }
        $token = PersonalAccessToken::findToken($bearer);

        return $token?->tokenable instanceof User ? $token->tokenable : null;
    }
}
