<?php

namespace Tests\Feature;

use App\Modules\Games\Models\Game;
use App\Modules\Games\Services\RoundEngineService;
use App\Modules\Wallet\Models\CoinTransaction;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class WalletAndIdempotencyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_duplicate_prediction_idempotency_key_does_not_double_charge(): void
    {
        $guest = $this->postJson('/api/v1/auth/guest', ['device_id' => 'dev-' . Str::uuid()])->assertCreated();
        $token = $guest->json('token');

        $game = Game::query()->where('slug', 'lion_vs_elephant')->firstOrFail();
        $option = $game->activeOptions()->firstOrFail();
        app(RoundEngineService::class)->ensureOpenRound($game);

        $key = 'idem-' . Str::uuid();

        $first = $this->withToken($token)->postJson('/api/v1/games/lion_vs_elephant/predict', [
            'option_id' => $option->id,
            'coins' => 200,
            'idempotency_key' => $key,
        ]);
        $first->assertCreated()->assertJsonPath('wallet_balance', 300);

        // Retry with same idempotency key must not deduct another 200
        $second = $this->withToken($token)->postJson('/api/v1/games/lion_vs_elephant/predict', [
            'option_id' => $option->id,
            'coins' => 200,
            'idempotency_key' => $key,
        ]);
        $second->assertCreated()->assertJsonPath('wallet_balance', 300);
        $this->assertEquals($first->json('prediction.id'), $second->json('prediction.id'));
    }

    public function test_insufficient_guest_balance_triggers_registration_required_code(): void
    {
        $guest = $this->postJson('/api/v1/auth/guest', ['device_id' => 'dev-' . Str::uuid()])->assertCreated();
        $token = $guest->json('token');

        $game = Game::query()->where('slug', 'color_prediction')->firstOrFail();
        $option = $game->activeOptions()->firstOrFail();
        app(RoundEngineService::class)->ensureOpenRound($game);

        // Spend 500 coins (max allowed per entry)
        $this->withToken($token)->postJson('/api/v1/games/color_prediction/predict', [
            'option_id' => $option->id,
            'coins' => 500,
            'idempotency_key' => 'spend-all-500',
        ])->assertCreated()->assertJsonPath('wallet_balance', 0);

        // Next prediction triggers GUEST_REGISTRATION_REQUIRED
        $this->withToken($token)->postJson('/api/v1/games/color_prediction/predict', [
            'option_id' => $option->id,
            'coins' => 10,
            'idempotency_key' => 'need-more-coins',
        ])->assertStatus(422)
            ->assertJsonPath('error_code', 'GUEST_REGISTRATION_REQUIRED')
            ->assertJsonPath('is_guest', true);
    }

    public function test_wallet_ledger_is_immutable_and_reconciles(): void
    {
        $this->postJson('/api/v1/auth/guest', ['device_id' => 'dev-' . Str::uuid()])->assertCreated();

        $this->artisan('luckyplay:reconcile-wallets')->assertExitCode(0);

        $tx = CoinTransaction::query()->firstOrFail();
        $this->expectException(\LogicException::class);
        $tx->amount = 999999;
        $tx->save();
    }

    public function test_daily_reward_claimed_once_per_ist_day(): void
    {
        $guest = $this->postJson('/api/v1/auth/guest', ['device_id' => 'dev-' . Str::uuid()])->assertCreated();
        $token = $guest->json('token');

        $this->withToken($token)->postJson('/api/v1/wallet/daily-reward')
            ->assertOk()
            ->assertJsonPath('coins_awarded', 100)
            ->assertJsonPath('wallet_balance', 600);

        $this->withToken($token)->postJson('/api/v1/wallet/daily-reward')
            ->assertStatus(409);
    }
}
