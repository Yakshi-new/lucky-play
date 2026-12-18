<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Admin\Models\AdminPlan;
use App\Modules\Admin\Models\AdminRole;
use App\Modules\Admin\Models\AdminUser;
use App\Modules\Auth\Services\PhoneAuthService;
use App\Modules\Games\Models\Game;
use App\Modules\Games\Services\RoundEngineService;
use App\Modules\Wallet\Exceptions\InsufficientBalanceException;
use App\Modules\Wallet\Models\CoinTransaction;
use App\Modules\Wallet\Services\WalletService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class ConcurrencyAndSecurityTest extends TestCase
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
            'name' => 'Test Admin '.Str::random(4),
            'email' => 'adm-'.Str::random(6).'@luckyplay.test',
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
            fullName: 'Sec Player',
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

    public function test_sequential_and_duplicate_wallet_debits_never_allow_negative_balance(): void
    {
        $auth = $this->createFundedPlayer(500);
        $user = $auth['user'];

        $walletService = app(WalletService::class);

        $tx1 = $walletService->debit($user, CoinTransaction::TYPE_GAME_ENTRY, 300, 'idem-key-alpha');
        $this->assertEquals(200, $tx1->balance_after);

        $txDup = $walletService->debit($user, CoinTransaction::TYPE_GAME_ENTRY, 300, 'idem-key-alpha');
        $this->assertEquals($tx1->id, $txDup->id);
        $this->assertEquals(200, $user->wallet()->first()->balance);

        $this->expectException(InsufficientBalanceException::class);
        $walletService->debit($user, CoinTransaction::TYPE_GAME_ENTRY, 250, 'idem-key-beta');
    }

    public function test_suspended_user_is_blocked_from_predictions_and_me(): void
    {
        $auth = $this->createFundedPlayer(500);
        $token = $auth['token'];
        $user = $auth['user'];

        $user->forceFill([
            'status' => 'suspended',
            'suspended_at' => now(),
            'suspended_reason' => 'Abuse test',
        ])->save();

        $this->withToken($token)->getJson('/api/v1/me')
            ->assertForbidden()
            ->assertJsonPath('error_code', 'ACCOUNT_SUSPENDED');

        $game = Game::query()->where('slug', 'color_prediction')->firstOrFail();
        app(RoundEngineService::class)->ensureOpenRound($game);

        $this->withToken($token)->postJson('/api/v1/games/color_prediction/predict', [
            'option_id' => $game->activeOptions()->first()->id,
            'coins' => 10,
            'idempotency_key' => 'blocked-user-key',
        ])->assertForbidden()->assertJsonPath('error_code', 'ACCOUNT_SUSPENDED');
    }
}
