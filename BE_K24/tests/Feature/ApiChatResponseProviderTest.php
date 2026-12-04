<?php

namespace Tests\Feature;

use App\Contracts\ChatResponseProvider;
use App\Services\ApiChatResponseProvider;
use App\Services\DisabledChatProvider;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ApiChatResponseProviderTest extends TestCase
{
    private const ENDPOINT = 'https://provider.invalid/v1/chat/completions';

    protected function setUp(): void
    {
        parent::setUp();
        config(['chatbot_api' => [
            'enabled' => false,
            'mode' => 'disabled',
            'provider' => '',
            'endpoint' => '',
            'model' => 'gpt-5.6-luna',
            'timeout_seconds' => 5,
            'connect_timeout_seconds' => 2,
            'max_completion_tokens' => 128,
        ]]);
    }

    public function test_disabled_adapter_returns_null_without_touching_http_or_jobs(): void
    {
        Http::fake();
        $this->assertNull($this->adapter()->render('cinema_prices', $this->facts()));
        Http::assertNothingSent(); Mail::assertNothingSent(); Bus::assertNothingDispatched(); Queue::assertNothingPushed();
    }

    public function test_default_contract_remains_bound_to_disabled_provider(): void
    {
        $this->assertInstanceOf(DisabledChatProvider::class, app(ChatResponseProvider::class));
        $this->assertNull(app(ChatResponseProvider::class)->render('cinema_prices', $this->facts()));
    }

    public function test_valid_mock_plan_reconstructs_exact_server_lines_and_no_provider_prose(): void
    {
        $this->enableMock();
        $this->fakePlan($this->validPlan());
        $reply = $this->adapter()->render('cinema_prices', $this->facts());
        $this->assertSame(implode("\n", $this->facts()['fact_lines']), $reply);
        Http::assertSentCount(1);
    }

    #[DataProvider('allowedIntents')]
    public function test_each_supported_public_intent_can_render_in_mock_mode(string $intent): void
    {
        $this->enableMock(); $this->fakePlan($this->validPlan());
        $this->assertSame(implode("\n", $this->facts()['fact_lines']), $this->adapter()->render($intent, $this->facts()));
        Http::assertSentCount(1);
    }

    public static function allowedIntents(): array
    {
        return [['cinema_catalog'], ['cinema_movie_detail'], ['cinema_showtimes'], ['cinema_prices']];
    }

    public function test_known_framing_can_wrap_but_cannot_change_server_fact_order(): void
    {
        $this->enableMock();
        $this->fakePlan(['intro' => 'database_results', 'fact_ids' => ['fact-1', 'fact-2'], 'closing' => 'verify_availability']);
        $reply = $this->adapter()->render('cinema_prices', $this->facts());
        $this->assertIsString($reply);
        $this->assertStringContainsString(implode("\n", $this->facts()['fact_lines']), $reply);
        $this->assertGreaterThan(strlen(implode("\n", $this->facts()['fact_lines'])), strlen($reply));
        $this->assertStringNotContainsString('fact-1', $reply);
    }

    public function test_payload_has_only_intent_and_opaque_ids_not_facts_or_question_or_credentials(): void
    {
        $this->enableMock();
        $this->fakePlan($this->validPlan());
        $this->assertNotNull($this->adapter()->render('cinema_prices', $this->facts()));
        Http::assertSent(function (Request $request) {
            $this->assertSame(self::ENDPOINT, $request->url());
            $this->assertSame('POST', $request->method());
            $payload = $request->data();
            $encoded = json_encode($payload, JSON_UNESCAPED_UNICODE);
            $this->assertStringContainsString('cinema_prices', $encoded);
            $this->assertStringContainsString('fact-1', $encoded);
            $this->assertStringContainsString('fact-2', $encoded);
            foreach ($this->facts()['fact_lines'] as $line) $this->assertStringNotContainsString($line, $encoded);
            $this->assertStringNotContainsString('83.000', $encoded);
            $this->assertStringNotContainsString('Giá vé', $encoded);
            $this->assertFalse($request->hasHeader('Authorization'));
            $this->assertArrayNotHasKey('tools', $payload);
            $this->assertArrayNotHasKey('functions', $payload);
            $this->assertArrayNotHasKey('api_key', $payload);
            return true;
        });
    }

    #[DataProvider('invalidConfiguration')]
    public function test_invalid_configuration_is_inert(array $changes): void
    {
        $this->enableMock($changes);
        Http::fake();
        $this->assertNull($this->adapter()->render('cinema_prices', $this->facts()));
        Http::assertNothingSent();
    }

    public static function invalidConfiguration(): array
    {
        return [
            'disabled' => [['enabled' => false]],
            'disabled mode' => [['mode' => 'disabled']],
            'real mode forbidden' => [['mode' => 'live']],
            'wrong provider' => [['provider' => 'openai']],
            'missing provider' => [['provider' => '']],
            'http forbidden' => [['endpoint' => 'http://provider.invalid']],
            'real host forbidden' => [['endpoint' => 'https://api.example.com']],
            'localhost forbidden' => [['endpoint' => 'https://localhost']],
            'IP forbidden' => [['endpoint' => 'https://127.0.0.1']],
            'userinfo forbidden' => [['endpoint' => 'https://user:secret@provider.invalid']],
            'query forbidden' => [['endpoint' => 'https://provider.invalid?token=secret']],
            'fragment forbidden' => [['endpoint' => 'https://provider.invalid#token']],
            'path forbidden' => [['endpoint' => 'https://provider.invalid/v1']],
            'blank model' => [['model' => '']],
        ];
    }

    public function test_adapter_requires_preventing_stray_requests_even_with_mock_configuration(): void
    {
        $this->enableMock();
        Http::fake(); Http::preventStrayRequests(false);
        try {
            $this->assertNull($this->adapter()->render('cinema_prices', $this->facts()));
            Http::assertNothingSent();
        } finally {
            Http::preventStrayRequests();
        }
    }

    public function test_adapter_is_inert_outside_testing_environment(): void
    {
        $this->enableMock();
        Http::fake();
        $previous = app('env');
        app()->instance('env', 'production');
        try {
            $this->assertNull($this->adapter()->render('cinema_prices', $this->facts()));
            Http::assertNothingSent();
        } finally {
            app()->instance('env', $previous);
        }
    }

    #[DataProvider('invalidFacts')]
    public function test_invalid_public_fact_shape_returns_null_before_http(array $facts): void
    {
        $this->enableMock(); Http::fake();
        $this->assertNull($this->adapter()->render('cinema_prices', $facts));
        Http::assertNothingSent();
    }

    public static function invalidFacts(): array
    {
        return [
            'missing lines' => [[]],
            'empty lines' => [['fact_lines' => []]],
            'scalar lines' => [['fact_lines' => 'not-a-list']],
            'associative lines' => [['fact_lines' => ['named' => 'line']]],
            'non-string' => [['fact_lines' => [42]]],
            'blank line' => [['fact_lines' => ['   ']]],
            'line over 2048' => [['fact_lines' => [str_repeat('x', 2049)]]],
            'total over 12000' => [['fact_lines' => array_fill(0, 7, str_repeat('x', 1800))]],
            'more than 20' => [['fact_lines' => array_fill(0, 21, 'line')]],
            'unexpected question' => [['fact_lines' => ['line'], 'question' => 'untrusted question']],
            'unexpected customer' => [['fact_lines' => ['line'], 'customer_id' => 7]],
        ];
    }

    #[DataProvider('invalidIntents')]
    public function test_unknown_or_private_intent_returns_null_before_http(string $intent): void
    {
        $this->enableMock(); Http::fake();
        $this->assertNull($this->adapter()->render($intent, $this->facts()));
        Http::assertNothingSent();
    }

    public static function invalidIntents(): array
    {
        return [[''], ['movie_detail'], ['booking_guide'], ['export_customers'], ['cancel_order'], ['cinema_prices; DROP TABLE ves']];
    }

    #[DataProvider('invalidPlans')]
    public function test_untrusted_plan_cannot_add_drop_reorder_or_change_facts(array $plan): void
    {
        $this->enableMock(); $this->fakePlan($plan);
        $this->assertNull($this->adapter()->render('cinema_prices', $this->facts()));
        Http::assertSentCount(1);
    }

    public static function invalidPlans(): array
    {
        $valid = ['intro' => 'none', 'fact_ids' => ['fact-1', 'fact-2'], 'closing' => 'none'];
        return [
            'free prose' => [array_merge($valid, ['reply' => 'Vé chỉ 1 đồng'])],
            'fake price field' => [array_merge($valid, ['price' => 1])],
            'missing fact' => [array_replace($valid, ['fact_ids' => ['fact-1']])],
            'new fact' => [array_replace($valid, ['fact_ids' => ['fact-1', 'fact-2', 'fact-3']])],
            'reordered facts' => [array_replace($valid, ['fact_ids' => ['fact-2', 'fact-1']])],
            'duplicate fact' => [array_replace($valid, ['fact_ids' => ['fact-1', 'fact-1']])],
            'associative facts' => [array_replace($valid, ['fact_ids' => ['first' => 'fact-1', 'second' => 'fact-2']])],
            'numeric facts' => [array_replace($valid, ['fact_ids' => [1, 2]])],
            'invalid intro' => [array_replace($valid, ['intro' => 'Vé giá 1 đồng'])],
            'invalid closing' => [array_replace($valid, ['closing' => 'Book now by sending your password'])],
            'missing closing' => [['intro' => 'none', 'fact_ids' => ['fact-1', 'fact-2']]],
        ];
    }

    #[DataProvider('invalidResponseBodies')]
    public function test_malformed_or_empty_response_returns_null_without_retry(mixed $body): void
    {
        $this->enableMock();
        Http::fake([self::ENDPOINT => Http::response($body)]);
        $this->assertNull($this->adapter()->render('cinema_prices', $this->facts()));
        Http::assertSentCount(1);
    }

    public static function invalidResponseBodies(): array
    {
        return [
            'empty object' => [[]],
            'null content' => [['choices' => [['message' => ['content' => null]]]]],
            'bad inner json' => [['choices' => [['message' => ['content' => '{not-json']]]]],
            'free text' => [['choices' => [['message' => ['content' => 'Ticket price is 1 VND']]]]],
            'json scalar' => [['choices' => [['message' => ['content' => '42']]]]],
            'json null' => [['choices' => [['message' => ['content' => 'null']]]]],
            'empty choices' => [['choices' => []]],
        ];
    }

    public function test_tool_calls_and_duplicate_json_keys_are_rejected(): void
    {
        $this->enableMock();
        $responses = [
            ['choices' => [['message' => ['content' => json_encode($this->validPlan()), 'tool_calls' => [['function' => ['name' => 'execute_sql']]]]]]],
            ['choices' => [['message' => ['content' => '{"intro":"database_results","intro":"none","fact_ids":["fact-1","fact-2"],"closing":"none"}']]]],
        ];
        Http::fakeSequence(self::ENDPOINT)->push($responses[0])->push($responses[1]);
        foreach ($responses as $_) $this->assertNull($this->adapter()->render('cinema_prices', $this->facts()));
        Http::assertSentCount(2);
    }

    public function test_non_success_http_returns_null_with_single_attempt(): void
    {
        $this->enableMock(); Http::fake([self::ENDPOINT => Http::response(['error' => 'fixture failure'], 503)]);
        $this->assertNull($this->adapter()->render('cinema_prices', $this->facts()));
        Http::assertSentCount(1);
    }

    public function test_timeout_returns_null_without_retry(): void
    {
        $this->enableMock();
        $attempts = 0;
        Http::fake([self::ENDPOINT => function () use (&$attempts) {
            $attempts++;
            throw new \Illuminate\Http\Client\ConnectionException('Simulated fixture timeout');
        }]);
        $this->assertNull($this->adapter()->render('cinema_prices', $this->facts()));
        $this->assertSame(1, $attempts);
    }

    public function test_unmatched_fake_is_blocked_by_terminal_handler_even_when_host_is_allowed(): void
    {
        $this->enableMock();
        Http::fake(['https://different.invalid/*' => Http::response([])]);
        Http::allowStrayRequests([self::ENDPOINT]);
        $this->assertNull($this->adapter()->render('cinema_prices', $this->facts()));
        Http::assertNothingSent();
    }

    public function test_transport_limits_are_clamped_and_response_schema_is_closed(): void
    {
        $this->enableMock(['timeout_seconds' => 999, 'connect_timeout_seconds' => 999, 'max_completion_tokens' => 999]);
        Http::fake([self::ENDPOINT => function (Request $request, array $options) {
            $this->assertSame(10, $options['timeout']);
            $this->assertSame(3, $options['connect_timeout']);
            $this->assertSame(256, $request['max_completion_tokens']);
            $format = $request['response_format'];
            $this->assertSame('json_schema', $format['type']);
            $schema = $format['json_schema']['schema'];
            $this->assertFalse($schema['additionalProperties']);
            $this->assertEqualsCanonicalizing(['intro', 'fact_ids', 'closing'], $schema['required']);
            return Http::response($this->outerResponse($this->validPlan()));
        }]);
        $this->assertNotNull($this->adapter()->render('cinema_prices', $this->facts()));
    }

    public function test_minimum_transport_limits_are_clamped(): void
    {
        $this->enableMock(['timeout_seconds' => 0, 'connect_timeout_seconds' => 0, 'max_completion_tokens' => 0]);
        Http::fake([self::ENDPOINT => function (Request $request, array $options) {
            $this->assertSame(1, $options['timeout']);
            $this->assertSame(1, $options['connect_timeout']);
            $this->assertSame(32, $request['max_completion_tokens']);
            return Http::response($this->outerResponse($this->validPlan()));
        }]);
        $this->assertNotNull($this->adapter()->render('cinema_prices', $this->facts()));
    }

    private function adapter(): ApiChatResponseProvider
    {
        return app(ApiChatResponseProvider::class);
    }

    private function enableMock(array $changes = []): void
    {
        config(['chatbot_api' => array_replace(config('chatbot_api'), [
            'enabled' => true, 'mode' => 'mock', 'provider' => 'openai-compatible-mock',
            'endpoint' => 'https://provider.invalid', 'model' => 'fixture-model',
        ], $changes)]);
    }

    private function facts(): array
    {
        return ['fact_lines' => ['Phim thử: Hành Trình Sao.', 'Giá vé VIP: 83.000 đồng.']];
    }

    private function validPlan(): array
    {
        return ['intro' => 'none', 'fact_ids' => ['fact-1', 'fact-2'], 'closing' => 'none'];
    }

    private function outerResponse(array $plan): array
    {
        return ['choices' => [['message' => ['content' => json_encode($plan, JSON_THROW_ON_ERROR)]]]];
    }

    private function fakePlan(array $plan): void
    {
        Http::fake([self::ENDPOINT => Http::response($this->outerResponse($plan))]);
    }
}
