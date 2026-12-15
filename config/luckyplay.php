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

    'wallet' => [
        'initial_guest_coins' => (int) env('LUCKYPLAY_GUEST_COINS', 500),
        'email_verification_bonus' => (int) env('LUCKYPLAY_VERIFIED_BONUS', 2000),
        'daily_reward_coins' => (int) env('LUCKYPLAY_DAILY_REWARD', 100),
        'default_min_entry' => (int) env('LUCKYPLAY_MIN_ENTRY', 10),
        'default_max_entry' => (int) env('LUCKYPLAY_MAX_ENTRY', 5000),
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
