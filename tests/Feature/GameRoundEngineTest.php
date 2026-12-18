<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Admin\Models\AdminPlan;
use App\Modules\Admin\Models\AdminRole;
use App\Modules\Admin\Models\AdminUser;
use App\Modules\Auth\Services\PhoneAuthService;
use App\Modules\Games\Contracts\ResultGeneratorInterface;
use App\Modules\Games\Models\Game;
use App\Modules\Games\Models\GameOption;
use App\Modules\Games\Models\GameResult;
use App\Modules\Games\Models\GameRound;
use App\Modules\Games\Services\RoundEngineService;
use App\Modules\Wallet\Models\CoinTransaction;
use App\Modules\Wallet\Services\WalletService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class GameRoundEngineTest extends TestCase
{
    use RefreshDatabase;

    protected AdminUser $partnerAdmin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        $role = AdminRole::query()->where('slug', AdminRole::TENANT_ADMIN)->firstOrFail();
        $plan = AdminPlan::query()->where('slug', 'royal_franchise')->firstOrFail();
        $this->partnerAdmin = AdminUser::query()->create([
            'name' => 'Round Admin',
            'email' => 'round-adm@luckyplay.test',
            'password' => Hash::make('pass-12345'),
            'admin_role_id' => $role->id,
            'admin_plan_id' => $plan->id,
            'plan_started_at' => now(),
            'plan_expires_at' => now()->addDays(30),
            'plan_status' => 'active',
            'coin_pool_balance' => 100000,
            'is_active' => true,
        ]);
    }

    /**
     * @return array{user: User, token: string}
     */
    private function createFundedPlayer(int $coins = 500): array
    {
        $auth = app(PhoneAuthService::class)->register(
            fullName: 'Round Player',
            rawPhone: (string) random_int(9000000000, 9999999999),
            pin: '123456',
            referralCode: $this->partnerAdmin->referral_code,
        );
        $currentBalance = (int) ($auth['user']->wallet()->first()?->balance ?? 0);
        if ($coins > $currentBalance) {
            app(WalletService::class)->credit($auth['user'], CoinTransaction::TYPE_ADMIN_ADJUSTMENT, $coins - $currentBalance, 'init-'.Str::uuid(), 'Test allocation');
        }

        return $auth;
    }

    public function test_all_four_games_work_and_fifth_is_coming_soon(): void
    {
        $res = $this->getJson('/api/v1/games')->assertOk();
        $games = collect($res->json('games'));

        $this->assertCount(5, $games);
        $comingSoon = $games->firstWhere('slug', 'coming_soon');
        $this->assertTrue($comingSoon['is_coming_soon']);
        $this->assertFalse($comingSoon['is_enabled']);

        $token = $this->createFundedPlayer(500)['token'];

        foreach (['color_prediction', 'lion_vs_elephant', 'lucky_wheel', 'lucky_number'] as $slug) {
            $roundRes = $this->withToken($token)->getJson("/api/v1/games/{$slug}/current-round")->assertOk();
            $this->assertNotEmpty($roundRes->json('game.logo_url'));
            $optionId = $roundRes->json('game.options.0.id');

            $this->withToken($token)->postJson("/api/v1/games/{$slug}/predict", [
                'option_id' => $optionId,
                'coins' => 50,
                'idempotency_key' => "play-{$slug}-".Str::uuid(),
            ])->assertCreated();
        }
    }

    public function test_web_game_shows_game_art_and_recent_results_without_round_number(): void
    {
        $user = $this->createFundedPlayer(500)['user'];
        $game = Game::query()->where('slug', 'lucky_wheel')->firstOrFail();
        $roundEngine = app(RoundEngineService::class);
        $round = $roundEngine->ensureOpenRound($game);

        $this->travel(61)->seconds();
        $roundEngine->lockAndPublishRound($round);

        $response = $this->actingAs($user, 'web')
            ->withCookie('luckyplay_age_verified', '1')
            ->get('/play/lucky_wheel')
            ->assertOk()
            ->assertSee('images/games/lucky_wheel.png')
            ->assertDontSee('Last result')
            ->assertSee('Recent Results')
            ->assertSee('data-round-id="'.$round->id.'"', false)
            ->assertDontSee('text-slate-500 mb-1', false);

        $this->assertStringNotContainsString('Recent Round Results', $response->getContent());
    }

    public function test_late_predictions_after_60s_lock_are_rejected(): void
    {
        $token = $this->createFundedPlayer(500)['token'];

        $game = Game::query()->where('slug', 'color_prediction')->firstOrFail();
        $option = $game->activeOptions()->firstOrFail();
        app(RoundEngineService::class)->ensureOpenRound($game);

        $this->travel(61)->seconds();

        $this->withToken($token)->postJson('/api/v1/games/color_prediction/predict', [
            'option_id' => $option->id,
            'coins' => 50,
            'idempotency_key' => 'late-'.Str::uuid(),
        ])->assertStatus(422)->assertJsonPath('error_code', 'ROUND_LOCKED');
    }

    public function test_players_receive_same_official_result_and_winners_are_settled_once(): void
    {
        $p1 = $this->createFundedPlayer(500);
        $p2 = $this->createFundedPlayer(500);

        $game = Game::query()->where('slug', 'color_prediction')->firstOrFail();
        $red = GameOption::query()->where('game_id', $game->id)->where('option_key', 'red')->firstOrFail();
        $green = GameOption::query()->where('game_id', $game->id)->where('option_key', 'green')->firstOrFail();

        $this->app->bind(ResultGeneratorInterface::class, fn () => new class($red) implements ResultGeneratorInterface
        {
            public function __construct(private GameOption $opt) {}

            public function generate(GameRound $round): array
            {
                return [
                    'option' => $this->opt,
                    'rng_proof_hash' => hash('sha256', 'test-proof-'.$round->id),
                    'is_test_override' => true,
                    'payload' => [
                        'option_id' => $this->opt->id,
                        'option_key' => $this->opt->option_key,
                        'label' => $this->opt->label,
                        'color_hex' => $this->opt->color_hex,
                        'multiplier' => $this->opt->multiplierDecimal(),
                    ],
                ];
            }
        });

        $engine = app(RoundEngineService::class);
        $round = $engine->ensureOpenRound($game);

        $this->app['auth']->forgetGuards();
        $this->withToken($p1['token'])->postJson('/api/v1/games/color_prediction/predict', [
            'option_id' => $red->id,
            'coins' => 100,
            'idempotency_key' => 'p1-red-key-001',
        ])->assertCreated();

        $this->app['auth']->forgetGuards();
        $this->withToken($p2['token'])->postJson('/api/v1/games/color_prediction/predict', [
            'option_id' => $green->id,
            'coins' => 100,
            'idempotency_key' => 'p2-green-key-001',
        ])->assertCreated();

        $this->travel(61)->seconds();
        $published = $engine->lockAndPublishRound($round);
        $this->assertEquals(GameRound::STATUS_PUBLISHED, $published->status);

        $engine->settlePublishedRound($published);

        $this->app['auth']->forgetGuards();
        $p1Me = $this->withToken($p1['token'])->getJson('/api/v1/me')->assertOk();
        $this->app['auth']->forgetGuards();
        $p2Me = $this->withToken($p2['token'])->getJson('/api/v1/me')->assertOk();

        $this->assertEquals(600, $p1Me->json('user.wallet_balance'));
        $this->assertEquals(400, $p2Me->json('user.wallet_balance'));

        $result = GameResult::query()->where('round_id', $round->id)->firstOrFail();
        $this->expectException(\LogicException::class);
        $result->game_option_id = $green->id;
        $result->save();
    }

    public function test_cancelled_round_refunds_entries_and_cache_flush_recovers_from_db(): void
    {
        $token = $this->createFundedPlayer(500)['token'];

        $game = Game::query()->where('slug', 'lucky_number')->firstOrFail();
        $opt = $game->activeOptions()->firstOrFail();
        $engine = app(RoundEngineService::class);
        $round = $engine->ensureOpenRound($game);

        $this->withToken($token)->postJson('/api/v1/games/lucky_number/predict', [
            'option_id' => $opt->id,
            'coins' => 150,
            'idempotency_key' => 'cancel-pred-1',
        ])->assertCreated()->assertJsonPath('wallet_balance', 350);

        $engine->cancelRound($round, 'Maintenance window');

        $me = $this->withToken($token)->getJson('/api/v1/me')->assertOk();
        $this->assertEquals(500, $me->json('user.wallet_balance'));

        Cache::flush();
        $gamesRes = $this->getJson('/api/v1/games')->assertOk()->assertJsonCount(5, 'games');
        $this->assertIsInt($gamesRes->json('games.0.current_round.remaining_seconds'));

        $currentRoundRes = $this->getJson('/api/v1/games/color_prediction/current-round')->assertOk();
        $this->assertIsInt($currentRoundRes->json('round.remaining_seconds'));

        $this->artisan('luckyplay:reconcile-wallets')->assertExitCode(0);
    }

    public function test_single_server_mode_auto_settles_expired_rounds_without_daemon_or_reverb(): void
    {
        config(['broadcasting.default' => 'null']);
        $configRes = $this->getJson('/api/v1/app/config')->assertOk();
        $configRes->assertJsonPath('reverb.enabled', false);

        $auth = $this->createFundedPlayer(500);
        $token = $auth['token'];
        $user = $auth['user'];

        $game = Game::query()->where('slug', 'color_prediction')->firstOrFail();
        $red = GameOption::query()->where('game_id', $game->id)->where('option_key', 'red')->firstOrFail();

        $this->app->bind(ResultGeneratorInterface::class, fn () => new class($red) implements ResultGeneratorInterface
        {
            public function __construct(private GameOption $opt) {}

            public function generate(GameRound $round): array
            {
                return [
                    'option' => $this->opt,
                    'rng_proof_hash' => hash('sha256', 'single-server-proof-'.$round->id),
                    'is_test_override' => true,
                    'payload' => [
                        'option_id' => $this->opt->id,
                        'option_key' => $this->opt->option_key,
                        'label' => $this->opt->label,
                        'color_hex' => $this->opt->color_hex,
                        'multiplier' => $this->opt->multiplierDecimal(),
                    ],
                ];
            }
        });

        $round = app(RoundEngineService::class)->ensureOpenRound($game);

        $this->withToken($token)->postJson('/api/v1/games/color_prediction/predict', [
            'option_id' => $red->id,
            'coins' => 100,
            'idempotency_key' => 'single-srv-pred-1',
        ])->assertCreated()->assertJsonPath('wallet_balance', 400);

        $this->travel(61)->seconds();

        $meRes = $this->withToken($token)->getJson('/api/v1/me')->assertOk();
        $this->assertEquals(600, $meRes->json('user.wallet_balance'));
        $this->assertEquals(GameRound::STATUS_PUBLISHED, $round->fresh()->status);

        $this->flushHeaders();
        $this->app['auth']->forgetGuards();
        $stateRes = $this->actingAs($user, 'web')
            ->withCookie('luckyplay_age_verified', '1')
            ->get('/play/color_prediction/state', ['Accept' => 'application/json'])
            ->assertOk();
        $stateRes->assertJsonPath('wallet_balance', 600);
        $stateRes->assertJsonPath('round.status', GameRound::STATUS_OPEN);
        $this->assertNotEquals($round->id, $stateRes->json('round.id'));
    }
}
