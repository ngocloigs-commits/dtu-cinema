<?php

namespace Tests\Feature;

use App\Services\BalancedCinemaScheduleService;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{Bus, DB, Http, Mail, Queue};
use Tests\TestCase;

class BalancedCinemaScheduleTest extends TestCase
{
    use RefreshDatabase;

    private array $movies = [];
    private array $rooms = [];

    protected function setUp(): void
    {
        parent::setUp();
        $now = CarbonImmutable::parse('2026-11-15 20:00:00', 'Asia/Ho_Chi_Minh');
        Carbon::setTestNow($now);
        CarbonImmutable::setTestNow($now);
        foreach (range(1, 8) as $number) {
            $this->movies[] = $this->movie('Phim thử '.$number, 85 + $number * 3);
        }
        foreach (range(1, 4) as $number) {
            $this->rooms[] = DB::table('phong_chieus')->insertGetId([
                'ten_phong' => 'Phòng thử '.$number, 'hang_ngang' => 4, 'hang_doc' => 2,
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

    public function test_selected_films_get_multiple_time_bands_and_vary_between_days(): void
    {
        app(BalancedCinemaScheduleService::class)->generate('2026-11-16', '2026-11-18');
        $shows = DB::table('suat_chieus')->orderBy('ngay_chieu')->orderBy('thoi_gian_bat_dau')->get();
        $this->assertSame('2026-11-16', $shows->min('ngay_chieu'));
        $this->assertSame('2026-11-18', $shows->max('ngay_chieu'));
        $this->assertEqualsCanonicalizing($this->movies, $shows->pluck('id_phim')->unique()->all());
        $signatures = [];
        foreach ($shows->groupBy('ngay_chieu') as $day => $daily) {
            $this->assertGreaterThanOrEqual(6, $daily->pluck('id_phim')->unique()->count());
            foreach ($daily->groupBy('id_phim') as $filmShows) {
                $this->assertGreaterThanOrEqual(2, $filmShows->count());
                $this->assertLessThanOrEqual(3, $filmShows->count());
                $bands = $filmShows->map(fn ($show) => $this->timeBand($show->thoi_gian_bat_dau))->unique();
                $this->assertGreaterThanOrEqual(2, $bands->count(), 'Repeated screenings must offer different parts of the day.');
            }
            $signatures[] = $daily->map(fn ($show) => [$show->id_phim, $show->id_phong_chieu, $show->thoi_gian_bat_dau])->toJson();
        }
        $this->assertGreaterThan(1, count(array_unique($signatures)));
        $this->assertScheduleValid($shows);
        $this->assertNoExternalEffects();
    }

    public function test_booked_paid_checked_cancelled_snapshot_past_today_and_other_room_rows_are_preserved(): void
    {
        $protected = [];
        foreach (['owned', 'paid', 'checked', 'cancelled'] as $offset => $kind) {
            $show = $this->show('2026-11-16', sprintf('%02d:00:00', 9 + $offset * 3));
            $ticket = $this->ticket($show, match ($kind) {
                'owned' => ['id_don_hang' => 100], 'paid' => ['tinh_trang' => 2],
                'checked' => ['is_check_in' => 1], default => [],
            });
            if ($kind === 'cancelled') {
                DB::table('don_hangs')->insert([
                    'ma_don_hang' => 'CANCEL-SNAPSHOT', 'id_khach_hang' => 1,
                    'tong_tien' => 65000, 'giam_gia' => 0, 'tien_thuc_nhan' => 65000,
                    'id_voucher' => 0, 'ngay_dat' => '2026-11-15 15:00:00',
                    'is_thanh_toan' => 0, 'trang_thai' => 2,
                    'du_lieu_ve_huy' => json_encode([['id' => $ticket, 'id_suat_chieu' => $show, 'ten_ghe' => 'A1', 'gia_ve' => 65000]]),
                ]);
            }
            $protected[] = $show;
        }
        $qaRoom = DB::table('phong_chieus')->insertGetId(['ten_phong' => 'Phòng tắt', 'hang_ngang' => 4, 'hang_doc' => 2, 'is_active' => 0, 'tinh_trang' => 1]);
        foreach ([['2026-11-14', $this->rooms[0]], ['2026-11-15', $this->rooms[0]], ['2026-11-19', $this->rooms[0]], ['2026-11-17', $qaRoom]] as [$day, $room]) {
            $show = $this->show($day, '09:00:00', $room);
            $this->ticket($show);
            $protected[] = $show;
        }
        $replaceable = $this->show('2026-11-17', '12:00:00');
        $this->ticket($replaceable);
        $beforeShows = DB::table('suat_chieus')->whereIn('id', $protected)->orderBy('id')->get()->toJson();
        $beforeTickets = DB::table('ves')->whereIn('id_suat_chieu', $protected)->orderBy('id')->get()->toJson();
        $beforeOrders = DB::table('don_hangs')->orderBy('id')->get()->toJson();
        app(BalancedCinemaScheduleService::class)->generate('2026-11-16', '2026-11-18');
        $this->assertSame($beforeShows, DB::table('suat_chieus')->whereIn('id', $protected)->orderBy('id')->get()->toJson());
        $this->assertSame($beforeTickets, DB::table('ves')->whereIn('id_suat_chieu', $protected)->orderBy('id')->get()->toJson());
        $this->assertSame($beforeOrders, DB::table('don_hangs')->orderBy('id')->get()->toJson());
        $this->assertDatabaseMissing('suat_chieus', ['id' => $replaceable]);
        $this->assertDatabaseMissing('ves', ['id_suat_chieu' => $replaceable]);
        $this->assertScheduleValid(DB::table('suat_chieus')->whereIn('id_phong_chieu', $this->rooms)->orderBy('ngay_chieu')->orderBy('thoi_gian_bat_dau')->get());
    }

    public function test_release_dates_runtime_fallback_and_ticket_prices_respect_existing_seats(): void
    {
        $later = $this->movie('Phim mới', 97, '2026-11-18', 1);
        $future = $this->movie('Phim chưa phát hành', 100, '2027-01-02', 1);
        $hidden = $this->movie('Phim ẩn', 100, '2026-11-01', 0);
        $unknown = $this->movie('Phim chưa có thời lượng', null);
        $seat = DB::table('ghes')->insertGetId(['id_phong_chieu' => $this->rooms[0], 'ten_ghe' => 'A1', 'gia_ghe' => 91000, 'ma_loai_ghe' => 'ghe_vip', 'tinh_trang' => 1]);
        $invalid = DB::table('ghes')->insertGetId(['id_phong_chieu' => $this->rooms[0], 'ten_ghe' => 'A9', 'gia_ghe' => 65000, 'ma_loai_ghe' => 'ghe_thuong', 'tinh_trang' => 1]);
        $beforeSeat = DB::table('ghes')->find($seat);
        $beforeMovies = DB::table('phims')->orderBy('id')->get()->toJson();
        app(BalancedCinemaScheduleService::class)->generate('2026-11-16', '2026-11-18');
        $this->assertEquals($beforeSeat, DB::table('ghes')->find($seat));
        $this->assertNotNull(DB::table('ghes')->find($invalid));
        $this->assertSame($beforeMovies, DB::table('phims')->orderBy('id')->get()->toJson());
        $this->assertDatabaseMissing('suat_chieus', ['id_phim' => $future]);
        $this->assertDatabaseMissing('suat_chieus', ['id_phim' => $hidden]);
        $this->assertDatabaseMissing('suat_chieus', ['id_phim' => $later, 'ngay_chieu' => '2026-11-16']);
        $this->assertDatabaseMissing('suat_chieus', ['id_phim' => $later, 'ngay_chieu' => '2026-11-17']);
        $this->assertDatabaseHas('suat_chieus', ['id_phim' => $later]);
        $this->assertDatabaseHas('suat_chieus', ['id_phim' => $unknown]);
        foreach (DB::table('suat_chieus')->get() as $show) {
            $tickets = DB::table('ves')->where('id_suat_chieu', $show->id)->get();
            $this->assertCount(6, $tickets);
            $this->assertCount(6, $tickets->pluck('ten_ghe')->unique());
            $this->assertFalse($tickets->contains('ten_ghe', 'A9'));
            foreach ($tickets as $ticket) {
                $sourceSeat = DB::table('ghes')->where('id_phong_chieu', $show->id_phong_chieu)->where('ten_ghe', $ticket->ten_ghe)->first();
                $hour = (int) substr($show->thoi_gian_bat_dau, 0, 2);
                $this->assertSame((int) $sourceSeat->gia_ghe + ($hour >= 19 ? 10000 : ($hour >= 14 ? 5000 : 0)), (int) $ticket->gia_ve);
                $this->assertSame($sourceSeat->ma_loai_ghe, $ticket->ma_loai_ghe);
                $this->assertSame(1, (int) $ticket->tinh_trang);
                $this->assertSame(0, (int) $ticket->id_don_hang);
                $this->assertSame(0, (int) $ticket->is_check_in);
            }
        }
        $this->assertScheduleValid(DB::table('suat_chieus')->orderBy('ngay_chieu')->orderBy('thoi_gian_bat_dau')->get());
    }

    public function test_dry_run_rolls_back_replacement_seats_and_tickets(): void
    {
        $this->ticket($this->show('2026-11-16', '12:00:00'));
        $before = $this->snapshot();
        app(BalancedCinemaScheduleService::class)->generate('2026-11-16', '2026-11-18', true);
        $this->assertSame($before, $this->snapshot());
        $this->assertNoExternalEffects();
    }

    public function test_production_environment_refuses_rebalancing_without_modifying_data(): void
    {
        $before = $this->snapshot();
        $service = app(BalancedCinemaScheduleService::class);
        $this->app->instance('env', 'production');
        $rejected = false;
        try {
            $service->generate('2026-11-16', '2026-11-18');
        } catch (\Throwable) {
            $rejected = true;
        } finally {
            $this->app->instance('env', 'testing');
        }
        $this->assertTrue($rejected);
        $this->assertSame($before, $this->snapshot());
    }

    public function test_invalid_or_current_day_ranges_are_rejected_without_changes(): void
    {
        $service = app(BalancedCinemaScheduleService::class);
        $before = $this->snapshot();
        foreach ([['2026-11-15', '2026-11-18'], ['2026-11-14', '2026-11-18'], ['2026-11-18', '2026-11-16'], ['2026-11-16', '2027-03-01']] as [$from, $to]) {
            $rejected = false;
            try {
                $service->generate($from, $to);
            } catch (\InvalidArgumentException) {
                $rejected = true;
            }
            $this->assertTrue($rejected, 'Only bounded, increasing, entirely future day ranges may be rebuilt.');
            $this->assertSame($before, $this->snapshot());
        }
    }

    private function movie(string $title, ?int $runtime, string $release = '2026-11-01', int $status = 2): int
    {
        return DB::table('phims')->insertGetId(['ten_phim' => $title, 'ngay_phat_hanh' => $release, 'thoi_luong' => $runtime, 'tinh_trang' => $status]);
    }

    private function show(string $day, string $start, ?int $room = null): int
    {
        return DB::table('suat_chieus')->insertGetId(['id_phim' => $this->movies[0], 'id_phong_chieu' => $room ?? $this->rooms[0], 'ngay_chieu' => $day,
            'thoi_gian_bat_dau' => $start, 'thoi_gian_ket_thuc' => CarbonImmutable::parse($start)->addMinutes(88)->format('H:i:s'), 'tinh_trang' => 1]);
    }

    private function ticket(int $show, array $overrides = []): int
    {
        return DB::table('ves')->insertGetId(array_replace(['ma_ve' => 'BALANCED-TEST-'.$show, 'id_suat_chieu' => $show, 'id_don_hang' => 0,
            'ten_ghe' => 'A1', 'ma_loai_ghe' => 'ghe_thuong', 'gia_ve' => 65000, 'tinh_trang' => 1, 'is_check_in' => 0], $overrides));
    }

    private function assertScheduleValid($shows): void
    {
        foreach ($shows->groupBy('id_phong_chieu') as $roomShows) {
            $previousEnd = null;
            foreach ($roomShows as $show) {
                $start = CarbonImmutable::parse($show->ngay_chieu.' '.$show->thoi_gian_bat_dau, 'Asia/Ho_Chi_Minh');
                $end = CarbonImmutable::parse($show->ngay_chieu.' '.$show->thoi_gian_ket_thuc, 'Asia/Ho_Chi_Minh');
                if ($end->lte($start)) $end = $end->addDay();
                $runtime = DB::table('phims')->where('id', $show->id_phim)->value('thoi_luong') ?: 180;
                $this->assertSame((int) $runtime, (int) $start->diffInMinutes($end));
                $this->assertGreaterThanOrEqual('09:00:00', $show->thoi_gian_bat_dau);
                $this->assertLessThanOrEqual('23:00:00', $show->thoi_gian_bat_dau);
                if ($previousEnd) $this->assertTrue($start->gte($previousEnd->addMinutes(15)), 'Screenings must leave 15 minutes turnover, including across midnight.');
                $previousEnd = $end;
            }
        }
    }

    private function timeBand(string $time): string
    {
        return $time < '13:00:00' ? 'morning' : ($time < '18:00:00' ? 'afternoon' : 'evening');
    }

    private function snapshot(): string
    {
        $rows = [];
        foreach (['phims', 'phong_chieus', 'ghes', 'suat_chieus', 'ves', 'don_hangs', 'khach_hangs', 'dich_vus', 'chi_tiet_dich_vus'] as $table) {
            $rows[$table] = DB::table($table)->orderBy('id')->get()->all();
        }
        return hash('sha256', json_encode($rows, JSON_THROW_ON_ERROR));
    }

    private function assertNoExternalEffects(): void
    {
        Http::assertNothingSent();
        Mail::assertNothingSent();
        Bus::assertNothingDispatched();
        Queue::assertNothingPushed();
    }
}
