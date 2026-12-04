<?php
return [
    'timezone' => 'Asia/Phnom_Penh',
    'telegram_token' => env('TELEGRAM_BOT_TOKEN'),
    'test_enabled' => env('TELEGRAM_TEST_ENABLED', false),
    'test_chat_ids' => array_filter(explode(',', env('TELEGRAM_TEST_CHAT_IDS', ''))),
    'production_enabled' => env('TELEGRAM_PRODUCTION_ENABLED', false),
    'production_chat_id' => (string) env('TELEGRAM_PRODUCTION_CHAT_ID', '-1005995187731'),
    'production_name' => 'Jupiter Daily Signal',
    'telegram_url' => env('PUBLIC_TELEGRAM_URL'),
    'facebook_url' => env('PUBLIC_FACEBOOK_URL'),
    'referral_url' => env('BROKER_REFERRAL_URL'),
    'scheduling_enabled' => env('RECAP_SCHEDULING_ENABLED', false),
];
