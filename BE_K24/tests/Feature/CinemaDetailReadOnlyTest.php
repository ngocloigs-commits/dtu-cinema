<?php

namespace Tests\Feature;

use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CinemaDetailReadOnlyTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_detail_reads_future_shows_without_deleting_expired_business_rows(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-15 19:45:00', 'Asia/Ho_Chi_Minh'));
        try {
            $movie = DB::table('phims')->insertGetId(['ten_phim'=>'Phim Kiểm Tra','tinh_trang'=>2]);
            $room = DB::table('phong_chieus')->insertGetId(['ten_phong'=>'Phòng Thử','hang_ngang'=>1,'hang_doc'=>1,'is_active'=>1,'tinh_trang'=>1]);
            $expired = DB::table('suat_chieus')->insertGetId(['id_phim'=>$movie,'id_phong_chieu'=>$room,'ngay_chieu'=>'2026-11-15','thoi_gian_bat_dau'=>'09:00:00','thoi_gian_ket_thuc'=>'11:00:00','tinh_trang'=>1]);
            $future = DB::table('suat_chieus')->insertGetId(['id_phim'=>$movie,'id_phong_chieu'=>$room,'ngay_chieu'=>'2026-11-16','thoi_gian_bat_dau'=>'09:00:00','thoi_gian_ket_thuc'=>'11:00:00','tinh_trang'=>1]);
            DB::table('ves')->insert(['ma_ve'=>'READ-ONLY-TEST','id_suat_chieu'=>$expired,'ten_ghe'=>'A1','ma_loai_ghe'=>'ghe_thuong','gia_ve'=>70000,'id_don_hang'=>0,'tinh_trang'=>1]);
            DB::flushQueryLog(); DB::enableQueryLog();
            $response = $this->postJson('/api/client/chi-tiet-phim/get-data',['id'=>$movie]);
            $queries = DB::getQueryLog(); DB::disableQueryLog();
            $response->assertOk()->assertJsonPath('status',true);
            $this->assertSame([$future],array_column($response->json('data_suat_chieu'),'id'));
            $this->assertDatabaseHas('suat_chieus',['id'=>$expired,'tinh_trang'=>1]);
            $this->assertDatabaseHas('ves',['id_suat_chieu'=>$expired,'ma_ve'=>'READ-ONLY-TEST']);
            foreach($queries as $query) $this->assertDoesNotMatchRegularExpression('/^\s*(insert|update|delete|replace|alter|drop|create|truncate)\b/i',$query['query']);
        } finally {
            DB::disableQueryLog(); Carbon::setTestNow();
        }
    }
}
