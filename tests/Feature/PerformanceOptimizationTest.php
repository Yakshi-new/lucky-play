<?php

namespace Tests\Feature;

use App\Modules\Admin\Models\SystemSetting;
use App\Modules\Games\Services\GameCacheService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PerformanceOptimizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_performance_headers_and_trace_id_are_attached(): void
    {
        $traceId = '4bf92f3577b34da6a3ce929d0e0e4736';

        $res = $this->withHeaders([
            'traceparent' => "00-{$traceId}-00f067aa0ba902b7-01",
        ])->getJson('/api/v1/app/config')->assertOk();

        $res->assertHeader('X-Trace-Id', $traceId);
        $this->assertStringContainsString('app;dur=', (string) $res->headers->get('Server-Timing'));
        $this->assertStringContainsString('public', (string) $res->headers->get('Cache-Control'));
    }

    public function test_system_settings_are_cached_and_invalidated_on_update(): void
    {
        Cache::forget(SystemSetting::CACHE_KEY);

        $this->assertSame(100, SystemSetting::getValue('join_bonus_coins'));
        $this->assertTrue(Cache::has(SystemSetting::CACHE_KEY));

        SystemSetting::query()->where('key', 'join_bonus_coins')->firstOrFail()->update(['value' => '250']);

        $this->assertFalse(Cache::has(SystemSetting::CACHE_KEY));
        $this->assertSame(250, SystemSetting::getValue('join_bonus_coins'));
    }

    public function test_recent_official_results_cache_hydrates_cleanly(): void
    {
        $cacheService = app(GameCacheService::class);
        $results = $cacheService->getRecentOfficialResults(8);

        $this->assertCount(0, $results);
    }

    public function test_performance_indexes_exist_on_core_tables(): void
    {
        $this->assertTrue(Schema::hasIndex('game_rounds', 'gr_status_published_idx'));
        $this->assertTrue(Schema::hasIndex('game_rounds', 'gr_game_status_round_idx'));
        $this->assertTrue(Schema::hasIndex('game_predictions', 'gp_user_status_id_idx'));
        $this->assertTrue(Schema::hasIndex('coin_transactions', 'ct_user_type_id_idx'));
        $this->assertTrue(Schema::hasIndex('users', 'users_status_type_idx'));
    }
}
