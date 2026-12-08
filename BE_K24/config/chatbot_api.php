<?php

$settings = [
    'enabled' => env('CHATBOT_API_ENABLED', false),
    'intent_enabled' => env('CHATBOT_API_INTENT_ENABLED', false),
    'mode' => env('CHATBOT_API_MODE', 'disabled'),
    'provider' => env('CHATBOT_API_PROVIDER', ''),
    'endpoint' => env('CHATBOT_API_ENDPOINT', ''),
    'model' => env('CHATBOT_API_MODEL', 'gpt-5.6-terra'),
    'timeout_seconds' => 5,
    'connect_timeout_seconds' => 2,
    'max_completion_tokens' => 128,
    'intent_max_completion_tokens' => 512,
    'api_key' => env('CHATBOT_API_KEY', ''),
    'approved_origin' => env('CHATBOT_API_APPROVED_ORIGIN', ''),
    'rate_limit_per_minute' => env('CHATBOT_API_RATE_LIMIT_PER_MINUTE', 5),
    'rate_limit_per_day' => env('CHATBOT_API_RATE_LIMIT_PER_DAY', 100),
    'log_events' => env('CHATBOT_API_LOG_EVENTS', false),
];

// Keep the existing private-file override for local environments.
if (getenv('APP_ENV') !== 'testing' && !app()->runningUnitTests()
    && is_file($path = base_path('.runtime/chatbot-api-private.json'))) {
    $private = json_decode(file_get_contents($path), true);
    if (is_array($private)) {
        $settings = array_replace($settings, array_intersect_key($private, $settings));
    }
}

return $settings;
