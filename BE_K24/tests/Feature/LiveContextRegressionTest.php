<?php

namespace Tests\Feature;

use App\Contracts\ChatIntentProvider;
use App\Contracts\ChatResponseProvider;
use App\Services\DisabledChatProvider;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

/** Controlled model-plan regressions, never evidence of live model accuracy. */
class LiveContextRegressionTest extends TestCase
{
    use RefreshDatabase;

    private array $movies = [];
    private array $shows = [];
    private int $ticketSequence = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $now = CarbonImmutable::parse('2026-11-15 12:00:00', 'Asia/Ho_Chi_Minh');
        Carbon::setTestNow($now);
        CarbonImmutable::setTestNow($now);
        config(['chatbot_api.enabled' => false, 'chatbot_api.intent_enabled' => false]);
        $this->app->instance(ChatResponseProvider::class, new DisabledChatProvider);
        Http::fake();
        Http::preventStrayRequests();
        foreach (['a' => 'Bầu Trời Thứ Ba', 'b' => 'Dòng Sông Thức Giấc'] as $key => $title) {
            $this->movies[$key] = DB::table('phims')->insertGetId([
                'ten_phim' => $title, 'tinh_trang' => 2, 'the_loai' => 'Phiêu lưu',
                'thoi_luong' => 110, 'noi_dung' => 'Nội dung hư cấu để kiểm thử.',
            ]);
        }
        $this->show('aToday', 'a', '2026-11-15', '17:00:00', 70000, 110000);
        $this->show('aChosen', 'a', '2026-11-17', '19:00:00', 80000, 150000);
        $this->show('bToday', 'b', '2026-11-15', '21:00:00', 90000, 250000);
        $this->show('bChanged', 'b', '2026-11-16', '20:00:00', 60000, 140000);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    public function test_obvious_price_followup_retains_subject_when_model_mistakenly_replaces(): void
    {
        $this->plans([
            $this->chosenPlan(),
            $this->plan(['intent' => 'ticket_prices', 'seat_type' => 'ghe_doi', 'mode' => 'replace']),
        ]);
        $first = $this->ask('Giá vé thường Bầu Trời Thứ Ba ngày 17/11/2026 lúc 19:00');
        $this->assertSame([$this->shows['aChosen']], $this->showIds($first));
        $next = $this->ask('vay ghe doi gia bn tien', $first['context']);
        $this->assertSame([$this->shows['aChosen']], $this->showIds($next));
        $this->assertSame($this->movies['a'], $next['data']['showtimes'][0]['movie']['id']);
        $this->assertSame(150000, $next['data']['showtimes'][0]['showtime']['price_min']);
        $this->assertSame(150000, $next['data']['showtimes'][0]['showtime']['price_max']);
        $this->assertSame('2026-11-17', $next['data']['date_from']);
        $this->assertIsString($next['context']);
    }

    public function test_explicit_reset_to_general_catalog_does_not_inherit_selected_movie(): void
    {
        $this->plans([$this->chosenPlan(), $this->plan(['intent' => 'movies', 'mode' => 'reset'])]);
        $first = $this->ask('Giá vé thường Bầu Trời Thứ Ba ngày 17/11/2026 lúc 19:00');
        $next = $this->ask('Bỏ qua phim đó, cho tôi xem tất cả phim đang chiếu', $first['context']);
        $this->assertSame('cinema_catalog', $next['intent']);
        $ids = array_column($next['data']['movies'] ?? [], 'id');
        sort($ids);
        $expected = array_values($this->movies);
        sort($expected);
        $this->assertSame($expected, $ids);
        $this->assertEmpty($next['data']['showtimes'] ?? []);
    }

    public function test_explicit_new_movie_and_date_clear_old_seat_and_hour(): void
    {
        $this->plans([
            $this->chosenPlan(),
            $this->plan(['intent' => 'ticket_prices', 'movie_query' => 'Dòng Sông Thức Giấc',
                'date_offset' => 1, 'mode' => 'continue']),
        ]);
        $first = $this->ask('Giá vé thường Bầu Trời Thứ Ba ngày 17/11/2026 lúc 19:00');
        $next = $this->ask('Đổi sang Dòng Sông Thức Giấc ngày mai', $first['context']);
        $this->assertSame([$this->shows['bChanged']], $this->showIds($next));
        $this->assertSame($this->movies['b'], $next['data']['showtimes'][0]['movie']['id']);
        $this->assertSame(60000, $next['data']['showtimes'][0]['showtime']['price_min']);
        $this->assertSame(140000, $next['data']['showtimes'][0]['showtime']['price_max']);
        $this->assertSame('2026-11-16', $next['data']['date_from']);
    }

    public function test_spoken_hour_and_minute_remain_exact_in_encrypted_context(): void
    {
        $this->show('aHalfHour', 'a', '2026-11-17', '21:30:00', 82000, 152000);
        $this->plans([
            $this->chosenPlan(),
            $this->plan(['intent' => 'ticket_prices', 'time_from' => '21:30', 'time_to' => '21:30',
                'mode' => 'continue']),
        ]);
        $first = $this->ask('Giá vé thường Bầu Trời Thứ Ba ngày 17/11/2026 lúc 19:00');
        $next = $this->ask('Chọn suất 21 giờ 30', $first['context']);
        $this->assertSame([$this->shows['aHalfHour']], $this->showIds($next));
        $this->assertStringNotContainsString('gần nhất', $next['reply']);
        $slots = app(\App\Services\ChatConversationContext::class)->read(
            $next['context'], 'guest', CarbonImmutable::now('Asia/Ho_Chi_Minh')
        );
        $this->assertSame('21:30', $slots['time_from']);
        $this->assertSame('21:30', $slots['time_to']);
    }

