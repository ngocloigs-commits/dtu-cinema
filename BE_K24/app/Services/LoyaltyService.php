<?php

namespace App\Services;

use App\Models\DonHang;
use App\Models\KhachHang;
use App\Models\Voucher;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class LoyaltyService
{
    private const APP_TIMEZONE = 'Asia/Ho_Chi_Minh';
    private const POINT_RATE = 10000;

    public static function applyPaidOrder(DonHang $donHang): int
    {
        if (!self::hasLoyaltyColumns()) {
            return 0;
        }

        if (!$donHang->daThanhToan() || (int) ($donHang->diem_tich_luy_da_cong ?? 0) > 0) {
            return 0;
        }

        return DB::transaction(function () use ($donHang) {
            $lockedOrder = DonHang::where('id', $donHang->id)->lockForUpdate()->first();
            if (!$lockedOrder || !$lockedOrder->daThanhToan() || (int) ($lockedOrder->diem_tich_luy_da_cong ?? 0) > 0) {
                return 0;
            }

            $khachHang = KhachHang::where('id', $lockedOrder->id_khach_hang)->lockForUpdate()->first();
            if (!$khachHang) {
                return 0;
            }

            $amount = max(0, (int) $lockedOrder->tien_thuc_nhan);
            $points = (int) floor($amount / self::POINT_RATE);

            $khachHang->diem_tich_luy = (int) ($khachHang->diem_tich_luy ?? 0) + $points;
            $khachHang->tong_chi_tieu = (int) ($khachHang->tong_chi_tieu ?? 0) + $amount;
            $khachHang->hang_thanh_vien = self::rankForSpend($khachHang->tong_chi_tieu);
            $khachHang->save();

            $lockedOrder->diem_tich_luy_da_cong = $points;
            $lockedOrder->cong_diem_luc = Carbon::now(self::APP_TIMEZONE);
            $lockedOrder->save();

            return $points;
        });
    }

    public static function ensureBirthdayVoucher(KhachHang $khachHang): ?Voucher
    {
        if (!self::hasBirthdayVoucherColumns()) {
            return null;
        }

        if (!$khachHang->ngay_sinh) {
            return null;
        }

        $today = Carbon::now(self::APP_TIMEZONE);
        $birthday = Carbon::parse($khachHang->ngay_sinh, self::APP_TIMEZONE);
        if ($birthday->format('m-d') !== $today->format('m-d')) {
            return null;
        }

        if ($khachHang->ngay_nhan_voucher_sinh_nhat
            && Carbon::parse($khachHang->ngay_nhan_voucher_sinh_nhat)->year === $today->year) {
            return Voucher::where('id_khach_hang', $khachHang->id)
                ->where('loai_voucher', Voucher::LOAI_SINH_NHAT)
                ->whereYear('created_at', $today->year)
                ->latest('id')
                ->first();
        }

        $voucher = Voucher::firstOrCreate(
            ['ma_code' => 'BD' . $today->format('Y') . str_pad((string) $khachHang->id, 5, '0', STR_PAD_LEFT)],
            [
                'loai_voucher' => Voucher::LOAI_SINH_NHAT,
                'id_khach_hang' => $khachHang->id,
                'thoi_gian_bat_dau' => $today->copy()->startOfDay(),
                'thoi_gian_ket_thuc' => $today->copy()->addDays(30)->endOfDay(),
                'so_giam_gia' => 20,
                'so_tien_toi_da' => 100000,
                'so_tien_giam_gia' => 50000,
                'so_lan_su_dung' => 1,
                'so_lan_da_dung' => 0,
                'tinh_trang' => 1,
            ]
        );

        $khachHang->ngay_nhan_voucher_sinh_nhat = $today->toDateString();
        $khachHang->save();

        return $voucher;
    }

    public static function availableVouchers(KhachHang $khachHang)
    {
        if (!self::hasPersonalVoucherColumns()) {
            $now = Carbon::now(self::APP_TIMEZONE);

            return Voucher::whereDate('thoi_gian_bat_dau', '<=', $now)
                ->whereDate('thoi_gian_ket_thuc', '>=', $now)
                ->where('tinh_trang', 1)
                ->orderBy('thoi_gian_ket_thuc')
                ->get();
        }

        self::ensureBirthdayVoucher($khachHang);

        $now = Carbon::now(self::APP_TIMEZONE);

        return Voucher::whereDate('thoi_gian_bat_dau', '<=', $now)
            ->whereDate('thoi_gian_ket_thuc', '>=', $now)
            ->where('tinh_trang', 1)
            ->where(function ($query) use ($khachHang) {
                $query->whereNull('id_khach_hang')
                    ->orWhere('id_khach_hang', $khachHang->id);
            })
            ->where(function ($query) {
                $query->where('so_lan_su_dung', '<=', 0)
                    ->orWhereColumn('so_lan_da_dung', '<', 'so_lan_su_dung');
            })
            ->orderByDesc('id_khach_hang')
            ->orderBy('thoi_gian_ket_thuc')
            ->get();
    }

    public static function summary(KhachHang $khachHang): array
    {
        $spent = (int) ($khachHang->tong_chi_tieu ?? 0);

        return [
            'diem_tich_luy' => (int) ($khachHang->diem_tich_luy ?? 0),
            'tong_chi_tieu' => $spent,
            'hang_thanh_vien' => $khachHang->hang_thanh_vien ?: self::rankForSpend($spent),
            'hang_thanh_vien_label' => self::rankLabel($khachHang->hang_thanh_vien ?: self::rankForSpend($spent)),
            'moc_hang_tiep_theo' => self::nextRankSpend($spent),
        ];
    }

    public static function rankForSpend(int $spent): string
    {
        return match (true) {
            $spent >= 10000000 => 'diamond',
            $spent >= 5000000 => 'gold',
            $spent >= 2000000 => 'silver',
            default => 'bronze',
        };
    }

    public static function rankLabel(string $rank): string
    {
        return [
            'diamond' => 'Kim cuong',
            'gold' => 'Vang',
            'silver' => 'Bac',
            'bronze' => 'Dong',
        ][$rank] ?? 'Dong';
    }

    private static function nextRankSpend(int $spent): ?int
    {
        foreach ([2000000, 5000000, 10000000] as $threshold) {
            if ($spent < $threshold) {
                return $threshold;
            }
        }

        return null;
    }

    private static function hasLoyaltyColumns(): bool
    {
        return Schema::hasColumn('khach_hangs', 'diem_tich_luy')
            && Schema::hasColumn('khach_hangs', 'tong_chi_tieu')
            && Schema::hasColumn('khach_hangs', 'hang_thanh_vien')
            && DonHang::hasColumn('diem_tich_luy_da_cong')
            && DonHang::hasColumn('cong_diem_luc');
    }

    private static function hasBirthdayVoucherColumns(): bool
    {
        return Schema::hasColumn('khach_hangs', 'ngay_nhan_voucher_sinh_nhat')
            && self::hasPersonalVoucherColumns();
    }

    private static function hasPersonalVoucherColumns(): bool
    {
        return Schema::hasColumn('vouchers', 'loai_voucher')
            && Schema::hasColumn('vouchers', 'id_khach_hang')
            && Schema::hasColumn('vouchers', 'so_lan_su_dung')
            && Schema::hasColumn('vouchers', 'so_lan_da_dung');
    }
}
