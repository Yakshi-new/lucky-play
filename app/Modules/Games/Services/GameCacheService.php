<?php

namespace App\Modules\Games\Services;

use App\Models\User;
use App\Modules\Auth\Models\UserProfile;
use App\Modules\Games\Models\Game;
use App\Modules\Games\Models\GameOption;
use App\Modules\Games\Models\GameResult;
use App\Modules\Games\Models\GameRound;
use App\Modules\Wallet\Models\CoinWallet;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Throwable;

class GameCacheService
{
    public function getGamesCatalog(): Collection
    {
        $rows = $this->rememberSafe(
            'luckyplay:games:catalog:v2',
            (int) config('luckyplay.cache.games_ttl_seconds', 300),
            fn (): array => Game::query()
                ->with(['activeOptions'])
                ->orderBy('sort_order')
                ->get()
                ->toArray()
        );

        return collect($rows)->map(function (array $row): Game {
            $options = $row['active_options'] ?? [];
            unset($row['active_options']);
            if (isset($row['rules_json']) && is_array($row['rules_json'])) {
                $row['rules_json'] = json_encode($row['rules_json']);
            }

            $game = (new Game())->newFromBuilder($row);
            $game->setRelation('activeOptions', GameOption::hydrate($options));

            return $game;
        });
    }

    public function getLeaderboard(int $limit = 50): Collection
    {
        $rows = $this->rememberSafe(
            "luckyplay:leaderboard:top:v2:{$limit}",
            (int) config('luckyplay.cache.leaderboard_ttl_seconds', 60),
            fn (): array => CoinWallet::query()
                ->with(['user:id,uuid,name,account_type,status', 'user.profile:id,user_id,full_name,total_games_played,total_wins'])
                ->whereHas('user', fn ($q) => $q->where('status', 'active'))
                ->orderByDesc('balance')
                ->limit($limit)
                ->get()
                ->toArray()
        );

        return collect($rows)->map(function (array $row): CoinWallet {
            $userData = $row['user'] ?? null;
            unset($row['user']);

            $wallet = (new CoinWallet())->newFromBuilder($row);
            if (is_array($userData)) {
                $profileData = $userData['profile'] ?? null;
                unset($userData['profile']);
                $user = (new User())->newFromBuilder($userData);
                if (is_array($profileData)) {
                    $user->setRelation('profile', (new UserProfile())->newFromBuilder($profileData));
                }
                $wallet->setRelation('user', $user);
            }

            return $wallet;
        });
    }

    public function getActiveRound(Game $game): ?GameRound
    {
        $row = $this->rememberSafe(
            "luckyplay:game:{$game->slug}:active_round:v2",
            (int) config('luckyplay.cache.active_round_ttl_seconds', 55),
            fn (): ?array => GameRound::query()
                ->with(['result.winningOption'])
                ->where('game_id', $game->id)
                ->whereIn('status', [
                    GameRound::STATUS_OPEN,
                    GameRound::STATUS_LOCKED,
                    GameRound::STATUS_RESULT_GENERATED,
                ])
                ->latest('round_number')
                ->first()
                ?->toArray()
        );

        if (! is_array($row)) {
            return null;
        }

        $resultData = $row['result'] ?? null;
        unset($row['result']);

        $round = (new GameRound())->newFromBuilder($row);
        if (is_array($resultData)) {
            $optData = $resultData['winning_option'] ?? null;
            unset($resultData['winning_option']);
            if (isset($resultData['result_payload']) && is_array($resultData['result_payload'])) {
                $resultData['result_payload'] = json_encode($resultData['result_payload']);
            }
            $result = (new GameResult())->newFromBuilder($resultData);
            if (is_array($optData)) {
                $result->setRelation('winningOption', (new GameOption())->newFromBuilder($optData));
            }
            $round->setRelation('result', $result);
        }

        return $round;
    }

    public function invalidateGamesCatalog(): void
    {
        $this->forgetSafe('luckyplay:games:catalog:v2');
    }

    public function invalidateActiveRound(string $slug): void
    {
        $this->forgetSafe("luckyplay:game:{$slug}:active_round:v2");
    }

    public function invalidateLeaderboard(): void
    {
        $this->forgetSafe('luckyplay:leaderboard:top:v2:50');
        $this->forgetSafe('luckyplay:leaderboard:top:v2:20');
    }

    protected function rememberSafe(string $key, int $ttlSeconds, callable $callback): mixed
    {
        try {
            $value = Cache::remember($key, $ttlSeconds, $callback);
            if (is_object($value) && $value instanceof \__PHP_Incomplete_Class) {
                Cache::forget($key);

                return $callback();
            }

            return $value;
        } catch (Throwable) {
            return $callback();
        }
    }

    protected function forgetSafe(string $key): void
    {
        try {
            Cache::forget($key);
        } catch (Throwable) {
            // Non-fatal if cache store is unavailable
        }
    }
}
