<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            BaiVietSeeder::class,
            ChucVuSeeder::class,
            ChucNangSeeder::class,
            KhachHangSeeder::class,
            NhanVienSeeder::class,
            PhimSeeder::class,
            PhongChieuSeeder::class,
            GheSeeder::class,
            SuatChieuSeeder::class,
            VeSeeder::class,
            DichVuSeeder::class,
            VoucherSeeder::class,
            SlideSeeder::class,
            PhanQuyenSeeder::class,
            ChiTietDichVuSeeder::class,
            DonHangSeeder::class,
            BinhLuanSeeder::class,
            DanhGiaSeeder::class,
        ]);
    }
}
