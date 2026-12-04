<?php

namespace Database\Seeders;

use App\Models\ChiTietDichVu;
use App\Models\DichVu;
use App\Models\DonHang;
use App\Models\KhachHang;
use App\Models\Ve;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DonHangSampleSeeder extends Seeder
{
    public function run(): void
    {
        $khachHang = KhachHang::first();
        $dichVu = DichVu::where('tinh_trang', 1)->first();
        $veTrong = Ve::where('id_don_hang', 0)->take(4)->get();

        if (!$khachHang || $veTrong->count() < 3) {
            return;
        }

        $donHangData = [
            ['ves' => $veTrong->slice(0, 1), 'dich_vu' => null, 'is_thanh_toan' => 1],
            ['ves' => $veTrong->slice(1, 1), 'dich_vu' => null, 'is_thanh_toan' => 0],
            ['ves' => $veTrong->slice(2, 2), 'dich_vu' => $dichVu, 'is_thanh_toan' => 1],
        ];

        foreach ($donHangData as $data) {
            $tongTienVe = $data['ves']->sum('gia_ve');
            $tongTienDichVu = $data['dich_vu'] ? $data['dich_vu']->gia : 0;
            $tongTien = $tongTienVe + $tongTienDichVu;

            $donHang = DonHang::create([
                'id_khach_hang' => $khachHang->id,
                'ma_don_hang' => 'DH' . substr(Str::uuid()->toString(), 0, 8),
                'ngay_dat' => Carbon::now(),
                'tien_thuc_nhan' => $tongTien,
                'tong_tien' => $tongTien,
                'giam_gia' => 0,
                'is_thanh_toan' => $data['is_thanh_toan'],
                'id_voucher' => 0,
            ]);

            Ve::whereIn('id', $data['ves']->pluck('id'))->update([
                'id_don_hang' => $donHang->id,
                'tinh_trang' => $data['is_thanh_toan'] ? Ve::DA_THANH_TOAN : Ve::CHUA_THANH_TOAN,
            ]);

            if ($data['dich_vu']) {
                ChiTietDichVu::create([
                    'id_don_hang' => $donHang->id,
                    'id_dich_vu' => $data['dich_vu']->id,
                    'don_gia' => $data['dich_vu']->gia,
                    'ghi_chu' => '',
                ]);
            }
        }
    }
}
