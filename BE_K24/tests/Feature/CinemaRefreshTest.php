<?php

namespace Tests\Feature;

use App\Services\CinemaCatalogService;
use App\Services\CinemaRefreshService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Mockery;
use Tests\TestCase;

class CinemaRefreshTest extends TestCase
{
    use RefreshDatabase;

    private int $roomId;

    private array $movieIds;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-11-02 08:00:00', 'Asia/Ho_Chi_Minh'));
        $this->roomId = DB::table('phong_chieus')->insertGetId([
            'ten_phong' => 'Test room', 'hang_ngang' => 2, 'hang_doc' => 1,
            'is_active' => 1, 'tinh_trang' => 1,
        ]);
        foreach (['A1', 'A2'] as $name) {
            DB::table('ghes')->insert([
                'ten_ghe' => $name, 'gia_ghe' => '65000', 'ma_loai_ghe' => 'ghe_thuong',
                'id_phong_chieu' => $this->roomId, 'tinh_trang' => 1,
            ]);
        }
        $this->movieIds = [
            $this->movie('Current long feature', '2026-10-30', 195),
            $this->movie('February feature', '2027-02-19', 110),
        ];
        $catalog = Mockery::mock(CinemaCatalogService::class);
        $catalog->shouldReceive('sync')->andReturnUsing(fn () => $this->movieIds);
        $catalog->shouldReceive('syncRoomsAndSeats')->andReturnNull();
        $catalog->shouldReceive('movies')->andReturn([]);
        $this->app->instance(CinemaCatalogService::class, $catalog);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_refresh_includes_both_endpoints_and_never_schedules_before_release(): void
    {
        $this->artisan('cinema:refresh', ['--from' => '2026-11-02', '--to' => '2027-02-20'])
            ->assertSuccessful();

        $this->assertDatabaseHas('suat_chieus', ['ngay_chieu' => '2026-11-02']);
        $this->assertDatabaseHas('suat_chieus', ['ngay_chieu' => '2027-02-20']);
        $this->assertSame(0, DB::table('suat_chieus')->where('id_phim', $this->movieIds[1])
            ->where('ngay_chieu', '<', '2027-02-19')->count());
        $this->assertDatabaseHas('suat_chieus', [
            'id_phim' => $this->movieIds[1], 'ngay_chieu' => '2027-02-20',
        ]);
        $this->assertSame(0, DB::table('suat_chieus')->where('ngay_chieu', '>', '2027-02-20')->count());
    }

    public function test_long_features_have_actual_end_times_and_fifteen_minutes_between_shows(): void
    {
        app(CinemaRefreshService::class)->refresh('2026-11-02', '2026-11-03');
        $shows = DB::table('suat_chieus')->orderBy('ngay_chieu')->orderBy('thoi_gian_bat_dau')->get();
        $previousEnd = null;
        foreach ($shows as $show) {
            $start = Carbon::parse($show->ngay_chieu.' '.$show->thoi_gian_bat_dau);
            $end = Carbon::parse($show->ngay_chieu.' '.$show->thoi_gian_ket_thuc);
            $this->assertSame(195, (int) $start->diffInMinutes($end));
            if ($previousEnd !== null) {
                $this->assertTrue($start->gte($previousEnd->copy()->addMinutes(15)));
            }
            $previousEnd = $end;
        }
    }

