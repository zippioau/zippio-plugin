<?php

return [
    // SPA settings/auth only — public Zia website routes use ZiaWebsiteCors + marketing_cors_origins.
    'paths' => [
        'api/auth/*',
        'api/profile',
        'api/profile/*',
        'api/users/*',
        'api/google-api-dashboard/*',
        'api/google-api-settings',
        'api/google-api-settings/*',
        'api/servicem8-settings',
        'api/servicem8-settings/*',
        'api/smtp-settings',
        'api/smtp-settings/*',
        'api/proxy-alert-settings',
        'api/proxy-alert-settings/*',
        'api/zia-settings',
        'api/zia-settings/*',
        'api/zia-knowledge-packs',
        'api/zia-knowledge-packs/*',
        'api/zia-servicem8-connection',
        'api/zia-servicem8-connection/*',
        'widget/*',
    ],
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
