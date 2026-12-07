<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
        'scheme' => 'https',
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID') ?? '',
        'client_secret' => env('GOOGLE_CLIENT_SECRET') ?? '',
        'redirect' => env('GOOGLE_REDIRECT_URI') ?? "",
    ],

    'facebook' => [
        'client_id' => env('FACEBOOK_CLIENT_ID'),
        'client_secret' => env('FACEBOOK_CLIENT_SECRET'),
        'redirect' => env('FACEBOOK_REDIRECT_URI'),
    ],

    'bosta' => [
        'enabled' => (bool) env('BOSTA_ENABLED', false),
        'api_key' => env('BOSTA_API_KEY', ''),
        'account_id' => env('BOSTA_ACCOUNT_ID', ''),
        'environment' => env('BOSTA_ENVIRONMENT', 'staging'),
        'base_url' => env('BOSTA_BASE_URL'),
        'production_url' => env('BOSTA_PRODUCTION_URL', 'https://app.bosta.co/api/v2'),
        'staging_url' => env('BOSTA_STAGING_URL', 'https://stg-app.bosta.co/api/v2'),
        'webhook_secret' => env('BOSTA_WEBHOOK_SECRET', ''),
        'country_id' => env('BOSTA_COUNTRY_ID', '60e4482c7cb7d4bc4849c4d5'),
        'default_pickup_city' => env('BOSTA_PICKUP_CITY', 'Cairo'),
        'cities_cache_ttl' => (int) env('BOSTA_CITIES_CACHE_TTL', 86400),
        'timeout' => (int) env('BOSTA_TIMEOUT', 15),
        'retry_times' => (int) env('BOSTA_RETRY_TIMES', 3),
        'retry_sleep_ms' => (int) env('BOSTA_RETRY_SLEEP_MS', 200),
    ],

    'flextock' => [
        'enabled' => (bool) env('FLEXTOCK_ENABLED', false),
        'api_key' => env('FLEXTOCK_API_KEY', ''),
        'username' => env('FLEXTOCK_USERNAME', ''),
        'password' => env('FLEXTOCK_PASSWORD', ''),
        'environment' => env('FLEXTOCK_ENVIRONMENT', 'sandbox'),
        'base_url' => env('FLEXTOCK_BASE_URL'),
        'production_url' => env('FLEXTOCK_PRODUCTION_URL', 'https://api.flextock.com/api/v1'),
        'sandbox_url' => env('FLEXTOCK_SANDBOX_URL', 'https://sandbox.flextock.com/api/v1'),
        'webhook_secret' => env('FLEXTOCK_WEBHOOK_SECRET', ''),
        'default_warehouse' => env('FLEXTOCK_DEFAULT_WAREHOUSE', 'Cairo-FC-01'),
        'low_stock_threshold' => (int) env('FLEXTOCK_LOW_STOCK_THRESHOLD', 5),
        'auto_create_bosta_waybill' => (bool) env('FLEXTOCK_AUTO_CREATE_BOSTA_WAYBILL', true),
        'timeout' => (int) env('FLEXTOCK_TIMEOUT', 15),
        'retry_times' => (int) env('FLEXTOCK_RETRY_TIMES', 3),
        'retry_sleep_ms' => (int) env('FLEXTOCK_RETRY_SLEEP_MS', 200),
    ],
];