    public function test_repeat_keeps_show_and_ticket_ids_and_prices(): void
    {
        $service = app(CinemaRefreshService::class);
        $first = $service->refresh('2026-11-02', '2026-11-03');
        $showsBefore = DB::table('suat_chieus')->orderBy('id')->get()->toArray();
        $ticketsBefore = DB::table('ves')->orderBy('id')->get()->toArray();
        $second = $service->refresh('2026-11-02', '2026-11-03');

        $this->assertGreaterThan(0, $first['showtimes_created']);
        $this->assertSame(0, $second['showtimes_created']);
        $this->assertSame(0, $second['tickets_created']);
        $this->assertEquals($showsBefore, DB::table('suat_chieus')->orderBy('id')->get()->toArray());
        $this->assertEquals($ticketsBefore, DB::table('ves')->orderBy('id')->get()->toArray());
        foreach ($ticketsBefore as $ticket) {
            $show = DB::table('suat_chieus')->find($ticket->id_suat_chieu);
            $hour = (int) substr($show->thoi_gian_bat_dau, 0, 2);
            $this->assertSame(65000 + ($hour >= 19 ? 10000 : ($hour >= 14 ? 5000 : 0)), $ticket->gia_ve);
        }
    }

    public function test_retired_future_shows_are_replaced_but_reserved_paid_and_checked_in_shows_survive(): void
    {
        $old = $this->movie('Retired film', '2026-04-01', 90);
        $safe = $this->show($old, '2026-11-02', '09:00:00', '10:30:00');
        $reserved = $this->show($old, '2026-11-02', '11:30:00', '13:00:00');
        $paid = $this->show($old, '2026-11-03', '09:00:00', '10:30:00');
        $checkedIn = $this->show($old, '2026-11-03', '14:00:00', '15:30:00');
        $this->ticket($safe);
        $this->ticket($reserved, ['id_don_hang' => 987]);
        $this->ticket($paid, ['tinh_trang' => 2]);
        $this->ticket($checkedIn, ['is_check_in' => 1]);
        $protectedTickets = DB::table('ves')->whereIn('id_suat_chieu', [$reserved, $paid, $checkedIn])->get()->toArray();

        app(CinemaRefreshService::class)->refresh('2026-11-02', '2026-11-03');

        $this->assertDatabaseMissing('suat_chieus', ['id' => $safe]);
        $this->assertDatabaseMissing('ves', ['id_suat_chieu' => $safe]);
        foreach ([$reserved, $paid, $checkedIn] as $id) {
            $this->assertDatabaseHas('suat_chieus', ['id' => $id, 'id_phim' => $old]);
        }
        $this->assertEquals($protectedTickets, DB::table('ves')
            ->whereIn('id_suat_chieu', [$reserved, $paid, $checkedIn])->get()->toArray());
    }

    public function test_started_and_previous_day_overnight_shows_are_preserved_and_block_conflicts(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-02 10:00:00', 'Asia/Ho_Chi_Minh'));
        $old = $this->movie('Legacy', '2026-04-01', 90);
        $overnight = $this->show($old, '2026-11-01', '23:00:00', '12:00:00');
        $started = $this->show($old, '2026-11-02', '09:30:00', '13:00:00');
        app(CinemaRefreshService::class)->refresh('2026-11-02', '2026-11-02');

        $this->assertDatabaseHas('suat_chieus', ['id' => $overnight]);
        $this->assertDatabaseHas('suat_chieus', ['id' => $started]);
        $this->assertSame(0, DB::table('suat_chieus')->whereIn('id_phim', $this->movieIds)
            ->where('thoi_gian_bat_dau', '<', '13:15:00')->count());
    }

    public function test_reservation_committing_after_candidate_scan_is_rechecked_before_deletion(): void
    {
        $old = $this->movie('Retired concurrent film', '2026-04-01', 90);
        $show = $this->show($old, '2026-11-02', '11:30:00', '13:00:00');
        $this->ticket($show);
        $armed = true;
        // Simulate the booking commit becoming visible after the candidate SELECT has returned.
        // Real lock waits need MySQL; this interleaving guards against trusting that stale snapshot.
        DB::listen(function ($query) use ($show, &$armed) {
            if ($armed && str_contains($query->sql, 'select "id", "id_phim", "ngay_chieu", "thoi_gian_bat_dau"')
                && str_contains($query->sql, 'suat_chieus')) {
                $armed = false;
                DB::table('ves')->where('id_suat_chieu', $show)->update(['id_don_hang' => 456]);
            }
        });

        app(CinemaRefreshService::class)->refresh('2026-11-02', '2026-11-02');

        $this->assertFalse($armed, 'The reservation interleaving must have been exercised.');
        $this->assertDatabaseHas('suat_chieus', ['id' => $show, 'id_phim' => $old]);
        $this->assertDatabaseHas('ves', ['id_suat_chieu' => $show, 'id_don_hang' => 456]);
    }

