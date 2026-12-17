<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Checkout Timeout (seconds)
    |--------------------------------------------------------------------------
    | Use 30 for instant/saved-card API calls, or 300-600 (5-10 min) for
    | Sri Lankan bank OTP card checkouts so users aren't timed out mid-OTP.
    */
    'timeout_seconds' => (int) env('CHECKOUT_TIMEOUT_SECONDS', 300),

    /*
    |--------------------------------------------------------------------------
    | Gateway API HTTP Request Timeout (seconds)
    |--------------------------------------------------------------------------
    | Hard network timeout when calling an online payment gateway from Laravel.
    */
    'gateway_http_timeout' => (int) env('CHECKOUT_GATEWAY_HTTP_TIMEOUT', 30),

    /*
    |--------------------------------------------------------------------------
    | Checkout Limits
    |--------------------------------------------------------------------------
    */
    'rate_limit_per_minute' => (int) env('CHECKOUT_RATE_LIMIT_PER_MIN', 10),
    'max_concurrent_pending' => (int) env('CHECKOUT_MAX_CONCURRENT', 10),

    /*
    |--------------------------------------------------------------------------
    | Payments Table Name (leave null to auto-detect subscription_payments / payments)
    |--------------------------------------------------------------------------
    */
    'payments_table' => env('CHECKOUT_PAYMENTS_TABLE'),

    /*
    |--------------------------------------------------------------------------
    | Public API Edge Cache Durations (seconds)
    |--------------------------------------------------------------------------
    */
    'api_public_max_age' => (int) env('API_PUBLIC_CACHE_MAX_AGE', 300),      // Browser: 5 min
    'api_public_s_maxage' => (int) env('API_PUBLIC_CACHE_S_MAXAGE', 600),   // Cloudflare Edge: 10 min

    /*
    |--------------------------------------------------------------------------
    | Telegram Alerts (reuses existing bot env vars if present)
    |--------------------------------------------------------------------------
    */
    'telegram_bot_token' => env('TELEGRAM_BOT_TOKEN'),
    'telegram_chat_id' => env('TELEGRAM_CHAT_ID'),
];
