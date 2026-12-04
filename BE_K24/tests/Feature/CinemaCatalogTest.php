<?php

namespace Tests\Feature;

use App\Services\CinemaCatalogService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CinemaCatalogTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_catalog_refresh_preserves_legacy_ids_and_promotes_releases_by_vietnam_date(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-02 10:00:00', 'Asia/Ho_Chi_Minh'));
        $legacyId = DB::table('phims')->insertGetId(['ten_phim' => 'Phim cũ', 'tinh_trang' => 2]);
        $service = $this->getMockBuilder(CinemaCatalogService::class)->onlyMethods(['movies'])->getMock();
        $service->method('movies')->willReturn([
            ['ten_phim' => 'Phim tháng 11', 'ngay_phat_hanh' => '2026-11-20', 'thoi_luong' => null],
        ]);

        $ids = $service->sync();
        $this->assertDatabaseHas('phims', ['id' => $legacyId, 'ten_phim' => 'Phim cũ', 'tinh_trang' => 0]);
        $this->assertDatabaseHas('phims', ['id' => $ids[0], 'tinh_trang' => 1, 'thoi_luong' => null]);
        $this->assertSame($ids, $service->sync());

        Carbon::setTestNow(Carbon::parse('2026-11-20 00:01:00', 'Asia/Ho_Chi_Minh'));
        $service->syncStatuses();
        $this->assertDatabaseHas('phims', ['id' => $ids[0], 'tinh_trang' => 2]);
        Carbon::setTestNow(Carbon::parse('2027-01-16 00:01:00', 'Asia/Ho_Chi_Minh'));
        $service->syncStatuses();
        $this->assertDatabaseHas('phims', ['id' => $ids[0], 'tinh_trang' => 0]);
    }

    public function test_seat_sync_adds_missing_seats_without_changing_existing_seats(): void
    {
        $roomId = DB::table('phong_chieus')->insertGetId([
            'ten_phong' => 'Phòng hiện có', 'hang_ngang' => 4, 'hang_doc' => 2, 'is_active' => 1, 'tinh_trang' => 1,
        ]);
        $seatId = DB::table('ghes')->insertGetId([
            'id_phong_chieu' => $roomId, 'ten_ghe' => 'A1', 'gia_ghe' => '99000',
            'ma_loai_ghe' => 'ghe_vip', 'tinh_trang' => 0,
        ]);
        $service = new CinemaCatalogService;
        $service->syncRoomsAndSeats();
        $service->syncRoomsAndSeats();

        $this->assertDatabaseCount('phong_chieus', 1);
        $this->assertDatabaseCount('ghes', 6);
        $this->assertDatabaseHas('ghes', ['id' => $seatId, 'gia_ghe' => '99000', 'tinh_trang' => 0]);
        $this->assertDatabaseHas('ghes', ['ten_ghe' => 'B2', 'ma_loai_ghe' => 'ghe_doi', 'gia_ghe' => '85000']);
    }
}
