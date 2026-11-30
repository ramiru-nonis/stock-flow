<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Currency
    |--------------------------------------------------------------------------
    |
    | Prices are stored in the base currency only. The display currency is an
    | on-the-fly approximation using ExchangeRate-API and is never persisted.
    |
    */

    'currency' => [
        'base' => env('SHOP_BASE_CURRENCY', 'LKR'),
        'display' => env('SHOP_DISPLAY_CURRENCY', 'USD'),
    ],

    // Timestamps are stored in UTC and shown (and date-filtered) in this zone.
    'timezone' => env('SHOP_TIMEZONE', 'Asia/Colombo'),

    'per_page' => 10,

    // How long dashboard counts may be cached (seconds). They are also flushed
    // immediately whenever products, categories or stock change.
    'stats_cache_ttl' => 600,

    // Upper limit for a single stock movement, to catch obvious typing errors.
    'max_movement_quantity' => 1_000_000,

    // Lifetime of tokens issued by POST /api/tokens.
    'api_token_ttl_days' => (int) env('API_TOKEN_TTL_DAYS', 30),

    // DEVELOPMENT ONLY: password given to the seeded demo accounts. The demo
    // seeder refuses to run when APP_ENV=production.
    'demo_password' => env('DEMO_USER_PASSWORD', 'password'),

];
