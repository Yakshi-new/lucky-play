<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Admin\Models\AdminPlan;
use App\Modules\Admin\Models\AdminRole;
use App\Modules\Admin\Models\AdminUser;
use App\Modules\Admin\Models\SuperAdmin;
use App\Modules\Auth\Mail\OtpVerificationMail;
use App\Modules\Auth\Services\PhoneAuthService;
use App\Modules\Games\Models\Game;
use App\Modules\Games\Services\RoundEngineService;
use App\Modules\Wallet\Models\CoinTransaction;
use App\Modules\Wallet\Models\CoinWallet;
use App\Modules\Wallet\Services\WalletService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

class MultiAdminAndPlanTest extends TestCase
{
    use RefreshDatabase;

    protected SuperAdmin $superUser;

    protected AdminUser $adminA;

    protected AdminUser $adminB;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        $tenantRole = AdminRole::query()->where('slug', AdminRole::TENANT_ADMIN)->firstOrFail();
        $starterPlan = AdminPlan::query()->where('slug', 'starter')->firstOrFail();
        $royalPlan = AdminPlan::query()->where('slug', 'royal_franchise')->firstOrFail();

        $this->superUser = SuperAdmin::query()->create([
            'name' => 'Owner Super User',
            'email' => 'owner@luckyplay.test',
            'password' => Hash::make('owner-pass-123'),
            'is_active' => true,
        ]);

        // Starter plan allows only color_prediction and lion_vs_elephant
        $this->adminA = AdminUser::query()->create([
            'name' => 'Partner One',
            'brand_name' => 'Partner One Club',
            'email' => 'partner1@luckyplay.test',
            'password' => Hash::make('partner1-pass'),
            'admin_role_id' => $tenantRole->id,
            'referral_code' => 'LPPART01',
            'admin_plan_id' => $starterPlan->id,
            'plan_started_at' => now(),
            'plan_expires_at' => now()->addDays(30),
            'plan_status' => 'active',
            'coin_pool_balance' => 1000,
            'is_active' => true,
        ]);

