<?php

namespace App\Services;

use App\Jobs\JobGuiMail;
use App\Models\ChiTietDichVu;
use App\Models\DonHang;
use App\Models\KhachHang;
use App\Models\Ve;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class MailDatVeService
{
    private const APP_TIMEZONE = 'Asia/Ho_Chi_Minh';

    public static function dispatch(DonHang $donHang): void
    {
        if (SepayPaymentConfig::orderMode($donHang) === SepayPaymentConfig::SANDBOX) {
            return;
        }

        try {
            $khachHang = KhachHang::find($donHang->id_khach_hang);

            if (!$khachHang || empty($khachHang->email)) {
                return;
            }

            $data = self::buildData($donHang, $khachHang);
            $tieuDe = 'DTU Cinema - Thong tin ve ' . $donHang->ma_don_hang . ' (' . $data['trang_thai_thanh_toan'] . ')';

            JobGuiMail::dispatch($khachHang->email, $tieuDe, $data, 'mail-dat-ve');
        } catch (\Throwable $e) {
            Log::error('Khong the gui mail dat ve: ' . $e->getMessage(), [
                'id_don_hang' => $donHang->id ?? null,
                'ma_don_hang' => $donHang->ma_don_hang ?? null,
            ]);
        }
    }

    private static function buildData(DonHang $donHang, KhachHang $khachHang): array
    {
        $veDaDat = Ve::where('ves.id_don_hang', $donHang->id)
            ->join('suat_chieus', 'suat_chieus.id', 'ves.id_suat_chieu')
            ->join('phims', 'phims.id', 'suat_chieus.id_phim')
            ->join('phong_chieus', 'phong_chieus.id', 'suat_chieus.id_phong_chieu')
            ->select(
                'ves.ma_ve',
                'ves.ten_ghe',
                'ves.gia_ve',
                'ves.tinh_trang',
                'suat_chieus.ngay_chieu',
                'suat_chieus.thoi_gian_bat_dau',
                'suat_chieus.thoi_gian_ket_thuc',
                'phims.ten_phim',
                'phims.the_loai',
                'phims.thoi_luong',
                'phong_chieus.ten_phong'
            )
            ->orderBy('ves.ten_ghe')
            ->get()
            ->map(function ($ve) {
                return [
                    'ma_ve' => $ve->ma_ve,
                    'ten_ghe' => $ve->ten_ghe,
                    'gia_ve' => $ve->gia_ve,
                    'tinh_trang' => self::trangThaiVe($ve->tinh_trang),
                    'ngay_chieu' => $ve->ngay_chieu,
                    'thoi_gian_bat_dau' => $ve->thoi_gian_bat_dau,
                    'thoi_gian_ket_thuc' => $ve->thoi_gian_ket_thuc,
                    'ten_phim' => $ve->ten_phim,
                    'the_loai' => $ve->the_loai,
                    'thoi_luong' => $ve->thoi_luong,
                    'ten_phong' => $ve->ten_phong,
                ];
            })
            ->values();

        $dichVuDaDat = ChiTietDichVu::where('chi_tiet_dich_vus.id_don_hang', $donHang->id)
            ->join('dich_vus', 'dich_vus.id', 'chi_tiet_dich_vus.id_dich_vu')
            ->select(
                'dich_vus.ten_dich_vu',
                'chi_tiet_dich_vus.so_luong',
                'chi_tiet_dich_vus.don_gia',
                'chi_tiet_dich_vus.thanh_tien'
            )
            ->get()
            ->map(function ($item) {
                $soLuong = (int) ($item->so_luong ?? 1);
                return [
                    'ten_dich_vu' => $item->ten_dich_vu,
                    'so_luong' => $soLuong,
                    'don_gia' => $item->don_gia,
                    'thanh_tien' => $item->thanh_tien ?? ($item->don_gia * $soLuong),
                ];
            })
            ->values();

        $phim = $veDaDat->first();
        $mocGiuVe = $donHang->ngay_dat
            ? Carbon::parse($donHang->ngay_dat, self::APP_TIMEZONE)
            : Carbon::parse($donHang->created_at)->timezone(self::APP_TIMEZONE);

        if ($mocGiuVe->format('H:i:s') === '00:00:00') {
            $mocGiuVe = Carbon::parse($donHang->created_at)->timezone(self::APP_TIMEZONE);
        }

        $hanThanhToan = $mocGiuVe
            ->addMinutes(30)
            ->format('d/m/Y H:i');

        return [
            'khach_hang' => [
                'ho_va_ten' => $khachHang->ho_va_ten,
                'email' => $khachHang->email,
                'so_dien_thoai' => $khachHang->so_dien_thoai,
            ],
            'don_hang' => [
                'ma_don_hang' => $donHang->ma_don_hang,
                'ngay_dat' => $donHang->ngay_dat,
                'tong_tien' => $donHang->tong_tien,
                'giam_gia' => $donHang->giam_gia,
                'tien_thuc_nhan' => $donHang->tien_thuc_nhan,
                'is_thanh_toan' => (int) $donHang->is_thanh_toan,
                'han_thanh_toan' => $hanThanhToan,
            ],
            'phim' => $phim ? [
                'ten_phim' => $phim['ten_phim'],
                'the_loai' => $phim['the_loai'],
                'thoi_luong' => $phim['thoi_luong'],
                'ten_phong' => $phim['ten_phong'],
                'ngay_chieu' => $phim['ngay_chieu'],
                'thoi_gian_bat_dau' => $phim['thoi_gian_bat_dau'],
                'thoi_gian_ket_thuc' => $phim['thoi_gian_ket_thuc'],
            ] : null,
            've' => $veDaDat->all(),
            'dich_vu' => $dichVuDaDat->all(),
            'summary' => [
                'tong_tien_ve' => $veDaDat->sum('gia_ve'),
                'tong_tien_dich_vu' => $dichVuDaDat->sum('thanh_tien'),
                'giam_gia' => $donHang->giam_gia,
                'tong_thanh_toan' => $donHang->tien_thuc_nhan,
            ],
            'thanh_toan' => OrderPaymentDetails::forOrder($donHang),
            'trang_thai_thanh_toan' => self::trangThaiThanhToan($donHang->is_thanh_toan),
        ];
    }

    private static function trangThaiThanhToan($isThanhToan): string
    {
        return (int) $isThanhToan === DonHang::DA_THANH_TOAN ? 'Da thanh toan' : 'Chua thanh toan';
    }

    private static function trangThaiVe($tinhTrang): string
    {
        return match ((int) $tinhTrang) {
            Ve::DA_THANH_TOAN => 'Da thanh toan',
            Ve::DA_HUY => 'Da huy',
            default => 'Chua thanh toan',
        };
    }
}
