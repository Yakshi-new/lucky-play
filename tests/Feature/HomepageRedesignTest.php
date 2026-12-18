<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Admin\Models\AdminPlan;
use App\Modules\Admin\Models\AdminRole;
use App\Modules\Admin\Models\AdminUser;
use App\Modules\Auth\Services\PhoneAuthService;
use App\Modules\Games\Models\Game;
use App\Modules\Games\Services\PredictionService;
use App\Modules\Games\Services\RoundEngineService;
use App\Modules\Wallet\Models\CoinTransaction;
use App\Modules\Wallet\Services\WalletService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class HomepageRedesignTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function createFundedPlayer(int $coins = 500): User
    {
        $role = AdminRole::query()->where('slug', AdminRole::TENANT_ADMIN)->firstOrFail();
        $plan = AdminPlan::query()->where('slug', 'royal_franchise')->firstOrFail();
        $admin = AdminUser::query()->create([
            'name' => 'Home Admin',
            'email' => 'home-adm-'.Str::random(4).'@luckyplay.test',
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
            fullName: 'Home Player',
            rawPhone: (string) random_int(9000000000, 9999999999),
            pin: '123456',
            referralCode: $admin->referral_code,
        );

        $currentBalance = (int) ($auth['user']->wallet()->first()?->balance ?? 0);
        if ($coins > $currentBalance) {
            app(WalletService::class)->credit($auth['user'], CoinTransaction::TYPE_ADMIN_ADJUSTMENT, $coins - $currentBalance, 'init-'.Str::uuid(), 'Test allocation');
        }

        return $auth['user']->fresh(['wallet', 'profile', 'admin.plan']);
    }

    public function test_homepage_preserves_age_verification_gate(): void
    {
        $this->get('/')
            ->assertRedirect(route('age-verification.show'));
    }

    public function test_unauthenticated_homepage_renders_four_real_games_and_no_fake_balances(): void
    {
        $response = $this->withCookie('luckyplay_age_verified', '1')
            ->get('/')
            ->assertOk();

        $response->assertSee('Play. Win.', false)
            ->assertSee('Our Games', false)
            ->assertSee('Color Prediction', false)
            ->assertSee('Lion vs Elephant', false)
            ->assertSee('Lucky Wheel', false)
            ->assertSee('Lucky Number', false)
            ->assertSee('luckyplay_logo.png', false)
            ->assertSee('Join &amp; Play (+100 Free Coins)', false)
            ->assertDontSee('Currently Unavailable', false)
            ->assertDontSee('cdn.jsdelivr.net', false)
            ->assertSee('css/luckyplay.css', false);
    }

    public function test_authenticated_player_homepage_renders_real_wallet_stats_and_recent_games(): void
    {
        $user = $this->createFundedPlayer(500);

        $game = Game::query()->where('slug', 'color_prediction')->firstOrFail();
        $option = $game->activeOptions()->firstOrFail();
        app(RoundEngineService::class)->ensureOpenRound($game);

        app(PredictionService::class)->placePrediction(
            user: $user,
            gameSlug: 'color_prediction',
            optionId: $option->id,
            coinsStaked: 125,
            idempotencyKey: 'home-test-'.Str::uuid(),
        );

        $response = $this->actingAs($user, 'web')
            ->withCookie('luckyplay_age_verified', '1')
            ->get('/')
            ->assertOk();

        $response->assertSee('375 Coins', false)
            ->assertSee('Claim Daily +100 Coins', false)
            ->assertSee('125 Coins', false)
            ->assertSee('Pending', false)
            ->assertSee('View All', false);
    }

    public function test_all_four_games_render_modern_3d_royal_wheel_and_public_pages_share_royal_theme(): void
    {
        $user = $this->createFundedPlayer(500);

        foreach (['/games', '/about', '/how-to-play', '/leaderboard', '/faqs', '/contact', '/privacy-policy', '/terms-and-conditions'] as $uri) {
            $this->withCookie('luckyplay_age_verified', '1')
                ->get($uri)
                ->assertOk()
                ->assertSee('lp-royal-body', false);
        }

        foreach (['color_prediction', 'lucky_wheel', 'lucky_number'] as $slug) {
            $this->actingAs($user, 'web')
                ->withCookie('luckyplay_age_verified', '1')
                ->get("/play/{$slug}")
                ->assertOk()
                ->assertSee('lp-wheel-3d-stage', false)
                ->assertSee('luckyWheelCanvas', false)
                ->assertSee('3D Royal Wheel', false)
                ->assertSee('Choose Your Prediction', false)
                ->assertSee('Recent Results', false)
                ->assertSee('lp-royal-play-btn', false)
                ->assertSee('lp-screen-light-sweep', false)
                ->assertSee('Lock In', false)
                ->assertDontSee('id="round-progress-bar"', false)
                ->assertDontSee('Last result', false);
        }

        $lionPage = $this->actingAs($user, 'web')
            ->withCookie('luckyplay_age_verified', '1')
            ->get('/play/lion_vs_elephant')
            ->assertOk();

        $lionPage->assertSee('Choose Your Prediction', false)
            ->assertSee('lion-medallion.webp', false)
            ->assertSee('elephant-medallion.webp', false)
            ->assertSee('Recent Results', false)
            ->assertSee('lp-royal-play-btn', false)
            ->assertSee('lp-screen-light-sweep', false)
            ->assertSee('Lock In', false)
            ->assertDontSee('<canvas id="luckyWheelCanvas"', false)
            ->assertDontSee('id="round-progress-bar"', false)
            ->assertDontSee('Last result', false);

        $elephantOption = Game::query()
            ->where('slug', 'lion_vs_elephant')
            ->firstOrFail()
            ->activeOptions()
            ->where('option_key', 'elephant')
            ->firstOrFail();

        $jsonPredict = $this->actingAs($user, 'web')
            ->withCredentials()
            ->withCookie('luckyplay_age_verified', '1')
            ->postJson('/play/lion_vs_elephant/predict', [
                'option_id' => $elephantOption->id,
                'coins' => 50,
                'idempotency_key' => 'lion-json-'.Str::uuid(),
            ])
            ->assertCreated();

        $jsonPredict->assertJsonPath('wallet_balance', 450)
            ->assertJsonPath("option_totals.{$elephantOption->id}", 50);
    }

    public function test_verify_email_and_free_token_prompts_are_removed_from_web_pages(): void
    {
        $user = $this->createFundedPlayer(500);

        $this->withCookie('luckyplay_age_verified', '1')
            ->get('/')
            ->assertOk()
            ->assertDontSee('500 Starter', false)
            ->assertDontSee('+2,000', false)
            ->assertDontSee('Play Free', false)
            ->assertDontSee('Verify Email', false);

        $this->withCookie('luckyplay_age_verified', '1')
            ->get('/register')
            ->assertOk()
            ->assertSee('Referral / Club Code', false)
            ->assertSee('+100 Join Bonus Coins', false)
            ->assertSee('Mobile Number', false)
            ->assertSee('Email OTP', false);

        $this->withCookie('luckyplay_age_verified', '1')
            ->get('/login')
            ->assertOk()
            ->assertSee('Mobile Number', false)
            ->assertSee('Email OTP', false)
            ->assertDontSee('Free Coins', false);

        $this->actingAs($user, 'web')
            ->withCookie('luckyplay_age_verified', '1')
            ->get('/play')
            ->assertOk()
            ->assertDontSee('Verify Email', false)
            ->assertDontSee('+2,000', false);
    }
}
