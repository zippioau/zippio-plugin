<?php

return [
    'paths' => ['api/*', 'widget/*'],
    'allowed_methods' => ['*'],
    'allowed_origins' => array_values(array_filter(array_map(
        'trim',
        explode(',', env('FRONTEND_URL', 'http://localhost:8200'))
    ))),
    'allowed_origins_patterns' => [],
    'allowed_headers' => ['*', 'X-API-Key'],
    'exposed_headers' => [],
    'max_age' => 0,
    'supports_credentials' => true,
];