    public function test_unbooked_catalog_shows_before_release_or_with_incorrect_runtime_are_replaced(): void
    {
        $beforeRelease = $this->show($this->movieIds[1], '2026-11-02', '11:30:00', '13:20:00');
        $wrongRuntime = $this->show($this->movieIds[0], '2026-11-02', '14:00:00', '14:30:00');
        $this->ticket($beforeRelease);
        $this->ticket($wrongRuntime);

        app(CinemaRefreshService::class)->refresh('2026-11-02', '2026-11-02');

        $this->assertDatabaseMissing('suat_chieus', ['id' => $beforeRelease]);
        $this->assertDatabaseMissing('suat_chieus', ['id' => $wrongRuntime]);
        $this->assertDatabaseMissing('ves', ['id_suat_chieu' => $beforeRelease]);
        $this->assertDatabaseMissing('ves', ['id_suat_chieu' => $wrongRuntime]);
        $this->assertDatabaseMissing('suat_chieus', ['id_phim' => $this->movieIds[1]]);
    }

    public function test_booked_show_blocks_the_full_updated_runtime_when_stored_end_is_shorter(): void
    {
        $booked = $this->show($this->movieIds[0], '2026-11-02', '09:00:00', '11:00:00');
        $this->ticket($booked, ['id_don_hang' => 789]);

        app(CinemaRefreshService::class)->refresh('2026-11-02', '2026-11-02');

        $this->assertDatabaseHas('suat_chieus', [
            'id' => $booked, 'thoi_gian_bat_dau' => '09:00:00', 'thoi_gian_ket_thuc' => '11:00:00',
        ]);
        $this->assertDatabaseMissing('suat_chieus', [
            'ngay_chieu' => '2026-11-02', 'thoi_gian_bat_dau' => '11:30:00',
        ]);
        $next = DB::table('suat_chieus')->where('ngay_chieu', '2026-11-02')
            ->where('id', '!=', $booked)->orderBy('thoi_gian_bat_dau')->first();
        $this->assertNotNull($next);
        // Current runtime is 195 minutes: 09:00 + 195 minutes + 15 minutes turnover = 12:30.
        $this->assertGreaterThanOrEqual('12:30:00', $next->thoi_gian_bat_dau);
    }

    public function test_dry_run_rolls_back_movies_seats_showtimes_and_tickets(): void
    {
        $before = $this->snapshot();
        $catalog = Mockery::mock(CinemaCatalogService::class);
        $catalog->shouldReceive('sync')->andReturnUsing(function () {
            $this->movie('Created only for preview', '2026-10-30', 120);

            return $this->movieIds;
        });
        $catalog->shouldReceive('syncRoomsAndSeats')->andReturnUsing(function () {
            DB::table('ghes')->insert([
                'ten_ghe' => 'A3', 'gia_ghe' => '65000', 'ma_loai_ghe' => 'ghe_thuong',
                'id_phong_chieu' => $this->roomId, 'tinh_trang' => 1,
            ]);
        });
        $catalog->shouldReceive('movies')->andReturn([]);
        $this->app->instance(CinemaCatalogService::class, $catalog);
        $result = app(CinemaRefreshService::class)->refresh('2026-11-02', '2026-11-03', true);
        $this->assertGreaterThan(0, $result['showtimes_created']);
        $this->assertGreaterThan(0, $result['tickets_created']);
        $this->assertSame($before, $this->snapshot());
    }

