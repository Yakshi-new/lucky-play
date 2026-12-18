<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Admin\Models\AdminPlan;
use App\Modules\Admin\Models\AdminRole;
use App\Modules\Admin\Models\AdminUser;
use App\Modules\Auth\Mail\OtpVerificationMail;
use App\Modules\Auth\Models\EmailOtp;
use App\Modules\Games\Models\Game;
use App\Modules\Games\Models\GamePrediction;
use App\Modules\Games\Services\RoundEngineService;
use App\Modules\Wallet\Models\CoinTransaction;
use App\Modules\Wallet\Services\WalletService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

class GuestAndOtpAuthTest extends TestCase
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
            'name' => 'Club Alpha',
            'brand_name' => 'Club Alpha Arena',
            'email' => 'alpha@luckyplay.test',
            'password' => Hash::make('admin-pass-123'),
            'admin_role_id' => $role->id,
            'referral_code' => 'LPALPHA1',
            'admin_plan_id' => $plan->id,
            'plan_started_at' => now(),
            'plan_expires_at' => now()->addDays(90),
            'plan_status' => 'active',
            'coin_pool_balance' => 100000,
            'is_active' => true,
        ]);
    }

    public function test_open_guest_play_is_disabled_and_requires_admin_referral(): void
    {
        $this->postJson('/api/v1/auth/guest', ['device_id' => 'device-'.Str::uuid()])
            ->assertForbidden()
            ->assertJsonPath('error_code', 'ADMIN_REFERRAL_REQUIRED');

        $this->postJson('/api/v1/auth/phone/register', [
            'full_name' => 'No Admin User',
            'phone' => '9876543210',
            'pin' => '1234',
            'referral_code' => 'INVALID99',
        ])->assertStatus(422)->assertJsonValidationErrors('referral_code');
    }

    public function test_mobile_number_registration_and_login_under_admin_referral(): void
    {
        $reg = $this->postJson('/api/v1/auth/phone/register', [
            'full_name' => 'Rohan Verma',
            'phone' => '9876543210',
            'pin' => '456789',
            'referral_code' => $this->partnerAdmin->referral_code,
        ]);

        $reg->assertCreated()
            ->assertJsonPath('user.phone', '+919876543210')
            ->assertJsonPath('user.auth_method', 'phone')
            ->assertJsonPath('user.admin_id', $this->partnerAdmin->id)
            ->assertJsonPath('user.admin_referral_code', 'LPALPHA1')
            ->assertJsonPath('user.wallet_balance', 100);

        $login = $this->postJson('/api/v1/auth/phone/login', [
            'phone' => '9876543210',
            'pin' => '456789',
        ]);
        $login->assertOk()
            ->assertJsonPath('user.phone', '+919876543210')
            ->assertJsonPath('user.admin_referral_code', 'LPALPHA1');

        $this->postJson('/api/v1/auth/phone/login', [
            'phone' => '9876543210',
            'pin' => '0000',
        ])->assertStatus(422)->assertJsonValidationErrors('phone');
    }

    public function test_email_otp_register_and_login_binds_admin_and_sends_royal_email_without_free_bonus(): void
    {
        Mail::fake();

        $sendResponse = $this->postJson('/api/v1/auth/otp/send', [
            'full_name' => 'Aarav Sharma',
            'email' => 'aarav@example.com',
            'purpose' => 'register_verify',
            'referral_code' => $this->partnerAdmin->referral_code,
        ]);
        $sendResponse->assertOk()
            ->assertJsonMissingPath('otp')
            ->assertJsonMissingPath('password');

        $capturedMail = null;
        Mail::assertQueued(OtpVerificationMail::class, function (OtpVerificationMail $mail) use (&$capturedMail) {
            $capturedMail = $mail;

            return $mail->hasTo('aarav@example.com');
        });
        $this->assertNotNull($capturedMail);

        $renderedHtml = $capturedMail->render();
        $this->assertStringContainsString($capturedMail->otpCode, $renderedHtml);
        $this->assertStringContainsString('luckyplay_logo.png', $renderedHtml);
        $this->assertStringContainsString('#8B0000', $renderedHtml);

        $otpRecord = EmailOtp::query()->where('email', 'aarav@example.com')->latest('id')->firstOrFail();
        $this->assertNotEquals($capturedMail->otpCode, $otpRecord->otp_hash);

        // Resend within 60s rejected
        $this->postJson('/api/v1/auth/otp/send', [
            'full_name' => 'Aarav Sharma',
            'email' => 'aarav@example.com',
            'purpose' => 'register_verify',
            'referral_code' => $this->partnerAdmin->referral_code,
        ])->assertStatus(429);

        $verifyRes = $this->postJson('/api/v1/auth/otp/verify', [
            'email' => 'aarav@example.com',
            'otp' => $capturedMail->otpCode,
            'purpose' => 'register_verify',
            'referral_code' => $this->partnerAdmin->referral_code,
        ]);

        $verifyRes->assertOk()
            ->assertJsonPath('bonus_awarded', 100)
            ->assertJsonPath('user.admin_id', $this->partnerAdmin->id)
            ->assertJsonPath('user.wallet_balance', 100);

        $user = User::query()->findOrFail($verifyRes->json('user.id'));
        app(WalletService::class)->credit($user, CoinTransaction::TYPE_ADMIN_ADJUSTMENT, 500, 'seed-test-'.Str::uuid(), 'Admin allocation');

        $game = Game::query()->where('slug', 'color_prediction')->firstOrFail();
        $option = $game->activeOptions()->firstOrFail();
        app(RoundEngineService::class)->ensureOpenRound($game);

        $this->withToken($verifyRes->json('token'))->postJson('/api/v1/games/color_prediction/predict', [
            'option_id' => $option->id,
            'coins' => 100,
            'idempotency_key' => 'email-pred-1',
        ])->assertCreated()->assertJsonPath('wallet_balance', 500);

        // Subsequent OTP login works without duplicate join bonus and keeps history
        $this->travel(65)->seconds();
        $this->postJson('/api/v1/auth/otp/send', [
            'email' => 'aarav@example.com',
            'purpose' => 'login',
        ])->assertOk();

        $secondOtp = null;
        Mail::assertQueued(OtpVerificationMail::class, function (OtpVerificationMail $mail) use (&$secondOtp) {
            $secondOtp = $mail->otpCode;

            return true;
        });

        $reLogin = $this->postJson('/api/v1/auth/otp/verify', [
            'email' => 'aarav@example.com',
            'otp' => $secondOtp,
            'purpose' => 'login',
        ]);
        $reLogin->assertOk()
            ->assertJsonPath('bonus_awarded', 0)
            ->assertJsonPath('user.wallet_balance', 500);

        $this->assertEquals(1, GamePrediction::query()->where('user_id', $user->id)->count());
    }

    public function test_otp_login_rejects_injection_payload_without_consuming_the_code(): void
    {
        Mail::fake();

        $this->postJson('/api/v1/auth/otp/send', [
            'email' => 'injection@example.com',
            'purpose' => 'login',
            'referral_code' => $this->partnerAdmin->referral_code,
        ])->assertOk();

        $otpCode = null;
        Mail::assertQueued(OtpVerificationMail::class, function (OtpVerificationMail $mail) use (&$otpCode) {
            $otpCode = $mail->otpCode;

            return $mail->hasTo('injection@example.com');
        });

        $this->postJson('/api/v1/auth/otp/verify', [
            'email' => 'injection@example.com',
            'purpose' => 'login',
            'referral_code' => $this->partnerAdmin->referral_code,
            'otp' => "' OR 1=1 --",
        ])->assertUnprocessable()->assertJsonValidationErrors('otp');

        $this->assertDatabaseHas('email_otps', [
            'email' => 'injection@example.com',
            'consumed_at' => null,
            'attempts' => 0,
        ]);
        $this->assertFalse(User::query()->where('email', 'injection@example.com')->exists());

        $this->postJson('/api/v1/auth/otp/verify', [
            'email' => 'injection@example.com',
            'purpose' => 'login',
            'referral_code' => $this->partnerAdmin->referral_code,
            'otp' => $otpCode,
        ])->assertOk()
            ->assertJsonMissingPath('otp')
            ->assertJsonMissingPath('password');
    }

    public function test_rejected_web_otp_is_not_flashed_to_old_input(): void
    {
        Mail::fake();

        $this->withCookie('luckyplay_age_verified', '1')
            ->post('/auth/otp/send', [
                'email' => 'web-login@example.com',
                'purpose' => 'login',
                'referral_code' => $this->partnerAdmin->referral_code,
            ])
            ->assertRedirect();

        $otpCode = null;
        Mail::assertQueued(OtpVerificationMail::class, function (OtpVerificationMail $mail) use (&$otpCode) {
            $otpCode = $mail->otpCode;

            return $mail->hasTo('web-login@example.com');
        });
        $wrongCode = $otpCode === '000000' ? '000001' : '000000';

        $this->from('/login')->withCookie('luckyplay_age_verified', '1')
            ->post('/auth/otp/verify', [
                'email' => 'web-login@example.com',
                'purpose' => 'login',
                'referral_code' => $this->partnerAdmin->referral_code,
                'otp' => $wrongCode,
            ])
            ->assertRedirect('/login');

        $this->assertArrayNotHasKey('otp', session('_old_input', []));
        $this->assertSame('web-login@example.com', session('_old_input.email'));
    }

    public function test_otp_locks_out_after_5_failed_attempts(): void
    {
        Mail::fake();
        $this->postJson('/api/v1/auth/otp/send', [
            'full_name' => 'Test User',
            'email' => 'lockout@example.com',
            'purpose' => 'register_verify',
            'referral_code' => $this->partnerAdmin->referral_code,
        ])->assertOk();

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/auth/otp/verify', [
                'email' => 'lockout@example.com',
                'purpose' => 'register_verify',
                'referral_code' => $this->partnerAdmin->referral_code,
                'otp' => '000000',
            ])->assertStatus(422);
        }

        $this->postJson('/api/v1/auth/otp/verify', [
            'email' => 'lockout@example.com',
            'purpose' => 'register_verify',
            'referral_code' => $this->partnerAdmin->referral_code,
            'otp' => '123456',
        ])->assertStatus(422)->assertJsonFragment(['otp' => ['Maximum OTP verification attempts exceeded. Please request a new code.']]);
    }
}
