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
use Tests\TestCase;

/** Fresh fixed examples: model-free evaluation, never a mocked interpretation success. */
class CinemaVietnameseEvaluationTest extends TestCase
{
    use RefreshDatabase;

    private array $movies = [];
    private array $shows = [];
    private int $sequence = 0;

    public function test_offline_vietnamese_dataset_records_every_case_before_asserting_summary(): void
    {
        $path = base_path('tests/Fixtures/cinema-vietnamese-eval-20261115.json');
        $dataset = json_decode(file_get_contents($path), true, 64, JSON_THROW_ON_ERROR);
        $now = CarbonImmutable::parse($dataset['clock'], $dataset['timezone']);
        Carbon::setTestNow($now); CarbonImmutable::setTestNow($now);
        config(['chatbot_api.enabled' => false, 'chatbot_api.intent_enabled' => false,
            'chatbot_api.mode' => 'disabled', 'chatbot_api.api_key' => '', 'chatbot_api.endpoint' => '']);
        $this->app->instance(ChatIntentProvider::class, new DisabledChatIntentProvider);
        $this->app->instance(ChatResponseProvider::class, new DisabledChatProvider);
        Http::fake(); Http::preventStrayRequests();
        $this->seedCatalog();
        $results = [];
        try {
            foreach ($dataset['cases'] as $case) {
                $turns = []; $context = null; $caseErrors = [];
                foreach ($case['turns'] as $number => $turn) {
                    $before = $this->state();
                    DB::flushQueryLog(); DB::enableQueryLog();
                    try {
                        $payload = ['message' => $turn['message']];
                        if ($context !== null) $payload['context'] = $context;
                        $response = $this->postJson('/api/client/chatbot/message', $payload);
                        $queries = DB::getQueryLog(); DB::disableQueryLog();
                        $data = $response->json();
                        $errors = $this->check($turn['expect'], $data, $response->status());
                        if ($before !== $this->state()) $errors[] = 'business_records_mutated';
                        foreach ($queries as $query) {
                            if (preg_match('/^\s*(insert|update|delete|replace|alter|drop|create|truncate)\b/i', $query['query'])) $errors[] = 'write_query_detected';
                        }
                        $context = is_string($data['context'] ?? null) ? $data['context'] : null;
                        $actual = $this->summarize($data);
                    } catch (\Throwable $error) {
                        DB::disableQueryLog();
                        $errors = ['exception:'.get_class($error)];
                        $actual = [];
                        $context = null;
                    }
                    $turns[] = ['turn' => $number + 1, 'passed' => $errors === [], 'errors' => array_values(array_unique($errors)), 'actual' => $actual];
                    foreach ($errors as $error) $caseErrors[] = 'turn'.($number + 1).':'.$error;
                }
                $results[] = ['id' => $case['id'], 'category' => $case['category'], 'passed' => $caseErrors === [], 'errors' => $caseErrors, 'turns' => $turns];
            }
            Http::assertNothingSent(); Mail::assertNothingSent(); Bus::assertNothingDispatched(); Queue::assertNothingPushed();
            $passed = count(array_filter($results, fn ($row) => $row['passed']));
            $report = [
                'dataset_sha256' => hash_file('sha256', $path), 'clock' => $dataset['clock'], 'timezone' => $dataset['timezone'],
                'provider' => 'disabled', 'network_requests' => 0, 'model_interpretation_mocked' => false,
                'cases' => count($results), 'passed' => $passed, 'failed' => count($results) - $passed,
                'results' => $results,
            ];
            $output = getenv('EVAL_OUTPUT');
            if (is_string($output) && $output !== '') {
                $directory = dirname($output);
                if (!is_dir($directory)) mkdir($directory, 0777, true);
                file_put_contents($output, json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)."\n");
            }
            $failures = array_map(fn ($row) => $row['id'].' '.implode(', ', $row['errors']), array_filter($results, fn ($row) => !$row['passed']));
            $this->assertSame(count($results), $passed, 'Offline evaluation: '.$passed.'/'.count($results)." passed.\n".implode("\n", $failures));
        } finally {
            Carbon::setTestNow(); CarbonImmutable::setTestNow(); DB::disableQueryLog();
        }
    }

    private function check(array $expected, mixed $data, int $status): array
    {
        $errors = [];
        if ($status !== 200) return ['http_status_'.$status];
        if (!is_array($data)) return ['non_object_response'];
        if (($data['handled'] ?? false) !== true) $errors[] = 'not_handled';
        $movies = array_map('intval', array_column($data['data']['movies'] ?? [], 'id'));
        $shows = array_map('intval', array_column(array_column($data['data']['showtimes'] ?? [], 'showtime'), 'id'));
        if (isset($expected['movie_ids'])) {
            $wanted = array_map(fn ($key) => $this->movies[$key], $expected['movie_ids']); sort($wanted); sort($movies);
            if ($wanted !== $movies) $errors[] = 'movie_selection';
        }
        if (isset($expected['show_ids'])) {
            $wanted = array_map(fn ($key) => $this->shows[$key], $expected['show_ids']); sort($wanted); sort($shows);
            if ($wanted !== $shows) $errors[] = 'show_selection';
        }
        if (!empty($expected['no_movies']) && $movies !== []) $errors[] = 'unexpected_movies';
        if (!empty($expected['no_showtimes']) && $shows !== []) $errors[] = 'unexpected_shows';
        if (isset($expected['intent']) && ($data['intent'] ?? null) !== $expected['intent']) $errors[] = 'intent';
        if (!empty($expected['not_detail']) && ($data['intent'] ?? null) === 'cinema_movie_detail') $errors[] = 'unexpected_detail';
        foreach ($data['data']['showtimes'] ?? [] as $item) {
            $show = $item['showtime'];
            if (isset($expected['date']) && ($show['ngay_chieu'] ?? null) !== $expected['date']) $errors[] = 'date';
            foreach (['price_min', 'price_max'] as $field) if (isset($expected[$field]) && (int) ($show[$field] ?? -1) !== $expected[$field]) $errors[] = $field;
        }
        return array_values(array_unique($errors));
    }

    private function summarize(array $data): array
    {
        return ['intent' => $data['intent'] ?? null, 'type' => $data['type'] ?? null,
            'movie_ids' => array_column($data['data']['movies'] ?? [], 'id'),
            'shows' => array_map(fn ($row) => array_intersect_key($row['showtime'], array_flip(['id', 'ngay_chieu', 'thoi_gian_bat_dau', 'price_min', 'price_max', 'available_seats'])), $data['data']['showtimes'] ?? []),
            'has_context' => is_string($data['context'] ?? null)];
    }

    private function state(): string
    {
        $state = [];
        foreach (['phims', 'phong_chieus', 'ghes', 'suat_chieus', 'ves', 'don_hangs', 'khach_hangs'] as $table) $state[$table] = DB::table($table)->orderBy('id')->get()->all();
        return hash('sha256', json_encode($state, JSON_THROW_ON_ERROR));
    }

    private function seedCatalog(): void
    {
        foreach ([
            'gio' => ['Mùa Gió Trên Đồi', 'Phiêu lưu', 2], 'tau' => ['Chuyến Tàu Đêm', 'Tâm lý', 2],
            'sao' => ['Ánh Sao Cuối Phố', 'Tình cảm', 2], 'trangdo' => ['Ánh Trăng Đỏ', 'Kinh dị', 2],
            'trangxanh' => ['Ánh Trăng Xanh', 'Hoạt hình', 2], 'hidden' => ['Bức Thư Bí Mật', 'Phiêu lưu', 0],
        ] as $key => [$title, $genre, $status]) {
            $this->movies[$key] = DB::table('phims')->insertGetId(['ten_phim' => $title, 'the_loai' => $genre,
                'tinh_trang' => $status, 'thoi_luong' => 112, 'dao_dien' => 'Đạo Diễn Hư Cấu',
                'dien_vien' => 'Diễn Viên Hư Cấu', 'noi_dung' => 'Một câu chuyện hư cấu phục vụ kiểm thử.', 'ngay_phat_hanh' => '2026-11-01']);
        }
        $room = DB::table('phong_chieus')->insertGetId(['ten_phong' => 'Phòng Hư Cấu', 'hang_ngang' => 6, 'hang_doc' => 6, 'is_active' => 1, 'tinh_trang' => 1]);
        foreach (['A1' => 'ghe_thuong', 'V1' => 'ghe_vip', 'D1' => 'ghe_doi'] as $name => $type) DB::table('ghes')->insert(['ten_ghe' => $name, 'ma_loai_ghe' => $type, 'gia_ghe' => 999999, 'id_phong_chieu' => $room, 'tinh_trang' => 1]);
        foreach ([
            ['gio14','gio','2026-11-15','14:00:00',60000,80000,120000],
            ['gio1630','gio','2026-11-15','16:30:00',65000,85000,125000],
            ['gio19','gio','2026-11-15','19:00:00',71000,91000,131000],
            ['gio21','gio','2026-11-15','21:00:00',76000,96000,136000],
            ['gioMai14','gio','2026-11-16','14:00:00',76000,96000,150000],
            ['gioMai19','gio','2026-11-16','19:00:00',79000,99000,159000],
            ['gioKia18','gio','2026-11-17','18:00:00',68000,88000,128000],
            ['tau1530','tau','2026-11-15','15:30:00',62000,82000,null],
            ['tau2030','tau','2026-11-15','20:30:00',65000,85000,null],
            ['sao20','sao','2026-11-15','20:00:00',50000,70000,null],
        ] as [$key,$movie,$date,$time,$normal,$vip,$couple]) {
            $show = DB::table('suat_chieus')->insertGetId(['id_phim' => $this->movies[$movie], 'id_phong_chieu' => $room,
                'ngay_chieu' => $date, 'thoi_gian_bat_dau' => $time, 'thoi_gian_ket_thuc' => '23:00:00', 'tinh_trang' => 1]);
            $this->shows[$key] = $show;
            foreach (['A1' => [$normal,'ghe_thuong'], 'V1' => [$vip,'ghe_vip'], 'D1' => [$couple,'ghe_doi']] as $name => [$price,$type]) {
                if ($price === null) continue;
                DB::table('ves')->insert(['ma_ve' => 'VI-EVAL-'.(++$this->sequence), 'gia_ve' => $price,
                    'id_don_hang' => 0, 'id_suat_chieu' => $show, 'ten_ghe' => $name, 'ma_loai_ghe' => $type,
                    'tinh_trang' => $movie === 'sao' ? 2 : 1]);
            }
        }
    }
}
