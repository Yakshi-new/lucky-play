<?php

namespace Tests\Feature;

use App\Modules\Admin\Models\AdminRole;
use App\Modules\Admin\Models\AdminUser;
use App\Modules\Admin\Models\SuperAdmin;
use App\Modules\Games\Models\Game;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminRbacAndSiteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_public_pages_load_successfully(): void
    {
        foreach (['/', '/about', '/games', '/how-to-play', '/leaderboard', '/faqs', '/contact', '/privacy-policy', '/terms-and-conditions', '/login', '/register'] as $uri) {
            $res = $this->withCookie('luckyplay_age_verified', '1')->get($uri)->assertOk();
            $res->assertDontSee('cdn.jsdelivr.net', false);
            $res->assertSee('css/luckyplay.css', false);
        }

        // Verify repeated reads from persistent database cache work cleanly without __PHP_Incomplete_Class
        config(['cache.default' => 'database']);
        $this->withCookie('luckyplay_age_verified', '1')->get('/')->assertOk();
        $this->withCookie('luckyplay_age_verified', '1')->get('/games')->assertOk();
        $this->withCookie('luckyplay_age_verified', '1')->get('/games')->assertOk();
        $this->withCookie('luckyplay_age_verified', '1')->get('/leaderboard')->assertOk();
    }

    public function test_age_gate_covers_direct_routes_and_records_acceptance(): void
    {
        $this->get('/play/color_prediction')
            ->assertRedirect(route('age-verification.show'));

        $this->get('/age-verification')
            ->assertOk()
            ->assertSee('Are you 18 or older?');

        $this->post('/age-verification', ['age_confirmed' => 'yes'])
            ->assertRedirect('/play/color_prediction')
            ->assertCookie('luckyplay_age_verified', '1');

        $this->withCookie('luckyplay_age_verified', '1')
            ->get('/games')
            ->assertOk()
            ->assertSee('cookie-consent', false)
            ->assertSee('Decline optional')
            ->assertSee('Accept optional');
    }

    public function test_declining_age_verification_blocks_entry(): void
    {
        $this->get('/games')->assertRedirect(route('age-verification.show'));

        $this->post('/age-verification', ['age_confirmed' => 'no'])
            ->assertForbidden()
            ->assertSee('Entry is not available')
            ->assertCookieMissing('luckyplay_age_verified');
    }

    public function test_read_only_admin_cannot_mutate_games_or_coins(): void
    {
        $readOnlyRole = AdminRole::query()->where('slug', AdminRole::READ_ONLY_ADMIN)->firstOrFail();
        $readOnlyAdmin = AdminUser::query()->create([
            'name' => 'Observer',
            'email' => 'observer@luckyplay.test',
            'password' => Hash::make('test-pass-123'),
            'admin_role_id' => $readOnlyRole->id,
            'is_active' => true,
        ]);

        $game = Game::query()->where('slug', 'color_prediction')->firstOrFail();

        $this->actingAs($readOnlyAdmin, 'admin')
            ->get('/admin')
            ->assertOk();

        $this->actingAs($readOnlyAdmin, 'admin')
            ->put("/admin/games/{$game->id}", [
                'name' => 'Hacked',
                'round_duration_seconds' => 60,
                'min_coins' => 10,
                'max_coins' => 5000,
            ])
            ->assertForbidden();
    }

    public function test_super_admin_can_update_games_and_logs_audit_entry(): void
    {
        $superAdmin = SuperAdmin::query()->create([
            'name' => 'Super Admin',
            'email' => 'super@luckyplay.test',
            'password' => Hash::make('test-pass-123'),
            'is_active' => true,
        ]);

        $game = Game::query()->where('slug', 'lucky_wheel')->firstOrFail();

        $this->actingAs($superAdmin, 'super_admin')
            ->put("/admin/games/{$game->id}", [
                'name' => 'Lucky Wheel',
                'description' => 'Updated wheel description',
                'round_duration_seconds' => 60,
                'min_coins' => 20,
                'max_coins' => 2500,
                'is_enabled' => true,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('games', ['id' => $game->id, 'min_coins' => 20, 'max_coins' => 2500]);
        $this->assertDatabaseHas('super_admin_activity_logs', ['super_admin_id' => $superAdmin->id, 'action' => 'game.update']);
        $this->assertDatabaseMissing('admin_users', ['email' => 'super@luckyplay.test']);
    }

    public function test_local_apk_download_serves_valid_mime_type_when_debug_apk_exists(): void
    {
        $apkFile = base_path('../android/app/build/outputs/apk/debug/app-debug.apk');
        if (! is_file($apkFile)) {
            $this->markTestSkipped('Debug APK not built in workspace.');
        }

        $res = $this->withCookie('luckyplay_age_verified', '1')
            ->get('/download/app')
            ->assertOk();

        $this->assertStringContainsString('application/vnd.android.package-archive', (string) $res->headers->get('Content-Type'));
        $this->assertStringContainsString('LuckyPlay-debug.apk', (string) $res->headers->get('Content-Disposition'));

        // Production with debug=false must not serve debug APKs
        config(['app.debug' => false, 'app.env' => 'production']);
        $this->app->detectEnvironment(fn () => 'production');

        $releaseApk = public_path('downloads/luckyplay-release.apk');
        $backupApk = $releaseApk.'.testbak';
        $movedExisting = false;
        if (is_file($releaseApk)) {
            rename($releaseApk, $backupApk);
            $movedExisting = true;
        }

        try {
            $this->withCookie('luckyplay_age_verified', '1')
                ->get('/download/app')
                ->assertNotFound();

            // Production serves luckyplay-release.apk when present
            if (! is_dir(dirname($releaseApk))) {
                mkdir(dirname($releaseApk), 0775, true);
            }
            file_put_contents($releaseApk, 'dummy-release-apk');

            $releaseRes = $this->withCookie('luckyplay_age_verified', '1')
                ->get('/download/app')
                ->assertOk();
            $this->assertStringContainsString('LuckyPlay.apk', (string) $releaseRes->headers->get('Content-Disposition'));
        } finally {
            if (is_file($releaseApk)) {
                unlink($releaseApk);
            }
            if ($movedExisting && is_file($backupApk)) {
                rename($backupApk, $releaseApk);
            }
        }
    }
}
