<?php

namespace Tests\Feature;

use App\Services\VariedCinemaScheduleService;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class VariedCinemaScheduleTest extends TestCase
{
    use RefreshDatabase;

    private array $movies = [];
    private array $rooms = [];

    protected function setUp(): void
    {
        parent::setUp();
        $now = CarbonImmutable::parse('2026-11-15 08:00:00', 'Asia/Ho_Chi_Minh');
        Carbon::setTestNow($now);
        CarbonImmutable::setTestNow($now);
        foreach (['Gió Mùa Hè' => 90, 'Sông Xanh' => 110, 'Đêm Trên Núi' => 150] as $name => $runtime) {
            $this->movies[] = $this->movie($name, $runtime);
        }
        for ($n = 1; $n <= 3; $n++) {
            $this->rooms[] = DB::table('phong_chieus')->insertGetId([
                'ten_phong' => 'Phòng thử '.$n, 'hang_ngang' => 3, 'hang_doc' => 2,
                'is_active' => 1, 'tinh_trang' => 1,
            ]);
        }
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    public function test_schedule_spans_inclusive_dates_varies_by_day_and_preserves_turnover(): void
    {
        app(VariedCinemaScheduleService::class)->generate('2026-11-15', '2026-11-17');
        $shows = DB::table('suat_chieus')->orderBy('ngay_chieu')->orderBy('thoi_gian_bat_dau')->get();
        $this->assertNotEmpty($shows);
        $this->assertSame('2026-11-15', $shows->min('ngay_chieu'));
        $this->assertSame('2026-11-17', $shows->max('ngay_chieu'));
        $this->assertSame('09:00:00', $shows->min('thoi_gian_bat_dau'));
        $this->assertSame('23:00:00', $shows->max('thoi_gian_bat_dau'));
        foreach ($this->movies as $id) $this->assertTrue($shows->contains('id_phim', $id));

        $signatures = [];
        foreach ($shows->groupBy('ngay_chieu') as $day => $daily) {
            $signatures[] = $daily->map(fn ($s) => [$s->id_phim, $s->id_phong_chieu, $s->thoi_gian_bat_dau])->toJson();
        }
        $this->assertGreaterThan(1, count(array_unique($signatures)));
        foreach ($shows->groupBy('id_phong_chieu') as $roomShows) {
            $previousEnd = null;
            foreach ($roomShows as $show) {
                [$start, $end] = $this->interval($show);
                $runtime = (int) DB::table('phims')->where('id', $show->id_phim)->value('thoi_luong');
                $this->assertSame($runtime, (int) $start->diffInMinutes($end));
                if ($previousEnd) $this->assertTrue($start->gte($previousEnd->addMinutes(15)));
                $previousEnd = $end;
            }
        }
    }

    public function test_release_dates_hidden_movies_and_missing_runtime_are_handled(): void
    {
        $later = $this->movie('Khởi Chiếu Ngày Mai', 100, '2026-11-16');
        $future = $this->movie('Ngoài Khoảng Lịch', 100, '2027-02-01');
        $hidden = $this->movie('Phim Đã Ẩn', 100, '2026-11-01', 0);
        $unknown = $this->movie('Chưa Có Thời Lượng', null);
        app(VariedCinemaScheduleService::class)->generate('2026-11-15', '2026-11-17');
        $this->assertDatabaseMissing('suat_chieus', ['id_phim' => $later, 'ngay_chieu' => '2026-11-15']);
        $this->assertDatabaseHas('suat_chieus', ['id_phim' => $later]);
        $this->assertDatabaseMissing('suat_chieus', ['id_phim' => $future]);
        $this->assertDatabaseMissing('suat_chieus', ['id_phim' => $hidden]);
        $this->assertDatabaseHas('suat_chieus', ['id_phim' => $unknown]);
        foreach (DB::table('suat_chieus')->where('id_phim', $unknown)->get() as $show) {
            [$start, $end] = $this->interval($show);
            $this->assertSame(180, (int) $start->diffInMinutes($end));
        }
    }

    public function test_additive_generation_preserves_existing_protected_unbooked_started_and_outside_rows(): void
    {
        $reserved = $this->show('2026-11-16', '09:00:00', '10:30:00');
        $paid = $this->show('2026-11-16', '12:00:00', '13:30:00');
        $checked = $this->show('2026-11-16', '15:00:00', '16:30:00');
        $unbooked = $this->show('2026-11-16', '18:00:00', '19:30:00');
        $started = $this->show('2026-11-15', '07:00:00', '08:30:00');
        $outside = $this->show('2027-01-02', '18:00:00', '19:30:00');
        $this->ticket($reserved, ['id_don_hang' => 123]);
        $this->ticket($paid, ['tinh_trang' => 2]);
        $this->ticket($checked, ['is_check_in' => 1]);
        $this->ticket($unbooked);
        $protected = DB::table('ves')->whereIn('id_suat_chieu', [$reserved, $paid, $checked])->orderBy('id')->get()->toJson();
        $allBefore = DB::table('suat_chieus')->orderBy('id')->get()->keyBy('id');
        app(VariedCinemaScheduleService::class)->generate('2026-11-15', '2026-11-17');
        foreach ([$reserved, $paid, $checked, $unbooked, $started, $outside] as $id) {
            $this->assertDatabaseHas('suat_chieus', ['id' => $id]);
            $this->assertEquals($allBefore[$id], DB::table('suat_chieus')->find($id));
        }
        $this->assertDatabaseHas('ves', ['id_suat_chieu' => $unbooked]);
        $this->assertSame($protected, DB::table('ves')->whereIn('id_suat_chieu', [$reserved, $paid, $checked])->where('ten_ghe', 'A1')->orderBy('id')->get()->toJson());
    }

    public function test_missing_seats_and_tickets_are_created_without_overwriting_custom_seats(): void
    {
        DB::table('ghes')->insert(['id_phong_chieu' => $this->rooms[0], 'ten_ghe' => 'A1', 'ma_loai_ghe' => 'ghe_vip', 'gia_ghe' => 91000, 'tinh_trang' => 1]);
        $seatBefore = DB::table('ghes')->where('id_phong_chieu', $this->rooms[0])->where('ten_ghe', 'A1')->first();
        $inactive = DB::table('phong_chieus')->insertGetId(['ten_phong' => 'Phòng tắt', 'hang_ngang' => 2, 'hang_doc' => 2, 'is_active' => 0, 'tinh_trang' => 1]);
        app(VariedCinemaScheduleService::class)->generate('2026-11-15', '2026-11-16');
        $this->assertEquals($seatBefore, DB::table('ghes')->find($seatBefore->id));
        $seats = DB::table('ghes')->where('id_phong_chieu', $this->rooms[0])->orderBy('ten_ghe')->pluck('ten_ghe')->all();
        $this->assertSame(['A1', 'A2', 'A3', 'B1'], $seats);
        $this->assertDatabaseMissing('suat_chieus', ['id_phong_chieu' => $inactive]);
        foreach (DB::table('suat_chieus')->get() as $show) {
            $roomSeats = DB::table('ghes')->where('id_phong_chieu', $show->id_phong_chieu)->get()->keyBy('ten_ghe');
            $tickets = DB::table('ves')->where('id_suat_chieu', $show->id)->get();
            $this->assertCount($roomSeats->count(), $tickets);
            foreach ($tickets as $ticket) {
                $seat = $roomSeats[$ticket->ten_ghe];
                $hour = (int) substr($show->thoi_gian_bat_dau, 0, 2);
                $this->assertSame((int) $seat->gia_ghe + ($hour >= 19 ? 10000 : ($hour >= 14 ? 5000 : 0)), (int) $ticket->gia_ve);
                $this->assertSame($seat->ma_loai_ghe, $ticket->ma_loai_ghe);
                $this->assertSame(0, (int) $ticket->id_don_hang);
            }
        }
    }

    public function test_dry_run_rolls_back_all_business_changes(): void
    {
        $before = $this->snapshot();
        app(VariedCinemaScheduleService::class)->generate('2026-11-15', '2026-11-17', true);
        $this->assertSame($before, $this->snapshot());
    }

    public function test_additive_rerun_does_not_duplicate_showtimes_or_tickets(): void
    {
        $service = app(VariedCinemaScheduleService::class);
        $service->generate('2026-11-15', '2026-11-17');
        $before = $this->snapshot();
        $service->generate('2026-11-15', '2026-11-17');
        $this->assertSame($before, $this->snapshot());
    }

    private function movie(string $title, ?int $runtime, string $release = '2026-11-01', int $status = 2): int
    {
        return DB::table('phims')->insertGetId(['ten_phim' => $title, 'ngay_phat_hanh' => $release, 'thoi_luong' => $runtime, 'tinh_trang' => $status]);
    }

    private function show(string $date, string $start, string $end): int
    {
        return DB::table('suat_chieus')->insertGetId(['id_phim' => $this->movies[0], 'id_phong_chieu' => $this->rooms[0], 'ngay_chieu' => $date, 'thoi_gian_bat_dau' => $start, 'thoi_gian_ket_thuc' => $end, 'tinh_trang' => 1]);
    }

    private function ticket(int $show, array $overrides = []): void
    {
        DB::table('ves')->insert(array_replace(['ma_ve' => 'VARIED-TEST-'.$show, 'id_suat_chieu' => $show, 'id_don_hang' => 0, 'ten_ghe' => 'A1', 'ma_loai_ghe' => 'ghe_thuong', 'gia_ve' => 65000, 'tinh_trang' => 1, 'is_check_in' => 0], $overrides));
    }

    private function interval(object $show): array
    {
        $start = CarbonImmutable::parse($show->ngay_chieu.' '.$show->thoi_gian_bat_dau, 'Asia/Ho_Chi_Minh');
        $end = CarbonImmutable::parse($show->ngay_chieu.' '.$show->thoi_gian_ket_thuc, 'Asia/Ho_Chi_Minh');
        if ($end->lte($start)) $end = $end->addDay();
        return [$start, $end];
    }

    private function snapshot(): string
    {
        $data = [];
        foreach (['phims', 'phong_chieus', 'ghes', 'suat_chieus', 'ves'] as $table) $data[$table] = DB::table($table)->orderBy('id')->get()->all();
        return hash('sha256', json_encode($data, JSON_THROW_ON_ERROR));
    }
}
