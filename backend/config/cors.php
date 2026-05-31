<?php

$frontendUrls = array_values(array_unique(array_filter(array_map(
    'trim',
    explode(',', (string) env('FRONTEND_URLS', ''))
))));

if ($frontendUrls === []) {
    $isLocal = env('APP_ENV', 'production') === 'local';

    $frontendUrls = array_values(array_unique(array_filter([
        env('FRONTEND_URL', $isLocal ? 'http://localhost:5173' : null),
        $isLocal ? 'http://127.0.0.1:5173' : null,
    ])));
}

return [
    'paths' => ['api/*'],
    'allowed_methods' => ['*'],
    'allowed_origins' => $frontendUrls,
    'allowed_origins_patterns' => [],
    'allowed_headers' => ['*'],
    'exposed_headers' => [],
    'max_age' => 0,
    'supports_credentials' => false,
];
