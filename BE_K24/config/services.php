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

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'sepay' => [
        'mode' => env('SEPAY_MODE', 'off'),
        'checkout_enabled' => (bool) env('SEPAY_CHECKOUT_ENABLED', false),
        'demo_catalog' => (bool) env('RENDER_DEMO_CATALOG', false),
        'api_token' => env('SEPAY_API_TOKEN'),
        'webhook_secret' => env('SEPAY_WEBHOOK_SECRET'),
        'api_base_url' => env('SEPAY_API_BASE_URL'),
        'account_number' => env('SEPAY_ACCOUNT_NUMBER'),
        'account_holder' => env('SEPAY_ACCOUNT_HOLDER'),
        'bank_account_id' => env('SEPAY_BANK_ACCOUNT_ID'),
        'bank_brand_name' => env('SEPAY_BANK_BRAND_NAME'),
        'lookback_days' => env('SEPAY_TRANSACTION_LOOKBACK_DAYS', 7),
        'per_page' => env('SEPAY_TRANSACTION_PER_PAGE', 100),
    ],

];
