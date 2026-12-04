<?php

namespace App\Services;

use App\Contracts\ChatResponseProvider;

/** The provider may frame a public answer; it cannot replace any of its facts. */
final class GuardedChatResponse
{
    public function __construct(private ChatResponseProvider $provider)
    {
    }

    public function apply(array $response): array
    {
        $reply = $response['reply'] ?? null;
        if (($response['status'] ?? null) !== true || ($response['handled'] ?? null) !== true
            || !in_array($response['intent'] ?? null, ApiChatResponseProvider::INTENTS, true)
            || ($response['data']['source'] ?? null) !== 'database'
            || !$this->isPublicData($response['data'])
            || !is_string($reply) || trim($reply) === '' || strlen($reply) > 2048) {
            return $response;
        }

        try {
            $candidate = $this->provider->render($response['intent'], ['fact_lines' => [$reply]]);
        } catch (\Throwable) {
            return $response;
        }
        $allowed = [
            $reply,
            ApiChatResponseProvider::INTRO."\n".$reply,
            $reply."\n".ApiChatResponseProvider::CLOSING,
            ApiChatResponseProvider::INTRO."\n".$reply."\n".ApiChatResponseProvider::CLOSING,
        ];
        if (is_string($candidate) && in_array($candidate, $allowed, true)) {
            $response['reply'] = $candidate;
        }

        return $response;
    }

    private function isPublicData(array $data): bool
    {
        if (array_diff(array_keys($data), ['source', 'captured_at', 'movies', 'mode', 'truncated', 'showtimes', 'date_from', 'date_to', 'price_groups']) !== []) {
            return false;
        }
        $forbidden = ['password', 'token', 'api_key', 'secret', 'email', 'phone', 'so_dien_thoai', 'cccd',
            'customer_id', 'id_khach_hang', 'id_don_hang', 'ma_don_hang', 'ma_ve', 'hash_reset', 'hash_active', 'orders'];
        $walk = function (array $values) use (&$walk, $forbidden): bool {
            foreach ($values as $key => $value) {
                if (is_string($key) && in_array(strtolower($key), $forbidden, true)) return false;
                if (is_array($value) && !$walk($value)) return false;
                if (is_object($value) || is_resource($value)) return false;
            }
            return true;
        };

        return $walk($data);
    }
}
