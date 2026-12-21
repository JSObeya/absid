<?php

return [
    'organization_name' => 'Association of Benue Solar Installers and Dealers (ABSID)',
    'short_name' => 'ABSID',
    'display_timezone' => env('ABSID_DISPLAY_TIMEZONE', 'Africa/Lagos'),
    'currency' => env('ABSID_DEFAULT_CURRENCY', 'NGN'),
    'require_admin_2fa' => (bool) env('REQUIRE_ADMIN_2FA', false),

    'payments' => [
        'default_provider' => env('PAYMENT_DEFAULT_PROVIDER', 'paystack'),
        'sandbox_mode' => (bool) env('PAYMENT_SANDBOX_MODE', false),
        'paystack' => [
            'enabled' => (bool) env('PAYSTACK_ENABLED', true),
            'public_key' => env('PAYSTACK_PUBLIC_KEY', ''),
            'secret_key' => env('PAYSTACK_SECRET_KEY', ''),
            'webhook_secret' => env('PAYSTACK_WEBHOOK_SECRET', ''),
            'base_url' => env('PAYSTACK_BASE_URL', 'https://api.paystack.co'),
        ],
        'flutterwave' => [
            'enabled' => (bool) env('FLUTTERWAVE_ENABLED', false),
            'public_key' => env('FLUTTERWAVE_PUBLIC_KEY', ''),
            'secret_key' => env('FLUTTERWAVE_SECRET_KEY', ''),
            'webhook_hash' => env('FLUTTERWAVE_WEBHOOK_HASH', ''),
            'base_url' => env('FLUTTERWAVE_BASE_URL', 'https://api.flutterwave.com/v3'),
        ],
    ],

    'uploads' => [
        'max_kb' => 5120,
        'allowed_mimes' => ['application/pdf', 'image/jpeg', 'image/png'],
        'allowed_extensions' => ['pdf', 'jpg', 'jpeg', 'png'],
    ],

    'channels' => [
        'sms_enabled' => (bool) env('SMS_ENABLED', false),
        'whatsapp_enabled' => (bool) env('WHATSAPP_ENABLED', false),
    ],
];
