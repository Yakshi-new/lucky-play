<?php

return [
    'platform_name' => env('APP_NAME', 'LuckyPlay'),
    'display_timezone' => env('LUCKYPLAY_TIMEZONE', 'Asia/Kolkata'),
    'coin_name' => 'Lucky Coins',
    'guest_fingerprint_key' => env('LUCKYPLAY_GUEST_FINGERPRINT_KEY') ?: env('APP_KEY', ''),

    // Strict Free-to-Play Non-Gambling Flags
    'real_money_gambling' => false,
    'real_money_deposits' => false,
    'cash_withdrawals' => false,
    'redeemable_coins' => false,
    'peer_to_peer_transfers' => false,
    'require_admin_referral' => (bool) env('LUCKYPLAY_REQUIRE_ADMIN_REFERRAL', true),
    'seed_house_club' => (bool) env('LUCKYPLAY_SEED_HOUSE_CLUB', true),
    'default_referral_code' => env('LUCKYPLAY_DEFAULT_REFERRAL_CODE', 'LPCLUB01'),

    'super_admin' => [
        'path' => trim((string) env('LUCKYPLAY_SUPER_ADMIN_PATH', 'super-admin'), '/'),
        'email' => env('LUCKYPLAY_SUPER_ADMIN_EMAIL', env('LUCKYPLAY_ADMIN_EMAIL')),
        'login_url' => env('LUCKYPLAY_SUPER_ADMIN_LOGIN_URL'),
        'sync_single' => (bool) env('LUCKYPLAY_SYNC_SINGLE_SUPER_ADMIN', false),
    ],
    'admin_login_url' => env('LUCKYPLAY_ADMIN_LOGIN_URL'),

    'wallet' => [
        'initial_guest_coins' => (int) env('LUCKYPLAY_GUEST_COINS', 0),
        'email_verification_bonus' => (int) env('LUCKYPLAY_VERIFIED_BONUS', 0),
        'join_bonus_coins' => (int) env('LUCKYPLAY_JOIN_BONUS_COINS', 100),
        'daily_reward_coins' => (int) env('LUCKYPLAY_DAILY_REWARD', 100),
        'default_min_entry' => (int) env('LUCKYPLAY_MIN_ENTRY', 10),
        'default_max_entry' => (int) env('LUCKYPLAY_MAX_ENTRY', 5000),
    ],

    'player_referrals' => [
        'enabled' => (bool) env('LUCKYPLAY_PLAYER_REFERRAL_ENABLED', true),
        'bonus_coins' => (int) env('LUCKYPLAY_PLAYER_REFERRAL_BONUS_COINS', 50),
        'daily_cap' => (int) env('LUCKYPLAY_PLAYER_REFERRAL_DAILY_CAP', 10),
    ],

    'otp' => [
        'length' => 6,
        'expiry_minutes' => 5,
        'resend_wait_seconds' => 60,
        'max_attempts' => 5,
    ],

    'rounds' => [
        'duration_seconds' => 60,
        // Never allow admin live overrides in production or staging
        'allow_test_result_override' => (bool) env('LUCKYPLAY_TEST_RESULT_OVERRIDE', false),
    ],

    'cache' => [
        'games_ttl_seconds' => 300,
        'active_round_ttl_seconds' => 55,
        'leaderboard_ttl_seconds' => 60,
        'settings_ttl_seconds' => 300,
    ],
];
