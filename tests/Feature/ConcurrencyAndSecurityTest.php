<?php

namespace Tests\Feature;

use App\Modules\Games\Models\Game;
use App\Modules\Games\Services\RoundEngineService;
use App\Modules\Wallet\Exceptions\InsufficientBalanceException;
use App\Modules\Wallet\Models\CoinTransaction;
use App\Modules\Wallet\Services\WalletService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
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

    public function test_sequential_and_duplicate_wallet_debits_never_allow_negative_balance(): void
    {
        $guest = $this->postJson('/api/v1/auth/guest', ['device_id' => 'sec-' . Str::uuid()])->assertCreated();
        $user = \App\Models\User::query()->findOrFail($guest->json('user.id'));

        $walletService = app(WalletService::class);

        // Debit 300 once
        $tx1 = $walletService->debit($user, CoinTransaction::TYPE_GAME_ENTRY, 300, 'idem-key-alpha');
        $this->assertEquals(200, $tx1->balance_after);

        // Retry same idempotency key returns original tx with balance_after=200
        $txDup = $walletService->debit($user, CoinTransaction::TYPE_GAME_ENTRY, 300, 'idem-key-alpha');
        $this->assertEquals($tx1->id, $txDup->id);
        $this->assertEquals(200, $user->wallet()->first()->balance);

        // Attempt to debit 250 (> 200 remaining) must throw InsufficientBalanceException
        $this->expectException(InsufficientBalanceException::class);
        $walletService->debit($user, CoinTransaction::TYPE_GAME_ENTRY, 250, 'idem-key-beta');
    }

    public function test_suspended_user_is_blocked_from_predictions_and_me(): void
    {
        $guest = $this->postJson('/api/v1/auth/guest', ['device_id' => 'susp-' . Str::uuid()])->assertCreated();
        $token = $guest->json('token');
        $user = \App\Models\User::query()->findOrFail($guest->json('user.id'));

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
