<?php

return [
    'client_id' => env('GOOGLE_CLIENT_ID', ''),
    'allowed_origins' => array_values(array_filter(array_map('trim', explode(',', env(
        'GOOGLE_ALLOWED_ORIGINS', 'http://localhost:5173,http://127.0.0.1:5173'
    ))))),
    'cookie_secure' => (bool) env('GOOGLE_COOKIE_SECURE', env('APP_ENV') === 'production'),
    'cookie_same_site' => env('GOOGLE_COOKIE_SAME_SITE', 'lax'),
    'session_minutes' => 60 * 24 * 7,
    'flow_minutes' => 10,
];
