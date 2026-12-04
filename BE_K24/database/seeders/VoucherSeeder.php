<?php

namespace Database\Seeders;

use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class VoucherSeeder extends Seeder
{
    public function run(): void
    {
        $vouchers = [
            [
                'ma_code' => 'WELCOME2026',
                'thoi_gian_bat_dau' => Carbon::now()->subDay(),
                'thoi_gian_ket_thuc' => Carbon::now()->addMonths(3),
                'so_giam_gia' => 10,
                'so_tien_toi_da' => 120000,
                'so_tien_giam_gia' => 30000,
                'tinh_trang' => 1,
            ],
            [
                'ma_code' => 'COMBO25K',
                'thoi_gian_bat_dau' => Carbon::now()->subDay(),
                'thoi_gian_ket_thuc' => Carbon::now()->addMonths(2),
                'so_giam_gia' => 0,
                'so_tien_toi_da' => 150000,
                'so_tien_giam_gia' => 25000,
                'tinh_trang' => 1,
            ],
            [
                'ma_code' => 'STUDENT15',
                'thoi_gian_bat_dau' => Carbon::now()->subDay(),
                'thoi_gian_ket_thuc' => Carbon::now()->addMonths(2),
                'so_giam_gia' => 15,
                'so_tien_toi_da' => 90000,
                'so_tien_giam_gia' => 25000,
                'tinh_trang' => 1,
            ],
            [
                'ma_code' => 'WEEKEND20',
                'thoi_gian_bat_dau' => Carbon::now()->subDay(),
                'thoi_gian_ket_thuc' => Carbon::now()->addMonths(2),
                'so_giam_gia' => 20,
                'so_tien_toi_da' => 180000,
                'so_tien_giam_gia' => 50000,
                'tinh_trang' => 1,
            ],
            [
                'ma_code' => 'FAMILY50K',
                'thoi_gian_bat_dau' => Carbon::now()->subDay(),
                'thoi_gian_ket_thuc' => Carbon::now()->addMonths(4),
                'so_giam_gia' => 0,
                'so_tien_toi_da' => 300000,
                'so_tien_giam_gia' => 50000,
                'tinh_trang' => 1,
            ],
            [
                'ma_code' => 'SUMMER2026',
                'thoi_gian_bat_dau' => Carbon::now()->subDay(),
                'thoi_gian_ket_thuc' => Carbon::now()->addMonths(4),
                'so_giam_gia' => 25,
                'so_tien_toi_da' => 250000,
                'so_tien_giam_gia' => 70000,
                'tinh_trang' => 1,
            ],
        ];

        DB::table('vouchers')->truncate();
        DB::table('vouchers')->insert($vouchers);
    }
}
