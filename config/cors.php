<?php

/*
| CORS: which other websites may call the API from a browser.
| The Flutter app is not a browser and is not affected by CORS.
| Set CORS_ALLOWED_ORIGINS in .env to a comma separated list, e.g.
| CORS_ALLOWED_ORIGINS=https://auracinema.lk,https://www.auracinema.lk
| Default: only this site's own APP_URL (no "*").
*/
return [
    'paths' => ['api/*'],

    'allowed_methods' => ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'],

    'allowed_origins' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('CORS_ALLOWED_ORIGINS', (string) env('APP_URL', 'http://localhost')))
    ))),

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['Content-Type', 'Authorization', 'Accept', 'X-Requested-With', 'X-API-Key'],

    'exposed_headers' => [],

    'max_age' => 600,

    'supports_credentials' => false,
];
