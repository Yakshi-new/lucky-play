<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Modules\Admin\Models\SystemSetting;
use App\Modules\Admin\Services\ReferralService;
use App\Modules\Games\Services\GameCacheService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AppConfigController extends Controller
{
    public function __invoke(Request $request, GameCacheService $gameCacheService, ReferralService $referralService): JsonResponse
    {
        $games = $gameCacheService->getGamesCatalog();
        $houseAdmin = $referralService->resolveDefaultHouseAdmin();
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
                'require_admin_referral' => (bool) config('luckyplay.require_admin_referral', true),
                'default_referral_code' => $houseAdmin?->referral_code,
                'auth_methods' => ['phone', 'email_otp'],
            ],
            'bonuses' => [
                'guest_initial_coins' => 0,
                'registration_bonus_coins' => 0,
                'join_bonus_coins' => (int) SystemSetting::getValue('join_bonus_coins', config('luckyplay.wallet.join_bonus_coins', 100)),
                'daily_reward_coins' => (int) SystemSetting::getValue('daily_reward_coins', 100),
                'player_referral_enabled' => $referralService->playerReferralsEnabled(),
                'player_referral_bonus_coins' => (int) SystemSetting::getValue('player_referral_bonus_coins', config('luckyplay.player_referrals.bonus_coins', 50)),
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
