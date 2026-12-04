<?php

namespace App\Services;

use App\Models\ChiTietDichVu;
use App\Models\DonHang;
use App\Models\SuatChieu;
use App\Models\Ve;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class SuatChieuCleanupService
{
    private const TIMEZONE = 'Asia/Ho_Chi_Minh';
    private const GRACE_MINUTES = 30;
    private const CANCELLED_RETENTION_DAYS = 3;

    public static function cutoffSql(): string
    {
        return Carbon::now(self::TIMEZONE)
            ->subMinutes(self::GRACE_MINUTES)
            ->format('Y-m-d H:i:s');
    }

    public static function currentSql(): string
    {
        return Carbon::now(self::TIMEZONE)->format('Y-m-d H:i:s');
    }

    public static function hasStarted(string $ngayChieu, string $thoiGianBatDau): bool
    {
        return Carbon::parse($ngayChieu . ' ' . $thoiGianBatDau, self::TIMEZONE)
            ->lte(Carbon::now(self::TIMEZONE));
    }

    public static function isExpired(string $ngayChieu, string $thoiGianBatDau): bool
    {
        return Carbon::parse($ngayChieu . ' ' . $thoiGianBatDau, self::TIMEZONE)
            ->lte(Carbon::now(self::TIMEZONE)->subMinutes(self::GRACE_MINUTES));
    }

    public static function cleanupExpired(): int
    {
        $expiredIds = SuatChieu::where('tinh_trang', '!=', 0)
            ->get(['id', 'ngay_chieu', 'thoi_gian_bat_dau'])
            ->filter(fn ($suatChieu) => self::isExpired($suatChieu->ngay_chieu, $suatChieu->thoi_gian_bat_dau))
            ->pluck('id')
            ->values();

        if ($expiredIds->isEmpty()) {
            return 0;
        }

        $protectedIds = Ve::leftJoin('don_hangs', 'don_hangs.id', '=', 'ves.id_don_hang')
            ->whereIn('ves.id_suat_chieu', $expiredIds)
            ->where(function ($query) {
                $query->where('ves.tinh_trang', Ve::DA_THANH_TOAN)
                    ->orWhere('don_hangs.is_thanh_toan', DonHang::DA_THANH_TOAN)
                    ->orWhere('ves.is_check_in', 1);
            })
            ->pluck('ves.id_suat_chieu')
            ->unique()
            ->values();

        if ($protectedIds->isNotEmpty()) {
            SuatChieu::whereIn('id', $protectedIds)->update([
                'tinh_trang' => 3,
            ]);
        }

        $deletableIds = $expiredIds->diff($protectedIds)->values();

        return self::deleteShowtimesWithRelations($deletableIds);
    }

    public static function cleanupCancelled(): int
    {
        $cutoff = Carbon::now(self::TIMEZONE)
            ->subDays(self::CANCELLED_RETENTION_DAYS)
            ->format('Y-m-d H:i:s');

        $cancelledIds = SuatChieu::where('tinh_trang', 0)
            ->where(function ($query) use ($cutoff) {
                $query->where('updated_at', '<=', $cutoff)
                    ->orWhere(function ($subQuery) use ($cutoff) {
                        $subQuery->whereNull('updated_at')
                            ->where('created_at', '<=', $cutoff);
                    });
            })
            ->pluck('id');

        $protectedIds = self::protectedShowtimeIds($cancelledIds);
        $deletableIds = collect($cancelledIds)->diff($protectedIds)->values();

        return self::deleteShowtimesWithRelations($deletableIds);
    }

    public static function hasProtectedBusiness($showtimeIds): bool
    {
        return self::protectedShowtimeIds(collect($showtimeIds))->isNotEmpty();
    }

    private static function protectedShowtimeIds($showtimeIds)
    {
        $showtimeIds = collect($showtimeIds)->filter()->unique()->values();

        if ($showtimeIds->isEmpty()) {
            return collect();
        }

        return Ve::leftJoin('don_hangs', 'don_hangs.id', '=', 'ves.id_don_hang')
            ->whereIn('ves.id_suat_chieu', $showtimeIds)
            ->where(function ($query) {
                $query->where('ves.tinh_trang', Ve::DA_THANH_TOAN)
                    ->orWhere('don_hangs.is_thanh_toan', DonHang::DA_THANH_TOAN)
                    ->orWhere('ves.is_check_in', 1);
            })
            ->pluck('ves.id_suat_chieu')
            ->unique()
            ->values();
    }

    private static function deleteShowtimesWithRelations($showtimeIds): int
    {
        $showtimeIds = collect($showtimeIds)->values();

        if ($showtimeIds->isEmpty()) {
            return 0;
        }

        return DB::transaction(function () use ($showtimeIds) {
            $orderIds = Ve::whereIn('id_suat_chieu', $showtimeIds)
                ->where('id_don_hang', '>', 0)
                ->pluck('id_don_hang')
                ->unique()
                ->values();

            Ve::whereIn('id_suat_chieu', $showtimeIds)->delete();

            if ($orderIds->isNotEmpty()) {
                $orphanOrderIds = DonHang::whereIn('id', $orderIds)
                    ->whereNotIn('id', Ve::whereIn('id_don_hang', $orderIds)->select('id_don_hang'))
                    ->pluck('id');

                if ($orphanOrderIds->isNotEmpty()) {
                    ChiTietDichVu::whereIn('id_don_hang', $orphanOrderIds)->delete();
                    DonHang::whereIn('id', $orphanOrderIds)->delete();
                }
            }

            return SuatChieu::whereIn('id', $showtimeIds)->delete();
        });
    }
}
