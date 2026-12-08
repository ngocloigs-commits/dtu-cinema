<?php

// Force isolation before Laravel can load the local environment or a config cache.
foreach ([
    'APP_ENV' => 'testing',
    'APP_URL' => 'http://localhost',
    'APP_CONFIG_CACHE' => __DIR__.'/../.runtime/unused-test-config.php',
    'DB_URL' => '',
    'DB_CONNECTION' => 'sqlite',
    'DB_DATABASE' => ':memory:',
    'CACHE_STORE' => 'array',
    'SESSION_DRIVER' => 'array',
    'MAIL_MAILER' => 'array',
    'QUEUE_CONNECTION' => 'null',
    'LOG_CHANNEL' => 'stderr',
    'SEPAY_MODE' => 'live',
    'SEPAY_CHECKOUT_ENABLED' => 'true',
    'SEPAY_API_BASE_URL' => '',
    'SEPAY_API_TOKEN' => 'test-fixture-only-token',
    'SEPAY_WEBHOOK_SECRET' => 'test-fixture-only-hmac-secret-long-enough',
    'SEPAY_ACCOUNT_NUMBER' => '0000000000',
    'SEPAY_BANK_ACCOUNT_ID' => 'f9e8d7c6-b5a4-4210-9edc-ba0987654321',
    'SEPAY_BANK_BRAND_NAME' => 'MBBank',
    'SEPAY_ACCOUNT_HOLDER' => 'TEST FIXTURE',
] as $name => $value) {
    putenv($name.'='.$value);
    $_ENV[$name] = $value;
    $_SERVER[$name] = $value;
}

require __DIR__.'/../vendor/autoload.php';
