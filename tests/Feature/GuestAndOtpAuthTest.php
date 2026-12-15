<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Auth\Mail\OtpVerificationMail;
use App\Modules\Auth\Models\EmailOtp;
use App\Modules\Auth\Services\GuestAuthService;
use App\Modules\Games\Models\Game;
use App\Modules\Games\Models\GamePrediction;
use App\Modules\Games\Services\RoundEngineService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

class GuestAndOtpAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_guest_account_receives_500_coins_once_per_device(): void
    {
        $deviceId = 'android-device-'.Str::uuid();

        $first = $this->postJson('/api/v1/auth/guest', ['device_id' => $deviceId]);
        $first->assertCreated()
            ->assertJsonPath('is_new_guest', true)
            ->assertJsonPath('initial_coins_awarded', 500)
            ->assertJsonPath('user.wallet_balance', 500)
            ->assertJsonPath('user.is_guest', true);

        $second = $this->postJson('/api/v1/auth/guest', ['device_id' => $deviceId]);
        $second->assertOk()
            ->assertJsonPath('is_new_guest', false)
            ->assertJsonPath('initial_coins_awarded', 0)
            ->assertJsonPath('user.wallet_balance', 500);
    }

    public function test_email_otp_upgrade_preserves_guest_balance_and_history_and_grants_2000_once(): void
    {
        Mail::fake();

        $deviceId = 'android-device-'.Str::uuid();
        $guestRes = $this->postJson('/api/v1/auth/guest', ['device_id' => $deviceId])->assertCreated();
        $token = $guestRes->json('token');

        $game = Game::query()->where('slug', 'color_prediction')->firstOrFail();
        $option = $game->activeOptions()->firstOrFail();
        app(RoundEngineService::class)->ensureOpenRound($game);

        // Place a 100-coin prediction as Guest (balance becomes 400)
        $this->withToken($token)->postJson('/api/v1/games/color_prediction/predict', [
            'option_id' => $option->id,
            'coins' => 100,
            'idempotency_key' => 'guest-pred-1',
        ])->assertCreated()->assertJsonPath('wallet_balance', 400);

        // Send OTP
        $sendResponse = $this->withToken($token)->postJson('/api/v1/auth/otp/send', [
            'full_name' => 'Aarav Sharma',
            'email' => 'aarav@example.com',
        ]);
        $sendResponse->assertOk()
            ->assertJsonMissingPath('otp')
            ->assertJsonMissingPath('password');

        $capturedOtp = null;
        Mail::assertQueued(OtpVerificationMail::class, function (OtpVerificationMail $mail) use (&$capturedOtp) {
            $capturedOtp = $mail->otpCode;

            return $mail->hasTo('aarav@example.com');
        });
        $this->assertNotNull($capturedOtp);
        $this->assertStringNotContainsString($capturedOtp, $sendResponse->getContent());

        // Verify OTP stored hashed, never plaintext
        $otpRecord = EmailOtp::query()->where('email', 'aarav@example.com')->latest('id')->firstOrFail();
        $this->assertNotEquals($capturedOtp, $otpRecord->otp_hash);

        // Resend within 60s must be rejected
        $this->withToken($token)->postJson('/api/v1/auth/otp/send', [
            'full_name' => 'Aarav Sharma',
            'email' => 'aarav@example.com',
        ])->assertStatus(429);

        // Verify OTP
        $verifyRes = $this->withToken($token)->postJson('/api/v1/auth/otp/verify', [
            'email' => 'aarav@example.com',
            'otp' => $capturedOtp,
        ]);

        $verifyRes->assertOk()
            ->assertJsonPath('converted_guest', true)
            ->assertJsonPath('bonus_awarded', 2000)
            ->assertJsonPath('user.is_guest', false)
            ->assertJsonPath('user.wallet_balance', 2400)
            ->assertJsonMissingPath('otp')
            ->assertJsonMissingPath('password');

        // History preserved
        $this->assertEquals(1, GamePrediction::query()->where('user_id', $verifyRes->json('user.id'))->count());

        // Subsequent OTP login must NOT award bonus again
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
            ->assertJsonPath('user.wallet_balance', 2400);
    }

    public function test_otp_login_rejects_injection_payload_without_consuming_the_code(): void
    {
        Mail::fake();

        $this->postJson('/api/v1/auth/otp/send', [
            'email' => 'injection@example.com',
            'purpose' => 'login',
        ])->assertOk();

        $otpCode = null;
        Mail::assertQueued(OtpVerificationMail::class, function (OtpVerificationMail $mail) use (&$otpCode) {
            $otpCode = $mail->otpCode;

            return $mail->hasTo('injection@example.com');
        });

        $this->postJson('/api/v1/auth/otp/verify', [
            'email' => 'injection@example.com',
            'purpose' => 'login',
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
            'otp' => $otpCode,
        ])->assertOk()
            ->assertJsonMissingPath('otp')
            ->assertJsonMissingPath('password');
    }

    public function test_guest_fingerprint_key_is_stable_when_app_key_changes(): void
    {
        config(['luckyplay.guest_fingerprint_key' => 'stable-guest-key']);
        $service = app(GuestAuthService::class);

        $originalHash = $service->fingerprintHash('web-device-id');
        config(['app.key' => 'base64:rotated-app-key']);

        $this->assertSame($originalHash, $service->fingerprintHash('web-device-id'));
    }

    public function test_rejected_web_otp_is_not_flashed_to_old_input(): void
    {
        Mail::fake();

        $this->withCookie('luckyplay_age_verified', '1')
            ->post('/auth/otp/send', [
                'email' => 'web-login@example.com',
                'purpose' => 'login',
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
        ])->assertOk();

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/auth/otp/verify', [
                'email' => 'lockout@example.com',
                'otp' => '000000',
            ])->assertStatus(422);
        }

        // 6th attempt fails with exhausted attempts even if valid
        $this->postJson('/api/v1/auth/otp/verify', [
            'email' => 'lockout@example.com',
            'otp' => '123456',
        ])->assertStatus(422)->assertJsonFragment(['otp' => ['Maximum OTP verification attempts exceeded. Please request a new code.']]);
    }
}
