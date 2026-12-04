<?php

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

/** Explicitly configured transport; interpretation and validation are shared with the mock. */
final class LiveChatIntentProvider extends ApiChatIntentProvider
{
    protected function eligible(array $settings): bool
    {
        return ($settings['enabled'] ?? false) === true && ($settings['intent_enabled'] ?? false) === true
            && ($settings['mode'] ?? '') === 'live' && ($settings['provider'] ?? '') === 'openai-compatible'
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
        return $origin.'/v1/chat/completions';
    }

    protected function request(array $settings): PendingRequest
    {
        return Http::asJson()->acceptJson()->withToken($settings['api_key'])
            ->timeout($this->boundedInt($settings['timeout_seconds'] ?? 15, 1, 30))
            ->connectTimeout($this->boundedInt($settings['connect_timeout_seconds'] ?? 5, 1, 5))
            ->withOptions(['allow_redirects' => false, 'verify' => true]);
    }
}
