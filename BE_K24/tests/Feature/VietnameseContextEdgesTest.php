<?php

namespace Tests\Feature;

use App\Contracts\ChatIntentProvider;
use App\Contracts\ChatResponseProvider;
use App\Services\DisabledChatIntentProvider;
use App\Services\DisabledChatProvider;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Extra offline regressions; separate from the sealed 46-case evaluation. */
class VietnameseContextEdgesTest extends TestCase
{
    use RefreshDatabase;

    private array $shows = [];

    protected function setUp(): void
    {
        parent::setUp();
        $now = CarbonImmutable::parse('2026-11-15 12:00:00', 'Asia/Ho_Chi_Minh');
        Carbon::setTestNow($now); CarbonImmutable::setTestNow($now);
        config(['chatbot_api.enabled' => false, 'chatbot_api.intent_enabled' => false,
            'chatbot_api.mode' => 'disabled', 'chatbot_api.api_key' => '', 'chatbot_api.endpoint' => '']);
        $this->app->instance(ChatIntentProvider::class, new DisabledChatIntentProvider);
        $this->app->instance(ChatResponseProvider::class, new DisabledChatProvider);
        Http::fake(); Http::preventStrayRequests();
        $this->seedCinema();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow(); CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    public function test_titleless_change_to_twenty_one_retains_movie_and_day(): void
    {
        $first = $this->ask('Lịch chiếu Sông Mây Xa hôm nay lúc 19:00');
        $this->assertShowKeys(['today19'], $first);
        $next = $this->ask('đổi sang 21 giờ', $first['context']);
        $this->assertShowKeys(['today21'], $next);
    }

    public function test_titleless_price_question_retains_exact_selected_show(): void
    {
        $first = $this->ask('Lịch chiếu Sông Mây Xa hôm nay lúc 19:00');
        $next = $this->ask('giá bao nhiêu?', $first['context']);
        $this->assertShowKeys(['today19'], $next);
        $this->assertSame(72000, $next['data']['showtimes'][0]['showtime']['price_min']);
        $this->assertSame(92000, $next['data']['showtimes'][0]['showtime']['price_max']);
    }

    public function test_bare_tomorrow_keeps_movie_but_clears_previous_hour(): void
    {
        $first = $this->ask('Lịch chiếu Sông Mây Xa hôm nay lúc 19:00');
        $next = $this->ask('mai?', $first['context']);
        $this->assertShowKeys(['tomorrow14', 'tomorrow21'], $next);
    }

    public function test_ngay_mot_means_two_days_from_vietnam_today(): void
    {
        $first = $this->ask('Lịch chiếu Sông Mây Xa hôm nay');
        $next = $this->ask('ngày mốt', $first['context']);
        $this->assertShowKeys(['dayAfter18'], $next);
        $this->assertSame('2026-11-17', $next['data']['showtimes'][0]['showtime']['ngay_chieu']);
    }

    public function test_bare_three_tickets_filters_by_current_available_count(): void
    {
        $first = $this->ask('Lịch chiếu Sông Mây Xa hôm nay');
        $next = $this->ask('3 vé', $first['context']);
        $this->assertShowKeys(['today14', 'today19', 'today21'], $next);
        foreach ($next['data']['showtimes'] as $row) $this->assertGreaterThanOrEqual(3, $row['showtime']['available_seats']);
    }

    public function test_eleven_tickets_requires_clarification_without_broadening(): void
    {
        $first = $this->ask('Lịch chiếu Sông Mây Xa hôm nay');
        $next = $this->ask('11 vé', $first['context']);
        $this->assertSame('clarify_support', $next['intent']);
        $this->assertEmpty($next['data']['showtimes'] ?? []);
    }

    public function test_before_twenty_excludes_later_shows(): void
    {
        $response = $this->ask('Lịch chiếu Sông Mây Xa hôm nay trước 20:00');
        $this->assertShowKeys(['today14', 'today19'], $response);
    }

    public function test_after_twenty_excludes_earlier_shows(): void
    {
        $response = $this->ask('Lịch chiếu Sông Mây Xa hôm nay sau 20:00');
        $this->assertShowKeys(['today21', 'today22'], $response);
    }

    public function test_from_nineteen_is_inclusive(): void
    {
        $response = $this->ask('Lịch chiếu Sông Mây Xa hôm nay từ 19:00 trở đi');
        $this->assertShowKeys(['today19', 'today21', 'today22'], $response);
    }

    public function test_no_show_after_twenty_three_does_not_expand_to_nearest(): void
    {
        $response = $this->ask('Lịch chiếu Sông Mây Xa hôm nay sau 23:00');
        $this->assertEmpty($response['data']['showtimes'] ?? []);
    }

    public function test_exact_unavailable_hour_does_not_expand_to_nearest_show(): void
    {
        $first = $this->ask('Lịch chiếu Sông Mây Xa hôm nay');
        $next = $this->ask('đổi sang đúng 23:00', $first['context']);
        $this->assertEmpty($next['data']['showtimes'] ?? []);
    }

    public function test_explicit_nearest_followup_returns_only_first_available_show(): void
    {
        $first = $this->ask('Lịch chiếu Sông Mây Xa hôm nay');
        $next = $this->ask('suất gần nhất thôi', $first['context']);
        $this->assertShowKeys(['today14'], $next);
    }

    public function test_titleless_followup_without_selected_movie_clarifies_instead_of_global_prices(): void
    {
        $response = $this->ask('đổi sang 21 giờ');
        $this->assertSame('clarify_support', $response['intent']);
        $this->assertEmpty($response['data']['showtimes'] ?? []);
        $this->assertEmpty($response['data']['movies'] ?? []);
    }

    public function test_ambiguous_movie_does_not_become_selected_for_followup(): void
    {
        $first = $this->ask('Thông tin phim Trăng Non');
        $this->assertSame('clarify_support', $first['intent']);
        $this->assertNull($first['context'] ?? null);
        $next = $this->ask('giá bao nhiêu?', $first['context'] ?? null);
        $this->assertSame('clarify_support', $next['intent']);
        $this->assertEmpty($next['data']['showtimes'] ?? []);
    }

    public function test_unknown_new_movie_name_does_not_inherit_old_selected_movie(): void
    {
        $first = $this->ask('Thông tin phim Sông Mây Xa');
        $next = $this->ask('đổi sang phim Hòn Đảo Pha Lê', $first['context']);
        $this->assertEmpty($next['data']['movies'] ?? []);
        $this->assertEmpty($next['data']['showtimes'] ?? []);
        $this->assertNull($next['context'] ?? null);
    }

    public function test_explicit_followup_date_and_time_override_previous_selection(): void
    {
        $first = $this->ask('Lịch chiếu Sông Mây Xa hôm nay lúc 19:00');
        $next = $this->ask('ngày 16/11/2026 lúc 14:00 nhé', $first['context']);
        $this->assertShowKeys(['tomorrow14'], $next);
    }

    public function test_ve_thuong_sets_standard_seat_price_without_vip_contamination(): void
    {
        $response = $this->ask('Giá vé thường Sông Mây Xa hôm nay lúc 19:00');
        $this->assertShowKeys(['today19'], $response);
        $row = $response['data']['showtimes'][0]['showtime'];
        $this->assertSame(72000, $row['price_min']);
        $this->assertSame(72000, $row['price_max']);
    }

    public function test_followup_ve_thuong_replaces_vip_seat_filter_only(): void
    {
        $first = $this->ask('Giá ghế VIP Sông Mây Xa hôm nay lúc 21:00');
        $next = $this->ask('vé thường thì sao?', $first['context']);
        $this->assertShowKeys(['today21'], $next);
        $this->assertSame(76000, $next['data']['showtimes'][0]['showtime']['price_min']);
        $this->assertSame(76000, $next['data']['showtimes'][0]['showtime']['price_max']);
    }

    #[DataProvider('titlesWithSlotWords')]
    public function test_detail_title_words_cannot_become_price_date_count_or_clock_slots(string $title): void
    {
        $movie = DB::table('phims')->insertGetId(['ten_phim' => $title, 'tinh_trang' => 2,
            'thoi_luong' => 105, 'noi_dung' => 'Nội dung riêng của phim kiểm thử.']);
        $response = $this->ask('Cho mình thông tin chi tiết phim '.$title);
        $this->assertSame('cinema_movie_detail', $response['intent']);
        $this->assertSame([$movie], array_column($response['data']['movies'] ?? [], 'id'));
        $this->assertStringContainsString('Nội dung riêng của phim kiểm thử.', $response['reply']);
        $this->assertEmpty($response['data']['showtimes'] ?? []);
    }

    public static function titlesWithSlotWords(): array
    {
        return [
            ['Gia Đình Là Số Một'],
            ['Ngày Mai Bình Yên'],
            ['12 Người Giận Dữ'],
            ['3 Vé Cuối Cùng'],
            ['21:00'],
        ];
    }

    public function test_country_metadata_question_is_not_a_ticket_price_question(): void
    {
        DB::table('phims')->where('ten_phim', 'Sông Mây Xa')->update(['quoc_gia' => 'Việt Nam']);
        $response = $this->ask('Phim Sông Mây Xa thuộc quốc gia nào?');
        $this->assertSame('cinema_movie_detail', $response['intent']);
        $this->assertSame('Việt Nam', $response['data']['movies'][0]['quoc_gia'] ?? null);
        $this->assertStringContainsString('Việt Nam', $response['reply']);
        $this->assertEmpty($response['data']['showtimes'] ?? []);
    }

    public function test_explicit_general_movie_list_does_not_reuse_selected_movie(): void
    {
        $first = $this->ask('Thông tin phim Sông Mây Xa');
        $response = $this->ask('Bây giờ cho mình danh sách tất cả phim đang chiếu', $first['context']);
        $this->assertSame('cinema_catalog', $response['intent']);
        $this->assertCount(3, $response['data']['movies'] ?? []);
        $titles = array_column($response['data']['movies'], 'ten_phim');
        $this->assertContains('Trăng Non Đỏ', $titles);
        $this->assertContains('Trăng Non Xanh', $titles);
    }

    #[DataProvider('invalidTicketQuantities')]
    public function test_negative_or_fractional_ticket_quantity_is_clarified(string $quantity): void
    {
        $first = $this->ask('Lịch chiếu Sông Mây Xa hôm nay');
        $response = $this->ask($quantity, $first['context']);
        $this->assertSame('clarify_support', $response['intent']);
        $this->assertEmpty($response['data']['showtimes'] ?? []);
    }

    public static function invalidTicketQuantities(): array
    {
        return [['-1 vé'], ['1.5 vé'], ['1,5 vé']];
    }

    public function test_recommendation_after_selected_time_returns_multiple_public_movies(): void
    {
        $first = $this->ask('Lịch chiếu Sông Mây Xa hôm nay lúc 21:00');
        $this->assertShowKeys(['today21'], $first);
        $next = $this->ask('đề xuất phim cho t', $first['context']);
        $this->assertSame('cinema_catalog', $next['intent']);
        $this->assertGreaterThanOrEqual(2, count($next['data']['movies'] ?? []));
        $this->assertEmpty($next['data']['showtimes'] ?? []);
    }

    public function test_elliptical_recommendation_after_detail_resets_selected_movie(): void
    {
        $first = $this->ask('Thông tin chi tiết phim Sông Mây Xa');
        $next = $this->ask('đề xuất cho t', $first['context']);
        $this->assertSame('cinema_catalog', $next['intent']);
        $this->assertGreaterThanOrEqual(2, count($next['data']['movies'] ?? []));
    }

    public function test_negative_genre_preference_is_not_reversed_into_horror_recommendation(): void
    {
        DB::table('phims')->where('ten_phim', 'Trăng Non Đỏ')->update(['the_loai' => 'Kinh dị']);
        $response = $this->ask('gợi ý phim nhưng không thích kinh dị');
        if ($response['intent'] === 'clarify_support') {
            $this->assertEmpty($response['data']['movies'] ?? []);
        } else {
            $this->assertSame('cinema_catalog', $response['intent']);
            $this->assertNotEmpty($response['data']['movies']);
            foreach ($response['data']['movies'] as $movie) $this->assertNotSame('Kinh dị', $movie['the_loai']);
        }
    }

    public function test_negated_recommendation_is_clarified_instead_of_executed(): void
    {
        $response = $this->ask('không gợi ý phim');
        $this->assertSame('clarify_support', $response['intent']);
        $this->assertEmpty($response['data']['movies'] ?? []);
    }

    public function test_standalone_recommendation_is_not_treated_as_unknown_movie_title(): void
    {
        $response = $this->ask('gợi ý');
        $this->assertContains($response['intent'], ['clarify_support', 'cinema_catalog']);
        if ($response['intent'] === 'cinema_catalog') $this->assertNotEmpty($response['data']['movies']);
    }

    public function test_chinh_xac_time_suppresses_nearby_twenty_two_show(): void
    {
        $response = $this->ask('Lịch chiếu Sông Mây Xa hôm nay chính xác 23:00');
        $this->assertEmpty($response['data']['showtimes'] ?? []);
    }

    public function test_movie_named_mai_does_not_capture_relative_tomorrow_question(): void
    {
        $mai = DB::table('phims')->insertGetId(['ten_phim' => 'Mai', 'tinh_trang' => 2,
            'thoi_luong' => 106, 'noi_dung' => 'Nội dung phim Mai hư cấu.']);
        $schedule = $this->ask('lịch chiếu ngày mai');
        $this->assertShowKeys(['tomorrow14', 'tomorrow21'], $schedule);
        $detail = $this->ask('Chi tiết phim Mai');
        $this->assertSame('cinema_movie_detail', $detail['intent']);
        $this->assertSame([$mai], array_column($detail['data']['movies'] ?? [], 'id'));
    }

    public function test_dung_in_movie_title_does_not_disable_labeled_nearby_show(): void
    {
        $movie = DB::table('phims')->insertGetId(['ten_phim' => 'Đúng Lúc', 'tinh_trang' => 2, 'thoi_luong' => 106]);
        $room = DB::table('phong_chieus')->value('id');
        $show = DB::table('suat_chieus')->insertGetId(['id_phim' => $movie, 'id_phong_chieu' => $room,
            'ngay_chieu' => '2026-11-15', 'thoi_gian_bat_dau' => '21:00:00', 'thoi_gian_ket_thuc' => '23:00:00', 'tinh_trang' => 1]);
        DB::table('ves')->insert(['ma_ve' => 'EDGE-DUNG-LUC-21', 'gia_ve' => 83000, 'id_don_hang' => 0,
            'id_suat_chieu' => $show, 'ten_ghe' => 'A1', 'ma_loai_ghe' => 'ghe_thuong', 'tinh_trang' => 1]);
        $response = $this->ask('Lịch chiếu Đúng Lúc hôm nay 22:00');
        $this->assertSame([$show], array_column(array_column($response['data']['showtimes'] ?? [], 'showtime'), 'id'));
        $this->assertStringContainsString('gần nhất', $response['reply']);
        $this->assertStringContainsString('21:00', $response['reply']);
    }

    public function test_recommendation_excluding_named_movie_does_not_recommend_it(): void
    {
        $mai = DB::table('phims')->insertGetId(['ten_phim' => 'Mai', 'tinh_trang' => 2, 'thoi_luong' => 106]);
        $response = $this->ask('gợi ý phim khác ngoài Mai');
        if ($response['intent'] === 'clarify_support') {
            $this->assertEmpty($response['data']['movies'] ?? []);
        } else {
            $this->assertSame('cinema_catalog', $response['intent']);
            $this->assertNotContains($mai, array_column($response['data']['movies'] ?? [], 'id'));
        }
    }

    private function ask(string $message, ?string $context = null): array
    {
        $before = $this->state();
        DB::flushQueryLog(); DB::enableQueryLog();
        $response = $this->postJson('/api/client/chatbot/message', array_filter(['message' => $message, 'context' => $context], fn ($value) => $value !== null));
        $queries = DB::getQueryLog(); DB::disableQueryLog();
        $response->assertOk();
        $this->assertSame($before, $this->state());
        foreach ($queries as $query) $this->assertDoesNotMatchRegularExpression('/^\s*(insert|update|delete|replace|alter|drop|create|truncate)\b/i', $query['query']);
        Http::assertNothingSent(); Mail::assertNothingSent(); Bus::assertNothingDispatched(); Queue::assertNothingPushed();
        return $response->json();
    }

    private function assertShowKeys(array $keys, array $response): void
    {
        $expected = array_map(fn ($key) => $this->shows[$key], $keys);
        $actual = array_column(array_column($response['data']['showtimes'] ?? [], 'showtime'), 'id');
        sort($expected); sort($actual);
        $this->assertSame($expected, $actual);
    }

    private function state(): string
    {
        $state = [];
        foreach (['phims', 'suat_chieus', 'ghes', 'ves', 'don_hangs', 'khach_hangs'] as $table) $state[$table] = DB::table($table)->orderBy('id')->get()->all();
        return hash('sha256', json_encode($state, JSON_THROW_ON_ERROR));
    }

    private function seedCinema(): void
    {
        $movie = DB::table('phims')->insertGetId(['ten_phim' => 'Sông Mây Xa', 'the_loai' => 'Phiêu lưu', 'tinh_trang' => 2, 'thoi_luong' => 110, 'noi_dung' => 'Phim hư cấu kiểm thử.']);
        foreach (['Trăng Non Đỏ', 'Trăng Non Xanh'] as $title) DB::table('phims')->insert(['ten_phim' => $title, 'tinh_trang' => 2, 'thoi_luong' => 90]);
        $room = DB::table('phong_chieus')->insertGetId(['ten_phong' => 'Phòng Kiểm Thử', 'hang_ngang' => 2, 'hang_doc' => 2, 'is_active' => 1, 'tinh_trang' => 1]);
        foreach (['A1' => 'ghe_thuong', 'A2' => 'ghe_thuong', 'V1' => 'ghe_vip'] as $seat => $type) DB::table('ghes')->insert(['ten_ghe' => $seat, 'gia_ghe' => 999999, 'id_phong_chieu' => $room, 'ma_loai_ghe' => $type, 'tinh_trang' => 1]);
        foreach ([
            ['today14','2026-11-15','14:00:00',62000,82000,3],
            ['today19','2026-11-15','19:00:00',72000,92000,3],
            ['today21','2026-11-15','21:00:00',76000,96000,3],
            ['today22','2026-11-15','22:00:00',78000,98000,2],
            ['tomorrow14','2026-11-16','14:00:00',67000,87000,3],
            ['tomorrow21','2026-11-16','21:00:00',81000,101000,3],
            ['dayAfter18','2026-11-17','18:00:00',69000,89000,3],
        ] as [$key,$date,$time,$standard,$vip,$count]) {
            $id = DB::table('suat_chieus')->insertGetId(['id_phim' => $movie, 'id_phong_chieu' => $room, 'ngay_chieu' => $date,
                'thoi_gian_bat_dau' => $time, 'thoi_gian_ket_thuc' => '23:59:00', 'tinh_trang' => 1]);
            $this->shows[$key] = $id;
            foreach (['A1' => ['ghe_thuong',$standard], 'A2' => ['ghe_thuong',$standard], 'V1' => ['ghe_vip',$vip]] as $seat => [$type,$price]) DB::table('ves')->insert([
                'ma_ve' => 'EDGE-'.$key.'-'.$seat, 'gia_ve' => $price, 'id_don_hang' => $count === 2 && $seat === 'A2' ? 88 : 0,
                'id_suat_chieu' => $id, 'ten_ghe' => $seat, 'ma_loai_ghe' => $type, 'tinh_trang' => 1,
            ]);
        }
    }
}
