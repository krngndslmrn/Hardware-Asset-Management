<?php

// Set ALLOWED_ORIGIN in .env to your frontend URL (e.g. http://localhost:5173). "*" is fine while testing.
return [
    'paths' => ['api/*'],
    'allowed_methods' => ['*'],
    'allowed_origins' => array_map('trim', explode(',', env('ALLOWED_ORIGIN', '*'))),
    'allowed_origins_patterns' => [],
    'allowed_headers' => ['*'],
    'exposed_headers' => [],
    'max_age' => 0,
    'supports_credentials' => false,
];
