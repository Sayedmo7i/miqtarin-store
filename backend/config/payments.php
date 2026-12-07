<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Default Payment Gateways Configuration (Tabby, Tamara & Manual Methods)
    |--------------------------------------------------------------------------
    |
    | Runtime credentials stored in the `settings` table (`payment_method`)
    | override these defaults when configured via the Admin Panel.
    |
    */

    'tabby' => [
        'enabled' => (bool) env('TABBY_ENABLED', false),
        'mode' => env('TABBY_MODE', 'sandbox'),
        'merchant_code' => env('TABBY_MERCHANT_CODE', ''),
        'public_key' => env('TABBY_PUBLIC_KEY', ''),
        'secret_key' => env('TABBY_SECRET_KEY', ''),
        'webhook_secret' => env('TABBY_WEBHOOK_SECRET', ''),
        'currency' => env('TABBY_CURRENCY', 'SAR'),
        'installments_count' => (int) env('TABBY_INSTALLMENTS_COUNT', 4),
        'timeout' => (int) env('TABBY_HTTP_TIMEOUT', 15),
        'endpoints' => [
            'sandbox' => env('TABBY_SANDBOX_URL', 'https://api.tabby.ai/api/v2'),
            'production' => env('TABBY_PRODUCTION_URL', 'https://api.tabby.ai/api/v2'),
        ],
    ],

    'tamara' => [
        'enabled' => (bool) env('TAMARA_ENABLED', false),
        'mode' => env('TAMARA_MODE', 'sandbox'),
        'merchant_code' => env('TAMARA_MERCHANT_CODE', ''),
        'public_key' => env('TAMARA_PUBLIC_KEY', ''),
        'secret_key' => env('TAMARA_SECRET_KEY', ''),
        'notification_token' => env('TAMARA_NOTIFICATION_TOKEN', ''),
        'currency' => env('TAMARA_CURRENCY', 'SAR'),
        'installments_count' => (int) env('TAMARA_INSTALLMENTS_COUNT', 4),
        'timeout' => (int) env('TAMARA_HTTP_TIMEOUT', 15),
        'endpoints' => [
            'sandbox' => env('TAMARA_SANDBOX_URL', 'https://api-sandbox.tamara.co'),
            'production' => env('TAMARA_PRODUCTION_URL', 'https://api.tamara.co'),
        ],
    ],

    'manual' => [
        'icon_disk' => env('MANUAL_PAYMENT_DISK', 'public'),
        'icon_directory' => 'payment_methods/icons',
        'qr_directory' => 'payment_methods/qr_codes',
        'receipt_directory' => 'payment_methods/receipts',
        'max_image_kb' => (int) env('MANUAL_PAYMENT_IMAGE_MAX_KB', 2048),
        'max_receipt_kb' => (int) env('MANUAL_PAYMENT_RECEIPT_MAX_KB', 5120),
        'allowed_image_mimes' => ['jpg', 'jpeg', 'png', 'webp', 'svg'],
        'allowed_receipt_mimes' => ['jpg', 'jpeg', 'png', 'webp', 'pdf'],
    ],

    'policy' => [
        'known_gateways' => [
            'cod',
            'tabby',
            'tamara',
            'stripe',
            'paypal',
            'razorpay',
            'paystack',
            'phonepe',
            'direct_bank_transfer',
            'wallet',
        ],
        'online_gateways' => [
            'tabby',
            'tamara',
            'stripe',
            'paypal',
            'razorpay',
            'paystack',
            'phonepe',
        ],
    ],
];