        $this->adminB = AdminUser::query()->create([
            'name' => 'Partner Two',
            'brand_name' => 'Partner Two Club',
            'email' => 'partner2@luckyplay.test',
            'password' => Hash::make('partner2-pass'),
            'admin_role_id' => $tenantRole->id,
            'referral_code' => 'LPPART02',
            'admin_plan_id' => $royalPlan->id,
            'plan_started_at' => now(),
            'plan_expires_at' => now()->addDays(90),
            'plan_status' => 'active',
            'coin_pool_balance' => 5000,
            'is_active' => true,
        ]);
    }

    public function test_only_super_user_can_manage_plans_admins_and_games(): void
    {
        $game = Game::query()->where('slug', 'color_prediction')->firstOrFail();

        // Partner Admin is blocked from plans, admins, and global game settings
        $this->actingAs($this->adminA, 'admin')->get('/admin/plans')->assertForbidden();
        $this->actingAs($this->adminA, 'admin')->get('/admin/admins')->assertForbidden();
        $this->actingAs($this->adminA, 'admin')->get('/admin/games')->assertForbidden();
        $this->actingAs($this->adminA, 'admin')->put("/admin/games/{$game->id}", [
            'name' => 'Tamper',
            'round_duration_seconds' => 60,
            'min_coins' => 10,
            'max_coins' => 5000,
        ])->assertForbidden();

        // Super User can create a plan & create a new Partner Admin
        $this->actingAs($this->superUser, 'super_admin')->post('/admin/plans', [
            'name' => 'VIP Partner Plan',
            'max_players' => 300,
            'coin_quota' => 25000,
            'duration_days' => 60,
            'allowed_game_slugs' => ['color_prediction', 'lucky_wheel'],
        ])->assertRedirect();

        $vipPlan = AdminPlan::query()->where('name', 'VIP Partner Plan')->firstOrFail();

        $this->actingAs($this->superUser, 'super_admin')->post('/admin/admins', [
            'name' => 'Partner Three',
            'brand_name' => 'P3 Arena',
            'email' => 'partner3@luckyplay.test',
            'password' => 'secret123',
            'admin_plan_id' => $vipPlan->id,
            'referral_code' => 'LPPART03',
        ])->assertRedirect();

        $this->assertDatabaseHas('admin_users', [
            'email' => 'partner3@luckyplay.test',
            'referral_code' => 'LPPART03',
            'coin_pool_balance' => 25000,
            'admin_plan_id' => $vipPlan->id,
        ]);
    }

    public function test_partner_admin_is_scoped_to_own_players_and_coin_pool_quota(): void
    {
        $playerA = app(PhoneAuthService::class)->register('Player A', '9111111111', '1234', 'LPPART01')['user'];
        $playerB = app(PhoneAuthService::class)->register('Player B', '9222222222', '1234', 'LPPART02')['user'];

        // Partner A cannot inspect or credit Partner B's player
        $this->actingAs($this->adminA, 'admin')->get("/admin/users/{$playerB->id}")->assertForbidden();
        $this->actingAs($this->adminA, 'admin')->post('/admin/coins/adjust', [
            'user_id' => $playerB->id,
            'action_type' => 'issue',
            'amount' => 100,
            'reason' => 'Unauthorized cross-admin',
        ])->assertForbidden();

        // Partner A allocates 400 coins to Player A -> Admin A pool drops 1000 -> 600
        $this->actingAs($this->adminA, 'admin')->post('/admin/coins/adjust', [
            'user_id' => $playerA->id,
            'action_type' => 'issue',
            'amount' => 400,
            'reason' => 'Initial player top-up',
        ])->assertRedirect();

        $this->assertSame(600, $this->adminA->fresh()->coin_pool_balance);
        $this->assertSame(500, (int) $playerA->wallet()->first()->balance);

        // Partner A cannot exceed remaining 600 coin pool
        $this->actingAs($this->adminA, 'admin')->post('/admin/coins/adjust', [
            'user_id' => $playerA->id,
            'action_type' => 'issue',
            'amount' => 700,
            'reason' => 'Over quota',
        ])->assertSessionHasErrors('amount');
        $this->assertSame(600, $this->adminA->fresh()->coin_pool_balance);
    }

    public function test_referral_landing_and_deferred_apk_attribution_resolve_admin_code(): void
    {
        $this->withCookie('luckyplay_age_verified', '1')
            ->get('/r/LPPART01')
            ->assertOk()
            ->assertSee('Partner One Club', false)
            ->assertSee('LPPART01', false)
            ->assertSee('Download Android App (APK)', false);

        // Clicking APK download records attribution matched on /api/v1/referral/resolve
        $this->withCookie('luckyplay_age_verified', '1')
            ->get('/download/app?ref=LPPART01');

        $this->getJson('/api/v1/referral/resolve')
            ->assertOk()
            ->assertJsonPath('found', true)
            ->assertJsonPath('referral_code', 'LPPART01');
    }

    public function test_plan_restricts_game_access_and_max_players(): void
    {
        $authA = app(PhoneAuthService::class)->register('Starter Player', '9333333333', '1234', 'LPPART01');
        $userA = $authA['user'];
        $tokenA = $authA['token'];

        $this->actingAs($this->adminA, 'admin')->post('/admin/coins/adjust', [
            'user_id' => $userA->id,
            'action_type' => 'issue',
            'amount' => 300,
            'reason' => 'Test balance',
        ])->assertRedirect();

        // Starter plan blocks lucky_wheel, allows color_prediction
        $luckyWheel = Game::query()->where('slug', 'lucky_wheel')->firstOrFail();
        $wheelOpt = $luckyWheel->activeOptions()->firstOrFail();
        app(RoundEngineService::class)->ensureOpenRound($luckyWheel);

        $this->withToken($tokenA)->postJson('/api/v1/games/lucky_wheel/predict', [
            'option_id' => $wheelOpt->id,
            'coins' => 50,
            'idempotency_key' => 'plan-block-'.Str::uuid(),
        ])->assertStatus(422)->assertJsonValidationErrors('game');

        // Plan max_players cap blocks extra signups
        $this->adminA->plan->forceFill(['max_players' => 1])->save();
        $this->postJson('/api/v1/auth/phone/register', [
            'full_name' => 'Second Player',
            'phone' => '9444444444',
            'pin' => '1234',
            'referral_code' => 'LPPART01',
        ])->assertStatus(422)->assertJsonValidationErrors('referral_code');
    }

    public function test_referral_is_immutable_and_admin_reports_are_strictly_isolated(): void
    {
        $authA = app(PhoneAuthService::class)->register('Audit Player A', '9555555501', '1234', 'LPPART01', 'audit-a@example.com');
        $authB = app(PhoneAuthService::class)->register('Audit Player B', '9555555502', '1234', 'LPPART02');
        $userA = $authA['user'];
        $userB = $authB['user'];

        // 1) Direct model mutation of admin_user_id or referral_code_used throws LogicException
        $adminChanged = false;
        try {
            $userA->forceFill(['admin_user_id' => $this->adminB->id])->save();
        } catch (\LogicException) {
            $adminChanged = true;
        }
        $this->assertTrue($adminChanged);

        $codeChanged = false;
        try {
            $userA->forceFill(['referral_code_used' => 'LPPART02'])->save();
        } catch (\LogicException) {
            $codeChanged = true;
        }
        $this->assertTrue($codeChanged);
        $userA->refresh();
        $this->assertSame($this->adminA->id, $userA->admin_user_id);

        // Re-authenticating via OTP with another admin's referral code does not switch admins
        Mail::fake();
        $this->postJson('/api/v1/auth/otp/send', [
            'email' => 'audit-a@example.com',
            'purpose' => 'login',
            'referral_code' => 'LPPART02',
        ])->assertOk();

        $capturedMail = null;
        Mail::assertQueued(
            OtpVerificationMail::class,
            function (OtpVerificationMail $mail) use (&$capturedMail) {
                $capturedMail = $mail;

                return $mail->hasTo('audit-a@example.com');
            }
        );
        $this->assertNotNull($capturedMail);

        $this->postJson('/api/v1/auth/otp/verify', [
            'email' => 'audit-a@example.com',
            'otp' => $capturedMail->otpCode,
            'purpose' => 'login',
            'referral_code' => 'LPPART02',
        ])->assertOk();

        $this->assertSame($this->adminA->id, $userA->fresh()->admin_user_id);
        $this->assertSame('LPPART01', $userA->fresh()->referral_code_used);

        // 2) Admin B player places a prediction; Admin A's /admin/reports excludes it completely
        $this->actingAs($this->adminB, 'admin')->post('/admin/coins/adjust', [
            'user_id' => $userB->id,
            'action_type' => 'issue',
            'amount' => 500,
            'reason' => 'Audit isolation allocation',
        ])->assertRedirect();

        $game = Game::query()->where('slug', 'color_prediction')->firstOrFail();
        app(RoundEngineService::class)->ensureOpenRound($game);
        $opt = $game->activeOptions()->firstOrFail();

        $this->withToken($authB['token'])->postJson('/api/v1/games/color_prediction/predict', [
            'option_id' => $opt->id,
            'coins' => 75,
            'idempotency_key' => 'iso-predict-'.Str::uuid(),
        ])->assertCreated();

        $reportRes = $this->actingAs($this->adminA, 'admin')->get('/admin/reports');
        $reportRes->assertOk();
        $reportRes->assertViewHas('gameParticipation', function ($rows) {
            return (int) $rows->sum('predictions_count') === 0
                && (int) $rows->sum('total_staked') === 0;
        });

        $crossInspect = $this->actingAs($this->adminA, 'admin')->get('/admin/users/'.$userB->id);
        $this->assertContains($crossInspect->getStatusCode(), [403, 404]);
    }

    public function test_plan_expiry_blocks_api_and_web_game_endpoints(): void
    {
        $authA = app(PhoneAuthService::class)->register('Expiry Player', '9555555503', '1234', 'LPPART01');
        $userA = $authA['user'];
        $tokenA = $authA['token'];

        $game = Game::query()->where('slug', 'color_prediction')->firstOrFail();
        app(RoundEngineService::class)->ensureOpenRound($game);
        $opt = $game->activeOptions()->firstOrFail();

        // Active plan allows current-round
        $this->withToken($tokenA)->getJson('/api/v1/games/color_prediction/current-round')->assertOk();

        // Expire Admin A's plan
        $this->adminA->forceFill(['plan_expires_at' => now()->subMinute()])->save();

        $this->withToken($tokenA)
            ->getJson('/api/v1/games/color_prediction/current-round')
            ->assertForbidden()
            ->assertJsonPath('error_code', 'PLAN_EXPIRED');

        $this->withToken($tokenA)
            ->postJson('/api/v1/games/color_prediction/predict', [
                'option_id' => $opt->id,
                'coins' => 10,
                'idempotency_key' => 'expired-plan-'.Str::uuid(),
            ])
            ->assertForbidden();

        $this->actingAs($userA, 'web')
            ->withCookie('luckyplay_age_verified', '1')
            ->get('/play/color_prediction/state')
            ->assertForbidden()
            ->assertJsonPath('error_code', 'PLAN_EXPIRED');

        $this->actingAs($userA, 'web')
            ->withCookie('luckyplay_age_verified', '1')
            ->get('/play/color_prediction')
            ->assertRedirect(route('play.dashboard'));

        $this->actingAs($userA, 'web')
            ->withCookie('luckyplay_age_verified', '1')
            ->get('/play')
            ->assertOk()
            ->assertSee("Your assigned Partner Admin's plan is currently expired or suspended.", false);
    }

    public function test_auth_rate_limits_otp_expiry_and_coin_pool_guards(): void
    {
        $authA = app(PhoneAuthService::class)->register('Throttle Player', '9555555504', '1234', 'LPPART01');
        $userA = $authA['user'];

        // 1) Phone login brute-force lockout after 5 wrong PIN attempts -> 429
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/auth/phone/login', [
                'phone' => '9555555504',
                'pin' => '9999',
            ])->assertStatus(422);
        }

        $this->postJson('/api/v1/auth/phone/login', [
            'phone' => '9555555504',
            'pin' => '1234',
        ])->assertStatus(429);

        // 2) Admin PIN reset throttle (10 per minute per admin -> 11th returns 429)
        for ($i = 0; $i < 10; $i++) {
            $this->actingAs($this->superUser, 'super_admin')
                ->post('/admin/users/'.$userA->id.'/reset-pin', ['new_pin' => '4321'])
                ->assertRedirect();
        }

        $this->actingAs($this->superUser, 'super_admin')
            ->post('/admin/users/'.$userA->id.'/reset-pin', ['new_pin' => '4321'])
            ->assertStatus(429);

        // 3) OTP expiry after 5 minutes rejects even the correct code
        Mail::fake();
        $this->postJson('/api/v1/auth/otp/send', [
            'full_name' => 'Expired Otp User',
            'email' => 'expired-otp@example.com',
            'purpose' => 'register_verify',
            'referral_code' => 'LPPART01',
        ])->assertOk();

        $capturedMail = null;
        Mail::assertQueued(
            OtpVerificationMail::class,
            function (OtpVerificationMail $mail) use (&$capturedMail) {
                $capturedMail = $mail;

                return $mail->hasTo('expired-otp@example.com');
            }
        );
        $this->assertNotNull($capturedMail);

        $this->travel(6)->minutes();
        $this->postJson('/api/v1/auth/otp/verify', [
            'email' => 'expired-otp@example.com',
            'otp' => $capturedMail->otpCode,
            'purpose' => 'register_verify',
            'referral_code' => 'LPPART01',
        ])->assertStatus(422)->assertJsonValidationErrors('otp');

        // 4) Admin pool debit cannot exceed pool balance & WalletService deduplicates idempotency_key
        $this->adminA->forceFill(['coin_pool_balance' => 100])->save();
        $this->actingAs($this->superUser, 'super_admin')
            ->post('/admin/admins/'.$this->adminA->id.'/adjust-pool', [
                'action_type' => 'debit',
                'amount' => 500,
            ])
            ->assertSessionHasErrors('amount');
        $this->assertSame(100, $this->adminA->fresh()->coin_pool_balance);

        $walletService = app(WalletService::class);
        $idemKey = 'audit-wallet-'.Str::uuid();
        $tx1 = $walletService->credit($userA, CoinTransaction::TYPE_ADMIN_ADJUSTMENT, 200, $idemKey, 'Audit credit');
        $tx2 = $walletService->credit($userA, CoinTransaction::TYPE_ADMIN_ADJUSTMENT, 200, $idemKey, 'Audit credit');
        $this->assertSame($tx1->id, $tx2->id);
        // 100 join bonus + 200 credit = 300
        $this->assertSame(300, $userA->wallet()->firstOrFail()->balance);
    }

    public function test_super_admin_and_partner_admin_portals_and_db_are_completely_isolated(): void
    {
        // Super Admin is completely absent from admin_users table
        $this->assertDatabaseHas('super_admins', ['email' => 'owner@luckyplay.test']);
        $this->assertDatabaseMissing('admin_users', ['email' => 'owner@luckyplay.test']);

        $superLoginUrl = '/'.trim((string) config('luckyplay.super_admin.path', 'super-admin'), '/').'/login';
        $this->get($superLoginUrl)->assertOk();

        // Super Admin cannot log into Partner Admin /admin/login
        $this->post('/admin/login', [
            'email' => 'owner@luckyplay.test',
            'password' => 'owner-pass-123',
        ])->assertSessionHasErrors('email');
        $this->assertGuest('admin');

        // Partner Admin cannot log into Super Admin login portal
        $this->post($superLoginUrl, [
            'email' => 'partner1@luckyplay.test',
            'password' => 'partner1-pass',
        ])->assertSessionHasErrors('email');
        $this->assertGuest('super_admin');

        // Super Admin logs in cleanly on isolated super_admin guard
        $this->post($superLoginUrl, [
            'email' => 'owner@luckyplay.test',
            'password' => 'owner-pass-123',
        ])->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticated('super_admin');
        $this->assertGuest('admin');

        $superLogoutUrl = '/'.trim((string) config('luckyplay.super_admin.path', 'super-admin'), '/').'/logout';
        $this->post($superLogoutUrl)->assertRedirect($superLoginUrl);
        $this->assertGuest('super_admin');

        // Partner Admin cannot view Super Admin audit logs
        $this->actingAs($this->adminA, 'admin')->get('/admin/audit')->assertForbidden();
    }

    public function test_direct_registration_without_referral_uses_house_club_and_grants_join_bonus(): void
    {
        $houseAdmin = AdminUser::query()->where('referral_code', 'LPCLUB01')->firstOrFail();
        $initialPool = $houseAdmin->coin_pool_balance;

        $res = $this->postJson('/api/v1/auth/phone/register', [
            'full_name' => 'Direct Website Player',
            'phone' => '9666666601',
            'pin' => '1234',
        ]);

        $res->assertCreated()
            ->assertJsonPath('user.admin_referral_code', 'LPCLUB01')
            ->assertJsonPath('user.wallet_balance', 100);

        // Platform-funded +100 join bonus does not deduct Partner/House pool
        $this->assertSame($initialPool, $houseAdmin->fresh()->coin_pool_balance);
    }

    public function test_player_to_player_referral_inherits_admin_and_awards_bonus_on_first_play(): void
    {
        // Player 1 registers under Partner Two (LPPART02)
        $p1Res = $this->postJson('/api/v1/auth/phone/register', [
            'full_name' => 'Player One',
            'phone' => '9777777701',
            'pin' => '1234',
            'referral_code' => 'LPPART02',
        ]);
        $p1Res->assertCreated()->assertJsonPath('user.wallet_balance', 100);
        $p1Code = $p1Res->json('user.player_referral_code');
        $this->assertStringStartsWith('PLY', (string) $p1Code);

        // Player 2 registers via Player 1's referral code -> inherits Partner Two & gets +100 join bonus
        $p2Res = $this->postJson('/api/v1/auth/phone/register', [
            'full_name' => 'Player Two',
            'phone' => '9777777702',
            'pin' => '1234',
            'referral_code' => $p1Code,
        ]);
        $p2Res->assertCreated()
            ->assertJsonPath('user.admin_id', $this->adminB->id)
            ->assertJsonPath('user.admin_referral_code', 'LPPART02')
            ->assertJsonPath('user.wallet_balance', 100);

        // Player 1 has NOT received the +50 bonus yet before Player 2 plays
        $p1 = User::query()->findOrFail($p1Res->json('user.id'));
        $p2 = User::query()->findOrFail($p2Res->json('user.id'));
        $this->assertSame($p1->id, $p2->referred_by_user_id);
        $this->assertSame(100, $p1->wallet()->firstOrFail()->balance);

        // Referred player relationship is immutable
        $tampered = false;
        try {
            $p2->forceFill(['referred_by_user_id' => $p2->id])->save();
        } catch (\LogicException) {
            $tampered = true;
        }
        $this->assertTrue($tampered);

        // Player 2 places 1st prediction -> triggers +50 reward for Player 1 once
        $game = Game::query()->where('slug', 'color_prediction')->firstOrFail();
        app(RoundEngineService::class)->ensureOpenRound($game);
        $opt = $game->activeOptions()->firstOrFail();

        $this->withToken($p2Res->json('token'))->postJson('/api/v1/games/color_prediction/predict', [
            'option_id' => $opt->id,
            'coins' => 10,
            'idempotency_key' => 'p2-first-play-'.Str::uuid(),
        ])->assertCreated();

        $this->assertSame(150, $p1->wallet()->firstOrFail()->balance);
        $this->assertNotNull($p2->fresh()->referral_rewarded_at);

        // Second prediction does NOT grant duplicate referral reward
        $this->withToken($p2Res->json('token'))->postJson('/api/v1/games/color_prediction/predict', [
            'option_id' => $opt->id,
            'coins' => 10,
            'idempotency_key' => 'p2-second-play-'.Str::uuid(),
        ])->assertCreated();
        $this->assertSame(150, $p1->wallet()->firstOrFail()->balance);

        // Player referral summary API works cleanly
        $this->app['auth']->forgetGuards();
        $this->withToken($p1Res->json('token'))
            ->getJson('/api/v1/referrals')
            ->assertOk()
            ->assertJsonPath('total_invited', 1)
            ->assertJsonPath('rewarded_count', 1)
            ->assertJsonPath('total_earned_coins', 50);

        // Expired Partner Admin blocks new joins even through a player's PLY code
        $this->adminB->forceFill(['plan_expires_at' => now()->subMinute()])->save();
        $this->postJson('/api/v1/auth/phone/register', [
            'full_name' => 'Player Three',
            'phone' => '9777777703',
            'pin' => '1234',
            'referral_code' => $p1Code,
        ])->assertStatus(422)->assertJsonValidationErrors('referral_code');
    }

    public function test_clean_live_database_command_keeps_only_super_admin_and_base_config(): void
    {
        $this->postJson('/api/v1/auth/phone/register', [
            'full_name' => 'Temp Player',
            'phone' => '9888888801',
            'pin' => '1234',
            'referral_code' => 'LPPART01',
        ])->assertCreated();

        config([
            'luckyplay.seed_house_club' => false,
            'luckyplay.super_admin.sync_single' => true,
        ]);

        $this->artisan('luckyplay:clean-db', ['--force' => true])
            ->assertExitCode(0);

        $this->assertSame(0, User::query()->count());
        $this->assertSame(0, AdminUser::query()->count());
        $this->assertSame(0, CoinWallet::query()->count());
        $this->assertSame(1, SuperAdmin::query()->count());
        $this->assertSame(
            strtolower(trim((string) env('LUCKYPLAY_SUPER_ADMIN_EMAIL'))),
            SuperAdmin::query()->value('email')
        );
        $this->assertSame(4, Game::query()->where('is_enabled', true)->count());
    }
}
