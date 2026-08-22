<?php

declare(strict_types=1);

return [
    'admin' => [
        'name' => env('ADMIN_NAME', 'PrintFlow Admin'),
        'email' => env('ADMIN_EMAIL', 'admin@printflow.test'),
        'password' => env('ADMIN_PASSWORD'),
    ],

    'passport' => [
        'token_ttl' => (int) env('PASSPORT_TOKEN_TTL', 60),
        'refresh_token_ttl' => (int) env('PASSPORT_REFRESH_TOKEN_TTL', 43200),
    ],

    'api_rate_limit' => (int) env('API_RATE_LIMIT', 60),
];
