<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Modules\Admin\Models\SystemSetting;
use App\Modules\Games\Services\GameCacheService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AppConfigController extends Controller
{
    public function __invoke(Request $request, GameCacheService $gameCacheService): JsonResponse
    {
        $games = $gameCacheService->getGamesCatalog();
        $reverbEnabled = config('broadcasting.default') === 'reverb';
        $configuredHost = (string) config('broadcasting.connections.reverb.options.host');
        $reverbHost = in_array($configuredHost, ['', 'localhost', '127.0.0.1', '0.0.0.0'], true)
            ? $request->getHost()
            : $configuredHost;

        return response()->json([
            'app' => [
                'name' => config('luckyplay.platform_name'),
                'version' => '1.0.0',
                'min_android_version_code' => (int) SystemSetting::getValue('android_min_version_code', 1),
                'maintenance_mode' => (bool) SystemSetting::getValue('maintenance_mode', false),
                'display_timezone' => config('luckyplay.display_timezone', 'Asia/Kolkata'),
                'real_money_gambling' => false,
                'coin_name' => config('luckyplay.coin_name', 'Lucky Coins'),
                'support_email' => SystemSetting::getValue('support_email', 'support@luckyplay.local'),
            ],
            'bonuses' => [
                'guest_initial_coins' => (int) SystemSetting::getValue('guest_initial_coins', 500),
                'registration_bonus_coins' => (int) SystemSetting::getValue('registration_bonus_coins', 2000),
                'daily_reward_coins' => (int) SystemSetting::getValue('daily_reward_coins', 100),
            ],
            'reverb' => [
                'enabled' => $reverbEnabled,
                'app_key' => $reverbEnabled ? config('broadcasting.connections.reverb.key') : null,
                'host' => $reverbEnabled ? $reverbHost : null,
                'port' => (int) config('broadcasting.connections.reverb.options.port', 8080),
                'scheme' => config('broadcasting.connections.reverb.options.scheme', 'http'),
            ],
            'games_count' => $games->count(),
            'server_time_utc' => now()->toIso8601ZuluString(),
            'server_time_ist' => now()->setTimezone('Asia/Kolkata')->toIso8601String(),
        ]);
    }
}
