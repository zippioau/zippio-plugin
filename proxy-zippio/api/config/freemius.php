<?php

return [
    'product_id' => (int) env('FREEMIUS_PRODUCT_ID', 0),

    'api' => [
        'bearer_token' => env('FREEMIUS_API_BEARER_TOKEN', ''),
        'sandbox' => filter_var(env('FREEMIUS_API_SANDBOX', false), FILTER_VALIDATE_BOOLEAN),
        'base_url' => env('FREEMIUS_API_BASE_URL') ?: (
            filter_var(env('FREEMIUS_API_SANDBOX', false), FILTER_VALIDATE_BOOLEAN)
                ? 'https://sandbox-api.freemius.com'
                : 'https://api.freemius.com'
        ),
    ],
];
