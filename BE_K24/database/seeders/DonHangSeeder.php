<?php

namespace Database\Seeders;

use App\Models\ChiTietDichVu;
use App\Models\DichVu;
use App\Models\DonHang;
use App\Models\KhachHang;
use App\Models\Ve;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DonHangSeeder extends Seeder
{
    public function run(): void
    {
        // Xác định connection hiện tại (mysql hoặc tenant)
        $connection = DB::getDefaultConnection();

        DB::connection($connection)->table('don_hangs')->truncate();
        DB::connection($connection)->table('chi_tiet_dich_vus')->truncate();

        // Sử dụng connection hiện tại cho các models
        $khachHangs = KhachHang::on($connection)->get();
        $dichVus = DichVu::on($connection)->get();
        $ves = Ve::on($connection)->where('id_don_hang', 0)->get();

        // Tạo 50 đơn hàng mẫu
        for ($i = 0; $i < 50; $i++) {
            if ($ves->count() == 0) break;

            $khachHang = $khachHangs->random();
            $soLuongVe = rand(1, 5);

            $veChon = $ves->random(min($soLuongVe, $ves->count()));
            $ves = $ves->diff($veChon); // Loại bỏ vé đã chọn

            $tongTienVe = $veChon->sum('gia_ve');
            $tongTienDv = 0;

            // Random 0-3 dịch vụ
            $soLuongDv = rand(0, 3);
            $dvs = $soLuongDv > 0 ? $dichVus->random($soLuongDv) : collect([]);

            foreach ($dvs as $dv) {
                $tongTienDv += $dv->gia;
            }

            $tongTien = $tongTienVe + $tongTienDv;

            // Random voucher (30% cơ hội có voucher)
            $voucher = null;
            $tien_giam_gia = 0;
            if (rand(1, 100) <= 30) {
                $voucher = \App\Models\Voucher::on($connection)
                    ->where('tinh_trang', 1)
                    ->where('thoi_gian_bat_dau', '<=', now())
                    ->where('thoi_gian_ket_thuc', '>=', now())
                    ->inRandomOrder()
                    ->first();

                if ($voucher) {
                    if ($voucher->so_giam_gia > 0) {
                        $tien_giam_gia = min($tongTien * $voucher->so_giam_gia / 100, $voucher->so_tien_giam_gia);
                    } else {
                        $tien_giam_gia = min($voucher->so_tien_giam_gia, $tongTien);
                    }
                }
            }

            do {
                $maDonHang = 'DH' . substr(Str::uuid()->toString(), 0, 8);
            } while (DonHang::on($connection)->where('ma_don_hang', $maDonHang)->exists());

            $donHang = DonHang::on($connection)->create([
                'id_khach_hang' => $khachHang->id,
                'ma_don_hang' => $maDonHang,
                'ngay_dat' => Carbon::today()->subDays(rand(0, 30)),
                'tien_thuc_nhan' => $tongTien - $tien_giam_gia,
                'tong_tien' => $tongTien,
                'giam_gia' => $tien_giam_gia,
                'is_thanh_toan' => rand(0, 1), // Random trạng thái thanh toán
                'id_voucher' => $voucher ? $voucher->id : 0
            ]);

            // Cập nhật vé
            Ve::on($connection)->whereIn('id', $veChon->pluck('id'))->update([
                'id_don_hang' => $donHang->id,
                'tinh_trang' => 2 // Đã thanh toán
            ]);

            // Tạo chi tiết dịch vụ
            foreach ($dvs as $dv) {
                ChiTietDichVu::on($connection)->create([
                    'id_don_hang' => $donHang->id,
                    'id_dich_vu' => $dv->id,
                    'don_gia' => $dv->gia,
                    'ghi_chu' => ''
                ]);
            }
        }
    }
}
