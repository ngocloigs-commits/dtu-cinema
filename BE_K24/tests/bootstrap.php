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
] as $name => $value) {
    putenv($name.'='.$value);
    $_ENV[$name] = $value;
    $_SERVER[$name] = $value;
}

require __DIR__.'/../vendor/autoload.php';
