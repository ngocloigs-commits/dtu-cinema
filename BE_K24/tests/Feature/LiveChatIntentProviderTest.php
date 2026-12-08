<?php

namespace Tests\Feature;

use App\Services\LiveChatIntentProvider;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class LiveChatIntentProviderTest extends TestCase
{
    use RefreshDatabase;
    private const ORIGIN = 'https://provider.test';
    private const URL = self::ORIGIN.'/v1/chat/completions';
    private const GROQ_ORIGIN = 'https://api.groq.com';
    private const GROQ_URL = self::GROQ_ORIGIN.'/openai/v1/chat/completions';
    private const FAKE_KEY = 'FAKE_TEST_KEY_NOT_A_REAL_CREDENTIAL';

    protected function setUp(): void
    {
        parent::setUp();
        $now = CarbonImmutable::parse('2026-11-15 12:00:00', 'Asia/Ho_Chi_Minh');
        Carbon::setTestNow($now); CarbonImmutable::setTestNow($now);
        config(['chatbot_api' => [
            'enabled' => true, 'intent_enabled' => true, 'mode' => 'live',
            'provider' => 'openai-compatible', 'endpoint' => self::ORIGIN,
            'approved_origin' => self::ORIGIN, 'allow_insecure_http' => true,
            'api_key' => self::FAKE_KEY, 'model' => 'gpt-5.6-terra',
            'timeout_seconds' => 5, 'connect_timeout_seconds' => 2,
            'intent_max_completion_tokens' => 512,
        ]]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow(); CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    public function test_approved_https_origin_can_send_valid_mocked_plan_with_bearer_auth(): void
    {
        Http::fake([self::URL => Http::response($this->envelope($this->validPlan()))]);
        $this->assertSame($this->validPlan(), $this->provider()->plan('Thông tin chi tiết phim Hành Trình Sao', []));
        Http::assertSent(fn (Request $request) => $request->url() === self::URL
            && $request->method() === 'POST' && $request->hasHeader('Authorization', 'Bearer '.self::FAKE_KEY));
        Http::assertSentCount(1);
    }

    public function test_http_transport_is_denied_even_with_legacy_insecure_flag(): void
    {
        config(['chatbot_api.endpoint' => 'http://provider.test:8317',
            'chatbot_api.approved_origin' => 'http://provider.test:8317',
            'chatbot_api.allow_insecure_http' => true]);
        Http::fake();
        $this->assertNull($this->provider()->plan('Thông tin phim Hành Trình Sao', []));
        Http::assertNothingSent();
    }

    public function test_origin_mismatch_is_denied_before_request(): void
    {
        config(['chatbot_api.approved_origin' => 'http://different.test:8317']); Http::fake();
        $this->assertNull($this->provider()->plan('Thông tin phim Hành Trình Sao', []));
        Http::assertNothingSent();
    }

    public function test_disabled_live_configuration_is_inert(): void
    {
        config(['chatbot_api.enabled' => false]); Http::fake();
        $this->assertNull($this->provider()->plan('Thông tin phim Hành Trình Sao', []));
        Http::assertNothingSent();
    }

    public function test_sensitive_input_cannot_send_bearer_or_private_content(): void
    {
        Http::fake();
        $this->assertNull($this->provider()->plan('Email private@example.invalid, mật khẩu FAKE_PASSWORD', []));
        Http::assertNothingSent();
    }

    #[DataProvider('invalidSettings')]
    public function test_invalid_live_settings_do_not_send_any_request(array $changes): void
    {
        foreach ($changes as $key => $value) config(['chatbot_api.'.$key => $value]);
        Http::fake();
        $this->assertNull($this->provider()->plan('Thông tin phim Hành Trình Sao', []));
        Http::assertNothingSent();
    }

    public static function invalidSettings(): array
    {
        return [
            'intent disabled' => [['intent_enabled' => false]],
            'wrong mode' => [['mode' => 'mock']],
            'wrong provider' => [['provider' => 'unknown']],
            'empty key' => [['api_key' => '']],
            'invalid key type' => [['api_key' => []]],
            'blank model' => [['model' => '']],
            'model has newline' => [['model' => "bad\nmodel"]],
            'empty endpoint' => [['endpoint' => '']],
            'URL path' => [['endpoint' => self::ORIGIN.'/admin']],
            'URL query' => [['endpoint' => self::ORIGIN.'?key=test']],
            'URL fragment' => [['endpoint' => self::ORIGIN.'#test']],
            'URL userinfo' => [['endpoint' => 'http://user:pass@provider.test:8317']],
            'unsupported scheme' => [['endpoint' => 'ftp://provider.test:8317']],
        ];
    }

    public function test_valid_https_origin_does_not_require_insecure_flag(): void
    {
        config(['chatbot_api.endpoint' => 'https://secure-provider.test',
            'chatbot_api.approved_origin' => 'https://secure-provider.test', 'chatbot_api.allow_insecure_http' => false]);
        Http::fake(['https://secure-provider.test/v1/chat/completions' => Http::response($this->envelope($this->validPlan()))]);
        $this->assertSame($this->validPlan(), $this->provider()->plan('Thông tin phim Hành Trình Sao', []));
        Http::assertSentCount(1);
    }

    public function test_groq_uses_its_fixed_endpoint_and_strict_schema(): void
    {
        $this->configureGroq();
        Http::fake([self::GROQ_URL => Http::response($this->envelope($this->validPlan()))]);
        Http::preventStrayRequests();

        $this->assertSame($this->validPlan(), $this->provider()->plan('Thông tin phim Hành Trình Sao', []));
        Http::assertSent(fn (Request $request) => $request->url() === self::GROQ_URL
            && $request->hasHeader('Authorization', 'Bearer '.self::FAKE_KEY)
            && $request['model'] === 'openai/gpt-oss-20b'
            && $request['reasoning_effort'] === 'low'
            && $request['include_reasoning'] === false
            && $request['response_format']['json_schema']['strict'] === true);
    }

    public function test_groq_response_still_enforces_local_slot_constraints(): void
    {
        $this->configureGroq();
        Http::fake([self::GROQ_URL => Http::response($this->envelope($this->validPlan(['ticket_count' => 11])))]);
        Http::preventStrayRequests();

        $this->assertNull($this->provider()->plan('Thông tin phim Hành Trình Sao', []));
        Http::assertSentCount(1);
    }

    #[DataProvider('invalidGroqSettings')]
    public function test_groq_rejects_unapproved_destination_or_model(array $overrides): void
    {
        $this->configureGroq($overrides);
        Http::fake();
        Http::preventStrayRequests();

        $this->assertNull($this->provider()->plan('Thông tin phim Hành Trình Sao', []));
        Http::assertNothingSent();
    }

    public static function invalidGroqSettings(): array
    {
        return [
            'different host even when approved' => [['endpoint' => self::ORIGIN, 'approved_origin' => self::ORIGIN]],
            'unapproved origin' => [['approved_origin' => self::ORIGIN]],
            'custom port' => [['endpoint' => self::GROQ_ORIGIN.':9443', 'approved_origin' => self::GROQ_ORIGIN.':9443']],
            'arbitrary URL path' => [['endpoint' => self::GROQ_URL]],
            'other model' => [['model' => 'openai/unknown-model']],
        ];
    }

    public function test_upstream_quota_is_shared_and_keeps_local_catalog_fallback(): void
    {
        config(['chatbot_api.rate_limit_per_minute' => 1]);
        $movie = DB::table('phims')->insertGetId(['ten_phim' => 'Hành Trình Sao', 'tinh_trang' => 2, 'thoi_luong' => 108]);
        Http::fake([self::URL => Http::response(['error' => 'fixture failure'], 503)]);
        Http::preventStrayRequests();

        $this->assertNull($this->provider()->plan('Thông tin phim Hành Trình Sao', []));
        $this->postJson('/api/client/chatbot/message', ['message' => 'Thông tin chi tiết phim Hành Trình Sao'])
            ->assertOk()->assertJsonPath('data.movies.0.id', $movie);
        Http::assertSentCount(1);
    }

    public function test_daily_quota_persists_past_the_minute_window(): void
    {
        config(['chatbot_api.rate_limit_per_minute' => 1, 'chatbot_api.rate_limit_per_day' => 1]);
        Http::fake([self::URL => Http::response($this->envelope($this->validPlan()))]);
        Http::preventStrayRequests();

        $this->assertNotNull($this->provider()->plan('Thông tin phim Hành Trình Sao', []));
        $later = CarbonImmutable::now()->addMinutes(2);
        Carbon::setTestNow($later);
        CarbonImmutable::setTestNow($later);
        $this->assertNull($this->provider()->plan('Thông tin phim Hành Trình Sao', []));
        Http::assertSentCount(1);
    }

    public function test_provider_telemetry_reports_only_outcome_provider_and_status(): void
    {
        config(['chatbot_api.log_events' => true]);
        Log::spy();
        Http::fake([self::URL => Http::response(['error' => self::FAKE_KEY], 401)]);
        Http::preventStrayRequests();

        $this->assertNull($this->provider()->plan('Thông tin phim Hành Trình Sao', []));
        Log::shouldHaveReceived('info')->once()->with('Chatbot upstream', [
            'provider' => 'openai-compatible', 'outcome' => 'http_error', 'status' => 401,
        ]);
    }

    public function test_request_has_fixed_path_closed_schema_no_redirect_and_public_context_only(): void
    {
        Http::fake([self::URL => function (Request $request, array $options) {
            $this->assertSame(self::URL, $request->url());
            $this->assertFalse($options['allow_redirects']);
            $this->assertSame(5, $options['timeout']);
            $this->assertSame(2, $options['connect_timeout']);
            $this->assertSame('gpt-5.6-terra', $request['model']);
            $this->assertSame('cinema_intent_plan', $request['response_format']['json_schema']['name']);
            $this->assertFalse($request['response_format']['json_schema']['schema']['additionalProperties']);
            $this->assertCount(12, $request['response_format']['json_schema']['schema']['required']);
            $body = json_encode($request->data());
            $this->assertStringNotContainsString(self::FAKE_KEY, $body);
            $this->assertArrayNotHasKey('tools', $request->data());
            return Http::response($this->envelope($this->validPlan()));
        }]);
        $this->assertNotNull($this->provider()->plan('Thông tin phim Hành Trình Sao', ['intent' => 'movie_detail', 'movie_query' => 'Hành Trình Sao']));
    }

    public function test_private_or_unknown_context_fields_never_reach_network(): void
    {
        Http::fake();
        foreach ([['email' => 'private@example.invalid'], ['intent' => 'movie_detail', 'movie_query' => 'private@example.invalid'], ['history' => 'raw conversation'], ['token' => 'FAKE_ONLY']] as $context) {
            $this->assertNull($this->provider()->plan('Thông tin phim Hành Trình Sao', $context));
        }
        Http::assertNothingSent();
    }

    public function test_unknown_model_response_and_provider_errors_do_not_retry(): void
    {
        config(['chatbot_api.model' => 'fixture-model-not-found']);
        Http::fake([self::URL => Http::response(['error' => ['code' => 'model_not_found']], 404)]);
        $this->assertNull($this->provider()->plan('Thông tin phim Hành Trình Sao', []));
        Http::assertSentCount(1);
    }

    public function test_timeout_returns_null_with_one_attempt(): void
    {
        $attempts = 0;
        Http::fake([self::URL => function () use (&$attempts) {
            $attempts++;
            throw new \Illuminate\Http\Client\ConnectionException('Simulated timeout');
        }]);
        $this->assertNull($this->provider()->plan('Thông tin phim Hành Trình Sao', []));
        $this->assertSame(1, $attempts);
    }

    public function test_redirect_response_is_not_followed(): void
    {
        Http::fake([self::URL => Http::response('', 302, ['Location' => 'https://other-provider.test/capture'])]);
        $this->assertNull($this->provider()->plan('Thông tin phim Hành Trình Sao', []));
        Http::assertSentCount(1);
        Http::assertNotSent(fn (Request $request) => str_contains($request->url(), 'other-provider.test'));
    }

    #[DataProvider('invalidPlans')]
    public function test_live_decoder_rejects_untrusted_fields_and_invalid_plans(array $changes): void
    {
        Http::fake([self::URL => Http::response($this->envelope($this->validPlan($changes)))]);
        $this->assertNull($this->provider()->plan('Thông tin phim Hành Trình Sao', []));
        Http::assertSentCount(1);
    }

    public static function invalidPlans(): array
    {
        return [
            'fake price' => [['price' => 1]],
            'raw ID' => [['movie_id' => 7]],
            'SQL' => [['sql' => 'DELETE FROM ves']],
            'bad intent' => [['intent' => 'export_customers']],
            'bad date' => [['date_from' => '2026-02-31']],
            'secret title' => [['movie_query' => 'private@example.invalid']],
        ];
    }

    public function test_malformed_response_is_null_and_never_retried(): void
    {
        Http::fake([self::URL => Http::response(['choices' => [['message' => ['content' => 'not JSON']]]])]);
        $this->assertNull($this->provider()->plan('Thông tin phim Hành Trình Sao', []));
        Http::assertSentCount(1);
    }

    public function test_http_chat_pipeline_uses_live_provider_mock_but_keeps_business_records_read_only(): void
    {
        $movie = DB::table('phims')->insertGetId(['ten_phim' => 'Hành Trình Sao', 'tinh_trang' => 2,
            'the_loai' => 'Phiêu lưu', 'thoi_luong' => 108, 'noi_dung' => 'Nội dung phim thử.']);
        Http::fake([self::URL => Http::response($this->envelope($this->validPlan()))]);
        $before = DB::table('phims')->orderBy('id')->get()->toJson();
        DB::flushQueryLog(); DB::enableQueryLog();
        $response = $this->postJson('/api/client/chatbot/message', ['message' => 'cho mik biet noi dug hanh trinh sao']);
        $queries = DB::getQueryLog(); DB::disableQueryLog();
        $response->assertOk()->assertJsonPath('data.movies.0.id', $movie);
        $this->assertSame($before, DB::table('phims')->orderBy('id')->get()->toJson());
        foreach ($queries as $query) $this->assertDoesNotMatchRegularExpression('/^\s*(insert|update|delete|replace|alter|drop|create|truncate)\b/i', $query['query']);
        Http::assertSentCount(1);
        Mail::assertNothingSent(); Bus::assertNothingDispatched(); Queue::assertNothingPushed();
    }

    public function test_http_pipeline_timeout_falls_back_to_server_catalog(): void
    {
        $movie = DB::table('phims')->insertGetId(['ten_phim' => 'Hành Trình Sao', 'tinh_trang' => 2, 'thoi_luong' => 108]);
        $attempts = 0;
        Http::fake([self::URL => function () use (&$attempts) {
            $attempts++;
            throw new \Illuminate\Http\Client\ConnectionException('Simulated timeout');
        }]);
        $this->postJson('/api/client/chatbot/message', ['message' => 'Thông tin chi tiết phim Hành Trình Sao'])
            ->assertOk()->assertJsonPath('data.movies.0.id', $movie);
        $this->assertSame(1, $attempts);
    }

    private function provider(): LiveChatIntentProvider
    {
        return app(LiveChatIntentProvider::class);
    }

    private function configureGroq(array $overrides = []): void
    {
        config(['chatbot_api' => array_replace(config('chatbot_api'), [
            'provider' => 'groq', 'endpoint' => self::GROQ_ORIGIN, 'approved_origin' => self::GROQ_ORIGIN,
            'model' => 'openai/gpt-oss-20b',
        ], $overrides)]);
    }

    private function validPlan(array $changes = []): array
    {
        return array_replace(['intent' => 'movie_detail', 'movie_query' => 'Hành Trình Sao',
            'genre' => null, 'date_from' => null, 'date_to' => null, 'date_offset' => null,
            'time_from' => null, 'time_to' => null, 'ticket_count' => null, 'seat_type' => null,
            'mode' => 'replace', 'needs_clarification' => false], $changes);
    }

    private function envelope(array $plan): array
    {
        return ['choices' => [['message' => ['content' => json_encode($plan, JSON_THROW_ON_ERROR)]]]];
    }
}
