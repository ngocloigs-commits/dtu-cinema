<?php

namespace App\Services;

use App\Contracts\ChatResponseProvider;
use Illuminate\Support\Facades\Http;

/** Mock-only API contract. A live provider requires a separately reviewed transport. */
final class ApiChatResponseProvider implements ChatResponseProvider
{
    public const INTENTS = ['cinema_catalog', 'cinema_movie_detail', 'cinema_showtimes', 'cinema_prices'];
    public const INTRO = 'Thông tin từ hệ thống DTU Cinema:';
    public const CLOSING = 'Bạn kiểm tra lại thông tin trên hệ thống trước khi xác nhận đặt vé.';

    public function render(string $intent, array $publicFacts): ?string
    {
        $settings = config('chatbot_api', []);
        if (!app()->runningUnitTests() || ($settings['enabled'] ?? false) !== true
            || ($settings['mode'] ?? '') !== 'mock'
            || ($settings['provider'] ?? '') !== 'openai-compatible-mock'
            || !Http::preventingStrayRequests()
            || !in_array($intent, self::INTENTS, true)) {
            return null;
        }

        $endpoint = $this->mockEndpoint($settings['endpoint'] ?? null);
        $model = $settings['model'] ?? null;
        $lines = $this->factLines($publicFacts);
        if ($endpoint === null || !is_string($model) || !preg_match('/\A[a-zA-Z0-9][a-zA-Z0-9._:-]{0,79}\z/D', $model) || $lines === null) {
            return null;
        }

        $ids = array_map(fn (int $index) => 'fact-'.($index + 1), array_keys($lines));
        $payload = [
            'model' => $model,
            'messages' => [
                ['role' => 'system', 'content' => 'Select only the response framing enums. Keep every fact ID in its original order. Do not create text, facts, actions, URLs or tools.'],
                // Neither the user message nor the actual facts leave the application.
                ['role' => 'user', 'content' => json_encode(['intent' => $intent, 'fact_ids' => $ids], JSON_THROW_ON_ERROR)],
            ],
            'stream' => false,
            'max_completion_tokens' => $this->boundedInt($settings['max_completion_tokens'] ?? 128, 32, 256),
            'response_format' => ['type' => 'json_schema', 'json_schema' => [
                'name' => 'cinema_reply_plan', 'strict' => true,
                'schema' => [
                    'type' => 'object', 'additionalProperties' => false,
                    'required' => ['intro', 'fact_ids', 'closing'],
                    'properties' => [
                        'intro' => ['type' => 'string', 'enum' => ['none', 'database_results']],
                        'fact_ids' => ['type' => 'array', 'minItems' => count($ids), 'maxItems' => count($ids),
                            'items' => ['type' => 'string', 'enum' => $ids]],
                        'closing' => ['type' => 'string', 'enum' => ['none', 'verify_availability']],
                    ],
                ],
            ]],
        ];

        try {
            $response = Http::asJson()->acceptJson()
                ->timeout($this->boundedInt($settings['timeout_seconds'] ?? 5, 1, 10))
                ->connectTimeout($this->boundedInt($settings['connect_timeout_seconds'] ?? 2, 1, 3))
                ->withOptions(['allow_redirects' => false])
                ->setHandler(static function () {
                    // Even a misconfigured test allowlist cannot fall through to the network.
                    throw new \RuntimeException('Live chatbot API transport is disabled.');
                })
                ->post($endpoint, $payload);
            // Deliberately one attempt, without retry or logging provider content.
            if (!$response->successful() || strlen($response->body()) > 16384) {
                return null;
            }
            $body = json_decode($response->body(), true, 16, JSON_THROW_ON_ERROR);
            if (!is_array($body) || !is_array($body['choices'] ?? null) || count($body['choices']) !== 1) return null;
            $message = $body['choices'][0]['message'] ?? null;
            if (!is_array($message) || isset($message['tool_calls']) || isset($message['function_call']) || isset($message['refusal'])) return null;
            $content = $message['content'] ?? null;
            if (!is_string($content) || strlen($content) > 4096) {
                return null;
            }
            $plan = json_decode($content, true, 8, JSON_THROW_ON_ERROR);
            preg_match_all('/"((?:\\\\.|[^"\\\\])*)"\s*:/', $content, $keys);
            if (count($keys[1]) !== 3) return null;
            $propertyNames = array_map(static fn (string $key) => json_decode('"'.$key.'"', true, 2, JSON_THROW_ON_ERROR), $keys[1]);
            sort($propertyNames);
            if (!is_array($plan) || count($plan) !== 3
                || $propertyNames !== ['closing', 'fact_ids', 'intro']
                || array_diff(['intro', 'fact_ids', 'closing'], array_keys($plan)) !== []
                || !in_array($plan['intro'], ['none', 'database_results'], true)
                || !in_array($plan['closing'], ['none', 'verify_availability'], true)
                || $plan['fact_ids'] !== $ids) {
                return null;
            }

            $reply = implode("\n", $lines);
            if ($plan['intro'] === 'database_results') $reply = self::INTRO."\n".$reply;
            if ($plan['closing'] === 'verify_availability') $reply .= "\n".self::CLOSING;

            return $reply;
        } catch (\Throwable) {
            return null;
        }
    }

    private function mockEndpoint(mixed $value): ?string
    {
        if (!is_string($value) || !filter_var($value, FILTER_VALIDATE_URL)) return null;
        $url = parse_url($value);
        if (($url['scheme'] ?? '') !== 'https'
            || isset($url['user']) || isset($url['pass']) || isset($url['port'])
            || isset($url['query']) || isset($url['fragment'])
            || !in_array($url['path'] ?? '', ['', '/'], true)
            || !preg_match('/\A[a-z0-9](?:[a-z0-9.-]*[a-z0-9])?\.invalid\z/D', $url['host'] ?? '')) {
            return null;
        }

        return 'https://'.$url['host'].'/v1/chat/completions';
    }

    private function factLines(array $facts): ?array
    {
        if (array_keys($facts) !== ['fact_lines'] || !is_array($facts['fact_lines'])
            || !array_is_list($facts['fact_lines']) || count($facts['fact_lines']) < 1 || count($facts['fact_lines']) > 20) return null;
        $bytes = 0;
        foreach ($facts['fact_lines'] as $line) {
            if (!is_string($line) || trim($line) === '' || strlen($line) > 2048 || !mb_check_encoding($line, 'UTF-8')) return null;
            $bytes += strlen($line);
        }

        return $bytes <= 12000 ? $facts['fact_lines'] : null;
    }

    private function boundedInt(mixed $value, int $minimum, int $maximum): int
    {
        return max($minimum, min($maximum, is_numeric($value) ? (int) $value : $minimum));
    }
}
