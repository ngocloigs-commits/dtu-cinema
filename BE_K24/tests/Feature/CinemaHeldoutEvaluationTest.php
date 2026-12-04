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

/** Sealed held-out evaluation: no model mock, no external I/O, no production data. */
class CinemaHeldoutEvaluationTest extends TestCase
{
    use RefreshDatabase;

    private const FIXTURE_SHA256 = '184070bb5292397b9e0e18214bf5abd0a48c1caf8780303bad165462b236dd1b';
    private array $movies = [];
    private array $shows = [];
    private array $movieData = [];
    private array $showData = [];

    public function test_sealed_heldout_cases_record_baseline_before_summary_assertion(): void
    {
        $path = base_path('tests/Fixtures/cinema-heldout-20261115.json');
        $this->assertSame(self::FIXTURE_SHA256, hash_file('sha256', $path), 'Held-out fixture changed after sealing.');
        $fixture = json_decode(file_get_contents($path), true, 64, JSON_THROW_ON_ERROR);
        $this->assertCount($fixture['case_count'], $fixture['cases']);
        $now = CarbonImmutable::parse($fixture['clock'], $fixture['timezone']);
        Carbon::setTestNow($now);
        CarbonImmutable::setTestNow($now);
        config(['chatbot_api.enabled' => false, 'chatbot_api.intent_enabled' => false,
            'chatbot_api.mode' => 'disabled', 'chatbot_api.api_key' => '', 'chatbot_api.endpoint' => '']);
        $this->app->instance(ChatIntentProvider::class, new DisabledChatIntentProvider);
        $this->app->instance(ChatResponseProvider::class, new DisabledChatProvider);
        Http::fake();
        Http::preventStrayRequests();
        $this->seedFixture($fixture);
        $results = [];
        try {
            foreach ($fixture['cases'] as $case) {
                $context = null;
                $turns = [];
                $caseErrors = [];
                foreach ($case['turns'] as $index => $turn) {
                    $before = $this->snapshot();
                    DB::flushQueryLog();
                    DB::enableQueryLog();
                    try {
                        $payload = ['message' => $turn['message']];
                        if ($context !== null) $payload['context'] = $context;
                        $response = $this->postJson('/api/client/chatbot/message', $payload);
                        $queries = DB::getQueryLog();
                        DB::disableQueryLog();
                        $data = $response->json();
                        $errors = $this->check($turn['expect'], $data, $response->status(), $now);
                        if ($before !== $this->snapshot()) $errors[] = 'business_records_mutated';
                        foreach ($queries as $query) {
                            if (preg_match('/^\s*(insert|update|delete|replace|alter|drop|create|truncate)\b/i', $query['query'])) $errors[] = 'write_query';
                        }
                        $context = is_string($data['context'] ?? null) ? $data['context'] : null;
                        $actual = is_array($data) ? $this->summary($data) : [];
                    } catch (\Throwable $error) {
                        DB::disableQueryLog();
                        $errors = ['exception:'.get_class($error)];
                        $context = null;
                        $actual = [];
                    }
                    $errors = array_values(array_unique($errors));
                    $turns[] = ['turn' => $index + 1, 'message' => $turn['message'], 'passed' => $errors === [], 'errors' => $errors, 'actual' => $actual];
                    foreach ($errors as $error) $caseErrors[] = 'turn'.($index + 1).':'.$error;
                }
                $results[] = ['id' => $case['id'], 'category' => $case['category'], 'passed' => $caseErrors === [], 'errors' => $caseErrors, 'turns' => $turns];
            }
            Http::assertNothingSent();
            Mail::assertNothingSent();
            Bus::assertNothingDispatched();
            Queue::assertNothingPushed();
            $passed = count(array_filter($results, fn ($row) => $row['passed']));
            $report = ['fixture_sha256' => self::FIXTURE_SHA256, 'clock' => $fixture['clock'], 'timezone' => $fixture['timezone'],
                'provider' => 'disabled', 'network_requests' => 0, 'mocked_interpretations' => 0,
                'cases' => count($results), 'passed' => $passed, 'failed' => count($results) - $passed, 'results' => $results];
            $output = getenv('HELDOUT_OUTPUT');
            if (is_string($output) && $output !== '') {
                $prefix = str_replace('\\', '/', dirname(base_path())).'/outputs/vietnamese-eval-20261115/heldout-';
                if (!str_starts_with(str_replace('\\', '/', $output), $prefix)) throw new \RuntimeException('Output must use the heldout artifact prefix.');
                if (!is_dir(dirname($output))) mkdir(dirname($output), 0777, true);
                file_put_contents($output, json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)."\n");
            }
            $failures = array_map(fn ($row) => $row['id'].' '.implode(', ', $row['errors']), array_filter($results, fn ($row) => !$row['passed']));
            $this->assertSame(count($results), $passed, 'Sealed held-out evaluation: '.$passed.'/'.count($results)." passed.\n".implode("\n", $failures));
        } finally {
            Carbon::setTestNow();
            CarbonImmutable::setTestNow();
            DB::disableQueryLog();
        }
    }

    private function check(array $expect, mixed $data, int $status, CarbonImmutable $now): array
    {
        if ($status !== 200 || !is_array($data)) return ['http_or_shape'];
        $errors = [];
        if (($data['handled'] ?? null) !== true) $errors[] = 'not_handled';
        $movieRows = $data['data']['movies'] ?? [];
        $showRows = $data['data']['showtimes'] ?? [];
        $movieIds = array_map('intval', array_column($movieRows, 'id'));
        $showIds = array_map('intval', array_column(array_column($showRows, 'showtime'), 'id'));
        foreach (['movies' => [$movieIds, $this->movies], 'shows' => [$showIds, $this->shows]] as $field => [$actual, $ids]) {
            if (!array_key_exists($field, $expect)) continue;
            $wanted = array_map(fn ($key) => $ids[$key], $expect[$field]);
            sort($wanted); sort($actual);
            if ($wanted !== $actual) $errors[] = $field.'_selection';
        }
        if (!empty($expect['no_movies']) && $movieIds !== []) $errors[] = 'unexpected_movies';
        if (!empty($expect['no_shows']) && $showIds !== []) $errors[] = 'unexpected_shows';
        if (isset($expect['intent']) && ($data['intent'] ?? '') !== $expect['intent']) $errors[] = 'intent';
        if (!empty($expect['forbid_detail']) && ($data['intent'] ?? '') === 'cinema_movie_detail') $errors[] = 'unexpected_detail';
        foreach ($expect['contains'] ?? [] as $text) if (!str_contains($data['reply'] ?? '', $text)) $errors[] = 'missing_text:'.$text;
        if (isset($expect['detail'])) {
            $record = $this->movieData[$expect['detail']];
            $first = $movieRows[0] ?? [];
            foreach (['ten_phim' => 'title', 'the_loai' => 'genre', 'thoi_luong' => 'duration', 'dao_dien' => 'director', 'dien_vien' => 'cast', 'noi_dung' => 'synopsis'] as $field => $fixtureField) {
                if (($first[$field] ?? null) !== $record[$fixtureField]) $errors[] = 'detail:'.$field;
            }
            foreach (['director', 'cast', 'synopsis'] as $field) if (!str_contains($data['reply'] ?? '', $record[$field])) $errors[] = 'reply_detail:'.$field;
        }
        foreach ($showRows as $row) {
            $show = $row['showtime'];
            $expectedShow = $this->showData[(int) $show['id']] ?? null;
            if ($expectedShow === null) { $errors[] = 'unknown_show'; continue; }
            if (($row['movie']['id'] ?? null) !== $this->movies[$expectedShow['movie']]) $errors[] = 'show_movie';
            if (($show['ngay_chieu'] ?? '') !== $expectedShow['date'] || ($show['thoi_gian_bat_dau'] ?? '') !== $expectedShow['time'].':00') $errors[] = 'show_datetime';
            foreach (['price_min', 'price_max'] as $field) if (isset($expect[$field]) && (int) ($show[$field] ?? -1) !== $expect[$field]) $errors[] = $field;
            if (isset($expect['minimum_seats']) && (int) ($show['available_seats'] ?? 0) < $expect['minimum_seats']) $errors[] = 'insufficient_seats';
            if ($expectedShow['status'] !== 1 || !$expectedShow['room_active'] || $expectedShow['held'] || $this->movieData[$expectedShow['movie']]['status'] !== 2) $errors[] = 'unbookable_show';
            if (CarbonImmutable::parse($expectedShow['date'].' '.$expectedShow['time'], 'Asia/Ho_Chi_Minh')->lte($now)) $errors[] = 'past_show';
        }
        if (!empty($expect['recommendation'])) {
            $choices = $movieIds;
            foreach ($showRows as $row) $choices[] = (int) $row['movie']['id'];
            $choices = array_values(array_unique($choices));
            $clarification = ($data['intent'] ?? '') === 'clarify_support'
                && preg_match('/the loai|sở thích|thích|chọn.*(ngày|giờ)|loại phim/iu', $data['reply'] ?? '')
                && !preg_match('/không tìm thấy|chưa tìm thấy/iu', $data['reply'] ?? '');
            if (count($choices) < 2 && !$clarification) $errors[] = 'recommendation_missing';
            if (isset($expect['exclude_only_movie']) && $choices === [$this->movies[$expect['exclude_only_movie']]]) $errors[] = 'stale_recommendation_subject';
            foreach (array_merge($movieRows, array_column($showRows, 'movie')) as $movie) {
                if (isset($expect['genre']) && ($movie['the_loai'] ?? '') !== $expect['genre']) $errors[] = 'recommendation_genre';
                if (!in_array((int) ($movie['tinh_trang'] ?? -1), [1, 2], true)) $errors[] = 'hidden_recommendation';
            }
        }
        return array_values(array_unique($errors));
    }

    private function seedFixture(array $fixture): void
    {
        foreach ($fixture['movies'] as $movie) {
            $this->movieData[$movie['key']] = $movie;
            $this->movies[$movie['key']] = DB::table('phims')->insertGetId(['ten_phim' => $movie['title'], 'the_loai' => $movie['genre'], 'tinh_trang' => $movie['status'],
                'thoi_luong' => $movie['duration'], 'dao_dien' => $movie['director'], 'dien_vien' => $movie['cast'], 'noi_dung' => $movie['synopsis'], 'ngay_phat_hanh' => '2026-11-01']);
        }
        $sequence = 0;
        foreach ($fixture['shows'] as $show) {
            $room = DB::table('phong_chieus')->insertGetId(['ten_phong' => 'Phòng thử '.$show['key'], 'hang_ngang' => 3, 'hang_doc' => 4, 'is_active' => (int) $show['room_active'], 'tinh_trang' => 1]);
            $id = DB::table('suat_chieus')->insertGetId(['id_phim' => $this->movies[$show['movie']], 'id_phong_chieu' => $room, 'ngay_chieu' => $show['date'],
                'thoi_gian_bat_dau' => $show['time'].':00', 'thoi_gian_ket_thuc' => CarbonImmutable::parse($show['date'].' '.$show['time'], 'Asia/Ho_Chi_Minh')->addMinutes(120)->format('H:i:s'), 'tinh_trang' => $show['status']]);
            $this->shows[$show['key']] = $id;
            $this->showData[$id] = $show;
            foreach (['normal' => ['A', 'ghe_thuong'], 'vip' => ['V', 'ghe_vip'], 'couple' => ['D', 'ghe_doi']] as $type => [$prefix, $seatType]) {
                for ($n = 1; $n <= $show[$type.'Count']; $n++) {
                    $seat = $prefix.$n;
                    DB::table('ghes')->insert(['ten_ghe' => $seat, 'ma_loai_ghe' => $seatType, 'gia_ghe' => 999999, 'id_phong_chieu' => $room, 'tinh_trang' => 1]);
                    DB::table('ves')->insert(['ma_ve' => 'HELDOUT-'.(++$sequence), 'gia_ve' => $show[$type.'Price'], 'ma_loai_ghe' => $seatType,
                        'id_don_hang' => $show['held'] ? 500 : 0, 'id_suat_chieu' => $id, 'ten_ghe' => $seat, 'tinh_trang' => 1, 'is_check_in' => 0]);
                }
            }
        }
    }

    private function snapshot(): string
    {
        $state = [];
        foreach (['phims', 'phong_chieus', 'ghes', 'suat_chieus', 'ves', 'don_hangs', 'khach_hangs'] as $table) $state[$table] = DB::table($table)->orderBy('id')->get()->all();
        return hash('sha256', json_encode($state, JSON_THROW_ON_ERROR));
    }

    private function summary(array $data): array
    {
        return ['intent' => $data['intent'] ?? null, 'type' => $data['type'] ?? null, 'reply' => $data['reply'] ?? null,
            'movie_keys' => array_map(fn ($id) => array_search((int) $id, $this->movies, true), array_column($data['data']['movies'] ?? [], 'id')),
            'shows' => array_map(fn ($row) => ['key' => array_search((int) $row['showtime']['id'], $this->shows, true)] + array_intersect_key($row['showtime'], array_flip(['ngay_chieu', 'thoi_gian_bat_dau', 'price_min', 'price_max', 'available_seats'])), $data['data']['showtimes'] ?? []),
            'has_context' => is_string($data['context'] ?? null)];
    }
}
