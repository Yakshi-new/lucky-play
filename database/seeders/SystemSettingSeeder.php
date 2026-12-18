<?php

namespace Database\Seeders;

use App\Modules\Admin\Models\SystemSetting;
use Illuminate\Database\Seeder;

class SystemSettingSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            ['key' => 'guest_initial_coins', 'value' => '0', 'value_type' => 'int', 'group' => 'coins', 'description' => 'Initial coins granted to guest devices (disabled in admin-referral mode)'],
            ['key' => 'registration_bonus_coins', 'value' => '0', 'value_type' => 'int', 'group' => 'coins', 'description' => 'Legacy email conversion bonus coins'],
            ['key' => 'join_bonus_coins', 'value' => (string) config('luckyplay.wallet.join_bonus_coins', 100), 'value_type' => 'int', 'group' => 'coins', 'description' => 'One-time welcome join credit granted to newly registered players'],
            ['key' => 'daily_reward_coins', 'value' => '100', 'value_type' => 'int', 'group' => 'coins', 'description' => 'Daily virtual coin reward per Asia/Kolkata day'],
            ['key' => 'player_referral_enabled', 'value' => config('luckyplay.player_referrals.enabled', true) ? 'true' : 'false', 'value_type' => 'bool', 'group' => 'referrals', 'description' => 'Allow players to invite friends using their personal referral code'],
            ['key' => 'player_referral_bonus_coins', 'value' => (string) config('luckyplay.player_referrals.bonus_coins', 50), 'value_type' => 'int', 'group' => 'referrals', 'description' => 'Single-level reward credited to referring player after invitee places first game entry'],
            ['key' => 'player_referral_daily_cap', 'value' => (string) config('luckyplay.player_referrals.daily_cap', 10), 'value_type' => 'int', 'group' => 'referrals', 'description' => 'Maximum player referral bonuses credited per referrer per Asia/Kolkata day'],
            ['key' => 'maintenance_mode', 'value' => 'false', 'value_type' => 'bool', 'group' => 'platform', 'description' => 'Global maintenance flag exposed in remote app config'],
            ['key' => 'android_min_version_code', 'value' => '1', 'value_type' => 'int', 'group' => 'mobile', 'description' => 'Minimum supported Android app version code'],
            ['key' => 'support_email', 'value' => 'support@luckyplay.local', 'value_type' => 'string', 'group' => 'platform', 'description' => 'Public support contact email'],
        ];

        foreach ($settings as $item) {
            SystemSetting::query()->updateOrCreate(['key' => $item['key']], $item);
        }
    }
}