    public function test_uses_conservative_catalog_runtime_and_stops_at_planned_end_date(): void
    {
        DB::table('phims')->where('id', $this->movieIds[0])->update(['thoi_luong' => null]);
        $catalog = Mockery::mock(CinemaCatalogService::class);
        $catalog->shouldReceive('sync')->andReturn($this->movieIds);
        $catalog->shouldReceive('syncRoomsAndSeats')->andReturnNull();
        $catalog->shouldReceive('movies')->andReturn([[
            'ten_phim' => 'Current long feature', 'scheduling_runtime_minutes' => 210,
            'scheduling_until' => '2026-11-02',
        ]]);
        $this->app->instance(CinemaCatalogService::class, $catalog);

        app(CinemaRefreshService::class)->refresh('2026-11-02', '2026-11-03');

        $this->assertDatabaseHas('suat_chieus', [
            'ngay_chieu' => '2026-11-02', 'thoi_gian_bat_dau' => '09:00:00',
            'thoi_gian_ket_thuc' => '12:30:00',
        ]);
        $this->assertDatabaseMissing('suat_chieus', ['ngay_chieu' => '2026-11-03']);
    }

    public function test_missing_tickets_are_filled_without_changing_existing_reserved_ticket(): void
    {
        $showId = $this->show($this->movieIds[0], '2026-11-02', '19:00:00', '22:15:00');
        $this->ticket($showId, ['id_don_hang' => 123, 'gia_ve' => 42000]);
        $reserved = DB::table('ves')->where('id_suat_chieu', $showId)->first();

        $this->assertSame(1, app(CinemaRefreshService::class)->fillTickets(DB::table('suat_chieus')->find($showId)));

        $this->assertEquals($reserved, DB::table('ves')->find($reserved->id));
        $this->assertDatabaseHas('ves', [
            'id_suat_chieu' => $showId, 'ten_ghe' => 'A2', 'gia_ve' => 75000, 'id_don_hang' => 0,
        ]);
    }

    public function test_invalid_dates_fail_before_database_mutation(): void
    {
        $before = $this->snapshot();
        foreach ([['2026-11-31', '2027-02-20'], ['2027-02-21', '2027-02-20']] as [$from, $to]) {
            $this->artisan('cinema:refresh', ['--from' => $from, '--to' => $to])->assertFailed();
        }
        $this->assertSame($before, $this->snapshot());
    }

    private function movie(string $name, string $date, int $runtime): int
    {
        return DB::table('phims')->insertGetId([
            'ten_phim' => $name, 'ngay_phat_hanh' => $date, 'thoi_luong' => $runtime, 'tinh_trang' => 2,
        ]);
    }

    private function show(int $movie, string $date, string $start, string $end): int
    {
        return DB::table('suat_chieus')->insertGetId([
            'id_phim' => $movie, 'id_phong_chieu' => $this->roomId, 'ngay_chieu' => $date,
            'thoi_gian_bat_dau' => $start, 'thoi_gian_ket_thuc' => $end, 'tinh_trang' => 1,
        ]);
    }

    private function ticket(int $show, array $overrides = []): void
    {
        DB::table('ves')->insert(array_merge([
            'ma_ve' => 'TEST'.$show, 'id_suat_chieu' => $show, 'id_don_hang' => 0,
            'ten_ghe' => 'A1', 'ma_loai_ghe' => 'ghe_thuong', 'gia_ve' => 65000,
            'tinh_trang' => 1, 'is_check_in' => 0,
        ], $overrides));
    }

    private function snapshot(): array
    {
        $snapshot = [];
        foreach (['phims', 'phong_chieus', 'ghes', 'suat_chieus', 'ves'] as $table) {
            $snapshot[$table] = DB::table($table)->orderBy('id')->get()->toJson();
        }

        return $snapshot;
    }
}
