<?php

namespace Tests\Feature;

use App\Contracts\ChatResponseProvider;
use App\Services\ApiChatResponseProvider;
use App\Services\DisabledChatProvider;
use App\Services\GuardedChatResponse;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class GuardedChatResponseTest extends TestCase
{
    private function response(): array
    {
        return [
            'status' => true, 'handled' => true, 'intent' => 'cinema_prices', 'confidence' => 1,
            'reply' => "Ngày 16/11/2026, suất 19:00.\nGiá VIP: 83.000 đồng.",
            'type' => 'showtime-list',
            'data' => ['source' => 'database', 'captured_at' => '2026-11-15T12:00:00+07:00', 'showtimes' => [['showtime' => ['id' => 7, 'price_min' => 83000, 'price_max' => 83000]]]],
            'actions' => [['action' => 'open-movie', 'movie_id' => 9]],
        ];
    }

    private function withProvider(callable $callback): GuardedChatResponse
    {
        $provider = new class($callback) implements ChatResponseProvider {
            public function __construct(private $callback) {}
            public function render(string $intent, array $publicFacts): ?string
            {
                return ($this->callback)($intent, $publicFacts);
            }
        };
        $this->app->instance(ChatResponseProvider::class, $provider);
        return app(GuardedChatResponse::class);
    }

    public function test_valid_catalog_passes_only_original_reply_and_preserves_entire_envelope(): void
    {
        $response = $this->response(); $calls = 0;
        $guard = $this->withProvider(function ($intent, $facts) use ($response, &$calls) {
            $calls++;
            $this->assertSame('cinema_prices', $intent);
            $this->assertSame(['fact_lines' => [$response['reply']]], $facts);
            return $response['reply'];
        });
        $this->assertSame($response, $guard->apply($response));
        $this->assertSame(1, $calls);
    }

    public function test_provider_cannot_change_price_date_or_response_fields(): void
    {
        $response = $this->response();
        $guard = $this->withProvider(fn () => "Ngày 17/11/2026, suất 20:00.\nGiá VIP: 1 đồng.");
        $this->assertSame($response, $guard->apply($response));
    }

    public function test_support_response_never_calls_provider(): void
    {
        $response = array_replace($this->response(), ['intent' => 'booking_guide']);
        $calls = 0;
        $guard = $this->withProvider(function () use (&$calls) { $calls++; return 'unexpected'; });
        $this->assertSame($response, $guard->apply($response));
        $this->assertSame(0, $calls);
    }

    public function test_provider_exception_falls_back_to_original_response(): void
    {
        $response = $this->response();
        $guard = $this->withProvider(function () { throw new \RuntimeException('Fixture failure'); });
        $this->assertSame($response, $guard->apply($response));
    }

    public function test_default_disabled_provider_is_inert_and_sends_no_http(): void
    {
        config(['chatbot_api.enabled' => false, 'chatbot_api.mode' => 'disabled']);
        Http::fake();
        $this->app->forgetInstance(ChatResponseProvider::class);
        $this->assertInstanceOf(DisabledChatProvider::class, app(ChatResponseProvider::class));
        $response = $this->response();
        $this->assertSame($response, app(GuardedChatResponse::class)->apply($response));
        Http::assertNothingSent();
    }

    #[DataProvider('ineligibleResponses')]
    public function test_ineligible_responses_never_reach_provider(array $changes): void
    {
        $response = array_replace($this->response(), $changes); $calls = 0;
        $guard = $this->withProvider(function () use (&$calls) { $calls++; return 'unexpected'; });
        $this->assertSame($response, $guard->apply($response));
        $this->assertSame(0, $calls);
    }

    public static function ineligibleResponses(): array
    {
        return [
            'refusal' => [['intent' => 'cinema_scope']],
            'clarification' => [['intent' => 'clarify_support']],
            'private order' => [['intent' => 'my_orders']],
            'unhandled' => [['handled' => false]],
            'empty reply' => [['reply' => '']],
            'blank reply' => [['reply' => '   ']],
            'non-string reply' => [['reply' => ['line']]],
            'missing database source' => [['data' => []]],
            'wrong source' => [['data' => ['source' => 'model']]],
        ];
    }

    #[DataProvider('validFraming')]
    public function test_only_fixed_framing_can_change_reply_and_other_fields_remain_identical(string $prefix, string $suffix): void
    {
        $response = $this->response();
        $reply = $prefix.$response['reply'].$suffix;
        $guard = $this->withProvider(fn () => $reply);
        $expected = array_replace($response, ['reply' => $reply]);
        $this->assertSame($expected, $guard->apply($response));
    }

    public static function validFraming(): array
    {
        $intro = 'Thông tin từ hệ thống DTU Cinema:';
        $closing = 'Bạn kiểm tra lại thông tin trên hệ thống trước khi xác nhận đặt vé.';
        return [['', ''], [$intro."\n", ''], ['', "\n".$closing], [$intro."\n", "\n".$closing]];
    }

    #[DataProvider('invalidProviderReplies')]
    public function test_provider_text_is_rejected_unless_exact_framing_around_original(?string $reply): void
    {
        $response = $this->response();
        $guard = $this->withProvider(fn () => $reply);
        $this->assertSame($response, $guard->apply($response));
    }

    public static function invalidProviderReplies(): array
    {
        $original = "Ngày 16/11/2026, suất 19:00.\nGiá VIP: 83.000 đồng.";
        return [
            'null' => [null],
            'empty' => [''],
            'new prose' => [$original."\nĐặt ngay kẻo hết!"],
            'extra price' => [$original."\nGiá khác: 1 đồng."],
            'new URL' => [$original."\nhttps://attacker.invalid"],
            'tool directive' => ['{"tool":"submitBooking"}'],
            'html wrapper' => ['<p>'.$original.'</p>'],
            'reordering' => ["Giá VIP: 83.000 đồng.\nNgày 16/11/2026, suất 19:00."],
            'newline altered' => [str_replace("\n", ' ', $original)],
            'leading whitespace' => [' '.$original],
            'fake framing' => ["Kết quả từ model:\n".$original],
        ];
    }

    public function test_mock_adapter_pipeline_can_only_add_fixed_framing(): void
    {
        config(['chatbot_api.enabled' => true, 'chatbot_api.mode' => 'mock',
            'chatbot_api.provider' => 'openai-compatible-mock',
            'chatbot_api.endpoint' => 'https://provider.invalid', 'chatbot_api.model' => 'fixture-model']);
        $this->app->forgetInstance(ChatResponseProvider::class);
        Http::fake(['https://provider.invalid/v1/chat/completions' => Http::response([
            'choices' => [['message' => ['content' => json_encode([
                'intro' => 'database_results', 'fact_ids' => ['fact-1'], 'closing' => 'verify_availability',
            ])]]],
        ])]);
        $this->assertInstanceOf(ApiChatResponseProvider::class, app(ChatResponseProvider::class));
        $response = $this->response();
        $expected = array_replace($response, ['reply' => ApiChatResponseProvider::INTRO."\n".$response['reply']."\n".ApiChatResponseProvider::CLOSING]);
        $this->assertSame($expected, app(GuardedChatResponse::class)->apply($response));
        Http::assertSentCount(1);
    }

    public function test_private_payload_disguised_as_catalog_is_not_sent_to_provider(): void
    {
        $response = $this->response();
        $response['data']['orders'] = [['customer_id' => 1, 'email' => 'private@example.invalid']];
        $calls = 0;
        $guard = $this->withProvider(function () use (&$calls) { $calls++; return null; });
        $this->assertSame($response, $guard->apply($response));
        $this->assertSame(0, $calls);
    }
}