    public function test_spoken_minutes_are_validated_without_consuming_ticket_quantity(): void
    {
        $parser = app(\App\Services\CinemaChatParser::class);
        $now = CarbonImmutable::now(\App\Services\CinemaChatParser::TIMEZONE);
        foreach (['9 giờ 5 tối nay' => '21:05', '21 giờ 30 phút ngày mai' => '21:30'] as $text => $clock) {
            $result = $parser->parse($text, $now);
            $this->assertSame($clock, $result['filters']['time_from']);
            $this->assertSame($clock, $result['filters']['time_to']);
        }
        $this->assertSame('clarify', $parser->parse('21 giờ 75 ngày mai', $now)['route']);
        $quantity = $parser->parse('ngày mai lúc 9 giờ 3 vé', $now);
        $this->assertSame('09:00', $quantity['filters']['time_from']);
        $this->assertSame(3, $quantity['filters']['ticket_count']);
    }

    private function chosenPlan(): array
    {
        return $this->plan(['intent' => 'ticket_prices', 'movie_query' => 'Bầu Trời Thứ Ba',
            'date_from' => '2026-11-17', 'date_to' => '2026-11-17',
            'time_from' => '19:00', 'time_to' => '19:00', 'seat_type' => 'ghe_thuong']);
    }

    private function plan(array $changes = []): array
    {
        return array_replace(['intent' => 'unknown', 'movie_query' => null, 'genre' => null,
            'date_from' => null, 'date_to' => null, 'date_offset' => null,
            'time_from' => null, 'time_to' => null, 'ticket_count' => null,
            'seat_type' => null, 'mode' => 'replace', 'needs_clarification' => false], $changes);
    }

    private function plans(array $plans): void
    {
        $this->app->instance(ChatIntentProvider::class, new class($plans) implements ChatIntentProvider {
            public function __construct(private array $plans) {}
            public function plan(string $message, array $context): ?array
            {
                if ($this->plans === []) throw new \LogicException('Unexpected interpreter call.');
                return array_shift($this->plans);
            }
        });
    }

    private function ask(string $message, ?string $context = null): array
    {
        $before = $this->snapshot();
        DB::flushQueryLog();
        DB::enableQueryLog();
        $payload = ['message' => $message];
        if ($context !== null) $payload['context'] = $context;
        $response = $this->postJson('/api/client/chatbot/message', $payload);
        $queries = DB::getQueryLog();
        DB::disableQueryLog();
        $response->assertOk();
        $this->assertSame($before, $this->snapshot());
        foreach ($queries as $query) {
            $this->assertDoesNotMatchRegularExpression('/^\s*(insert|update|delete|replace|alter|drop|create|truncate)\b/i', $query['query']);
        }
        Http::assertNothingSent();
        Mail::assertNothingSent();
        Bus::assertNothingDispatched();
        Queue::assertNothingPushed();
        return $response->json();
    }

    private function showIds(array $response): array
    {
        return array_column(array_column($response['data']['showtimes'] ?? [], 'showtime'), 'id');
    }

    private function snapshot(): string
    {
        $data = [];
        foreach (['phims', 'phong_chieus', 'ghes', 'suat_chieus', 'ves', 'don_hangs', 'khach_hangs'] as $table) {
            $data[$table] = DB::table($table)->orderBy('id')->get()->all();
        }
        return hash('sha256', json_encode($data, JSON_THROW_ON_ERROR));
    }

    private function show(string $key, string $movie, string $date, string $time, int $normal, int $couple): void
    {
        $room = DB::table('phong_chieus')->insertGetId([
            'ten_phong' => 'Phòng '.$key, 'hang_ngang' => 2, 'hang_doc' => 2, 'is_active' => 1, 'tinh_trang' => 1,
        ]);
        $this->shows[$key] = DB::table('suat_chieus')->insertGetId([
            'id_phim' => $this->movies[$movie], 'id_phong_chieu' => $room, 'ngay_chieu' => $date,
            'thoi_gian_bat_dau' => $time, 'thoi_gian_ket_thuc' => '23:00:00', 'tinh_trang' => 1,
        ]);
        foreach (['A1' => ['ghe_thuong', $normal], 'D1' => ['ghe_doi', $couple]] as $seat => [$type, $price]) {
            DB::table('ghes')->insert(['id_phong_chieu' => $room, 'ten_ghe' => $seat,
                'ma_loai_ghe' => $type, 'gia_ghe' => 999999, 'tinh_trang' => 1]);
            DB::table('ves')->insert(['ma_ve' => 'LIVE-CONTEXT-'.(++$this->ticketSequence),
                'id_suat_chieu' => $this->shows[$key], 'ten_ghe' => $seat, 'ma_loai_ghe' => $type,
                'gia_ve' => $price, 'tinh_trang' => 1, 'id_don_hang' => 0]);
        }
    }
}
