<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Regional Shipping & Payment Feature Flags
    |--------------------------------------------------------------------------
    |
    | Control visibility of India-specific shipping carriers (e.g. Shiprocket)
    | and payment gateways (PhonePe, Razorpay) without deleting code.
    |
    */
    'show_india_shipping' => filter_var(env('SHOW_INDIA_SHIPPING', false), FILTER_VALIDATE_BOOLEAN),
    'show_india_gateways' => filter_var(env('SHOW_INDIA_GATEWAYS', false), FILTER_VALIDATE_BOOLEAN),

    /*
    |--------------------------------------------------------------------------
    | Multi-Region Storefront Configuration
    |--------------------------------------------------------------------------
    |
    | Default fallback region ISO code, cookie persistence settings, and
    | trusted CDN / proxy country headers used for IP geolocation fallback.
    |
    */
    'default_region_code' => strtoupper((string) env('DEFAULT_STORE_REGION', 'EG')),
    'region_cookie_name' => (string) env('STORE_REGION_COOKIE', 'mq_store_region'),
    'region_cookie_days' => (int) env('STORE_REGION_COOKIE_DAYS', 90),
    'geoip_header_names' => [
        'CF-IPCountry',
        'X-Country-Code',
        'CloudFront-Viewer-Country',
        'X-AppEngine-Country',
    ],
];
