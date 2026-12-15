<?php

namespace Database\Seeders;

use App\Modules\Admin\Models\SystemSetting;
use Illuminate\Database\Seeder;

class SystemSettingSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            ['key' => 'guest_initial_coins', 'value' => '500', 'value_type' => 'int', 'group' => 'coins', 'description' => 'One-time virtual coins granted to new guest devices'],
            ['key' => 'registration_bonus_coins', 'value' => '2000', 'value_type' => 'int', 'group' => 'coins', 'description' => 'One-time bonus coins granted upon email OTP verification'],
            ['key' => 'daily_reward_coins', 'value' => '100', 'value_type' => 'int', 'group' => 'coins', 'description' => 'Daily virtual coin reward per Asia/Kolkata day'],
            ['key' => 'maintenance_mode', 'value' => 'false', 'value_type' => 'bool', 'group' => 'platform', 'description' => 'Global maintenance flag exposed in remote app config'],
            ['key' => 'android_min_version_code', 'value' => '1', 'value_type' => 'int', 'group' => 'mobile', 'description' => 'Minimum supported Android app version code'],
            ['key' => 'support_email', 'value' => 'support@luckyplay.local', 'value_type' => 'string', 'group' => 'platform', 'description' => 'Public support contact email'],
        ];

        foreach ($settings as $item) {
            SystemSetting::query()->updateOrCreate(['key' => $item['key']], $item);
        }
    }
}
