<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Admin\Models\AdminPlan;
use App\Modules\Admin\Models\AdminRole;
use App\Modules\Admin\Models\AdminUser;
use App\Modules\Auth\Services\PhoneAuthService;
use App\Modules\Games\Models\Game;
use App\Modules\Games\Services\RoundEngineService;
use App\Modules\Wallet\Models\CoinTransaction;
use App\Modules\Wallet\Services\WalletService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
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

    /**
     * @return array{user: User, token: string}
     */
    private function createFundedPlayer(int $coins = 500): array
    {
        $role = AdminRole::query()->where('slug', AdminRole::TENANT_ADMIN)->firstOrFail();
        $plan = AdminPlan::query()->where('slug', 'royal_franchise')->firstOrFail();
        $admin = AdminUser::query()->create([
            'name' => 'Wallet Admin '.Str::random(4),
            'email' => 'wadm-'.Str::random(6).'@luckyplay.test',
            'password' => Hash::make('pass-12345'),
            'admin_role_id' => $role->id,
            'admin_plan_id' => $plan->id,
            'plan_started_at' => now(),
            'plan_expires_at' => now()->addDays(30),
            'plan_status' => 'active',
            'coin_pool_balance' => 100000,
            'is_active' => true,
        ]);

        $auth = app(PhoneAuthService::class)->register(
            fullName: 'Wallet Player',
            rawPhone: (string) random_int(9000000000, 9999999999),
            pin: '123456',
            referralCode: $admin->referral_code,
        );

        $currentBalance = (int) ($auth['user']->wallet()->first()?->balance ?? 0);
        if ($coins > $currentBalance) {
            app(WalletService::class)->credit($auth['user'], CoinTransaction::TYPE_ADMIN_ADJUSTMENT, $coins - $currentBalance, 'init-'.Str::uuid(), 'Test allocation');
        }

        return $auth;
    }

    public function test_duplicate_prediction_idempotency_key_does_not_double_charge(): void
    {
        $auth = $this->createFundedPlayer(500);
        $token = $auth['token'];

        $game = Game::query()->where('slug', 'lion_vs_elephant')->firstOrFail();
        $option = $game->activeOptions()->firstOrFail();
        app(RoundEngineService::class)->ensureOpenRound($game);

        $key = 'idem-'.Str::uuid();

        $first = $this->withToken($token)->postJson('/api/v1/games/lion_vs_elephant/predict', [
            'option_id' => $option->id,
            'coins' => 200,
            'idempotency_key' => $key,
        ]);
        $first->assertCreated()->assertJsonPath('wallet_balance', 300);

        $second = $this->withToken($token)->postJson('/api/v1/games/lion_vs_elephant/predict', [
            'option_id' => $option->id,
            'coins' => 200,
            'idempotency_key' => $key,
        ]);
        $second->assertCreated()->assertJsonPath('wallet_balance', 300);
        $this->assertEquals($first->json('prediction.id'), $second->json('prediction.id'));
    }

    public function test_insufficient_balance_rejects_prediction_cleanly(): void
    {
        $auth = $this->createFundedPlayer(500);
        $token = $auth['token'];

        $game = Game::query()->where('slug', 'color_prediction')->firstOrFail();
        $option = $game->activeOptions()->firstOrFail();
        app(RoundEngineService::class)->ensureOpenRound($game);

        $this->withToken($token)->postJson('/api/v1/games/color_prediction/predict', [
            'option_id' => $option->id,
            'coins' => 500,
            'idempotency_key' => 'spend-all-500',
        ])->assertCreated()->assertJsonPath('wallet_balance', 0);

        $this->withToken($token)->postJson('/api/v1/games/color_prediction/predict', [
            'option_id' => $option->id,
            'coins' => 10,
            'idempotency_key' => 'need-more-coins',
        ])->assertStatus(422)
            ->assertJsonPath('error_code', 'INSUFFICIENT_BALANCE');
    }

    public function test_wallet_ledger_is_immutable_and_reconciles(): void
    {
        $this->createFundedPlayer(500);

        $this->artisan('luckyplay:reconcile-wallets')->assertExitCode(0);

        $tx = CoinTransaction::query()->firstOrFail();
        $this->expectException(\LogicException::class);
        $tx->amount = 999999;
        $tx->save();
    }

    public function test_daily_reward_claimed_once_per_ist_day(): void
    {
        $auth = $this->createFundedPlayer(500);
        $token = $auth['token'];

        $this->withToken($token)->postJson('/api/v1/wallet/daily-reward')
            ->assertOk()
            ->assertJsonPath('coins_awarded', 100)
            ->assertJsonPath('wallet_balance', 600);

        $this->withToken($token)->postJson('/api/v1/wallet/daily-reward')
            ->assertStatus(409);

        // Verify Account Credit Report & credits_only filter excludes negative game entry debits
        $game = Game::query()->where('slug', 'color_prediction')->firstOrFail();
        $option = $game->activeOptions()->firstOrFail();
        app(RoundEngineService::class)->ensureOpenRound($game);

        $this->withToken($token)->postJson('/api/v1/games/color_prediction/predict', [
            'option_id' => $option->id,
            'coins' => 50,
            'idempotency_key' => 'credit-filter-test-1',
        ])->assertCreated();

        $walletRes = $this->withToken($token)->getJson('/api/v1/wallet?credits_only=1')->assertOk();
        $walletRes->assertJsonPath('credit_report.total_amount', 600)
            ->assertJsonPath('credit_report.winning_amount', 0)
            ->assertJsonPath('credit_report.referral_amount', 0)
            ->assertJsonPath('credit_report.bonus_amount', 600);

        $txAmounts = collect($walletRes->json('transactions.data'))->pluck('amount');
        $this->assertTrue($txAmounts->every(fn ($amt) => (int) $amt > 0));
    }
}
