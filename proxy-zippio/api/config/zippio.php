<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Freemius install authentication (FIA)
    |--------------------------------------------------------------------------
    |
    | TTL for X-Zippio-Timestamp skew (seconds). Aligns with ServiceM8 connect
    | HMAC TTL unless unified elsewhere.
    |
    */
    'install_auth_ttl_seconds' => (int) env('ZIPPIO_INSTALL_AUTH_TTL_SECONDS', 300),

    'install_auth_cache_seconds' => (int) env('ZIPPIO_INSTALL_AUTH_CACHE_SECONDS', 120),

    'install_auth_replay_cache_seconds' => (int) env('ZIPPIO_INSTALL_AUTH_REPLAY_CACHE_SECONDS', 300),

    /*
    |--------------------------------------------------------------------------
    | Rate limiting (see throttle:proxy-tenant / proxy-ip)
    |--------------------------------------------------------------------------
    */
    'rate_limit_per_install_per_minute' => 60,
    'rate_limit_ip_per_minute' => 30,

    /*
    |--------------------------------------------------------------------------
    | Freemius product (proxy-only; never ship to plugin ZIP)
    |--------------------------------------------------------------------------
    |
    | FREEMIUS_PRODUCT_ID must match the plugin ZIPPIO_FS_ID.
    | Install/license API calls use FREEMIUS_API_BEARER_TOKEN (config/freemius.php).
    |
    */
    'freemius' => [
        'product_id' => env('FREEMIUS_PRODUCT_ID'),
    ],
];
