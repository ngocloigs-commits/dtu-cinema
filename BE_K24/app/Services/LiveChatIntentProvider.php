<?php

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;

/** Explicitly configured transport; interpretation and validation are shared with the mock. */
final class LiveChatIntentProvider extends ApiChatIntentProvider
{
    private const GROQ_ORIGIN = 'https://api.groq.com';
    private const GROQ_MODEL = 'openai/gpt-oss-20b';
    private const MINUTE_LIMIT_KEY = 'dtucinema:chatbot-upstream:minute';
    private const DAY_LIMIT_KEY = 'dtucinema:chatbot-upstream:day';

    protected function eligible(array $settings): bool
    {
        return ($settings['enabled'] ?? false) === true && ($settings['intent_enabled'] ?? false) === true
            && ($settings['mode'] ?? '') === 'live'
            && in_array($settings['provider'] ?? '', ['openai-compatible', 'groq'], true)
            && is_string($settings['api_key'] ?? null) && trim($settings['api_key']) !== '';
    }

    protected function endpoint(mixed $value): ?string
    {
        if (!is_string($value) || !filter_var($value, FILTER_VALIDATE_URL)) return null;
        $parts = parse_url($value);
        if (($parts['scheme'] ?? '') !== 'https'
            || isset($parts['user']) || isset($parts['pass']) || isset($parts['query']) || isset($parts['fragment'])
            || !in_array($parts['path'] ?? '', ['', '/'], true)) return null;
        $origin = rtrim($value, '/');
        if ($origin !== rtrim((string) config('chatbot_api.approved_origin'), '/')) return null;
        if (config('chatbot_api.provider') === 'groq') {
            return $origin === self::GROQ_ORIGIN ? self::GROQ_ORIGIN.'/openai/v1/chat/completions' : null;
        }
        return $origin.'/v1/chat/completions';
    }

    protected function validModel(mixed $model, array $settings): bool
    {
        return $settings['provider'] === 'groq'
            ? $model === self::GROQ_MODEL
            : parent::validModel($model, $settings);
    }

    protected function reserveRequest(array $settings): bool
    {
        $minuteLimit = $this->boundedInt($settings['rate_limit_per_minute'] ?? 5, 1, 30);
        $dayLimit = $this->boundedInt($settings['rate_limit_per_day'] ?? 100, 1, 1000);

        if (RateLimiter::tooManyAttempts(self::MINUTE_LIMIT_KEY, $minuteLimit)
            || RateLimiter::tooManyAttempts(self::DAY_LIMIT_KEY, $dayLimit)) {
            return false;
        }

        // Check the atomic increment too, so simultaneous requests cannot pass the budget together.
        return RateLimiter::hit(self::MINUTE_LIMIT_KEY, 60) <= $minuteLimit
            && RateLimiter::hit(self::DAY_LIMIT_KEY, 86400) <= $dayLimit;
    }

    protected function preparePayload(array $payload, array $settings): array
    {
        if ($settings['provider'] !== 'groq') return $payload;

        // Use Groq's documented schema subset. The full constraints still apply on receipt.
        $schema = $payload['response_format']['json_schema']['schema'];
        $schema['properties'] = array_map(
            static fn (array $property) => array_intersect_key($property, ['type' => true, 'enum' => true]),
            $schema['properties'],
        );
        $payload['response_format']['json_schema']['schema'] = $schema;
        $payload['reasoning_effort'] = 'low';
        $payload['include_reasoning'] = false;
        return $payload;
    }

    protected function observe(array $settings, string $outcome, ?int $status = null): void
    {
        if (($settings['log_events'] ?? false) !== true) return;

        $context = ['provider' => $settings['provider'], 'outcome' => $outcome];
        if ($status !== null) $context['status'] = $status;
        try {
            Log::info('Chatbot upstream', $context);
        } catch (\Throwable) {
            // Logging is optional and must not affect the chat response.
        }
    }

    protected function request(array $settings): PendingRequest
    {
        return Http::asJson()->acceptJson()->withToken(trim($settings['api_key']))
            ->timeout($this->boundedInt($settings['timeout_seconds'] ?? 15, 1, 30))
            ->connectTimeout($this->boundedInt($settings['connect_timeout_seconds'] ?? 5, 1, 5))
            ->withOptions(['allow_redirects' => false, 'verify' => true]);
    }
}
