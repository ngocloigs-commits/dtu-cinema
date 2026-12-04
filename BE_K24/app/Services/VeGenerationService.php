<?php

namespace App\Services;

use App\Models\Ghe;
use App\Models\SuatChieu;
use App\Models\Ve;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class VeGenerationService
{
    public static function ensureForSuatChieu(SuatChieu $suatChieu): array
    {
        return DB::transaction(function () use ($suatChieu) {
            $lockedSuatChieu = SuatChieu::whereKey($suatChieu->id)->lockForUpdate()->first();

            if (!$lockedSuatChieu) {
                return [
                    'status' => false,
                    'created' => 0,
                    'total' => 0,
                    'message' => 'Suất chiếu không tồn tại!',
                ];
            }

            $danhSachGhe = Ghe::where('id_phong_chieu', $lockedSuatChieu->id_phong_chieu)->get();

            if ($danhSachGhe->isEmpty()) {
                return [
                    'status' => false,
                    'created' => 0,
                    'total' => 0,
                    'message' => 'Phòng chiếu này hiện chưa có ghế!',
                ];
            }

            $seatLookup = $danhSachGhe->keyBy(fn($ghe) => (string) $ghe->ten_ghe);
            $validSeatNames = $seatLookup->keys()->all();

            Ve::where('id_suat_chieu', $lockedSuatChieu->id)
                ->where('id_don_hang', 0)
                ->whereNotIn('ten_ghe', $validSeatNames)
                ->delete();

            $existingTickets = Ve::where('id_suat_chieu', $lockedSuatChieu->id)->get();
            foreach ($existingTickets as $ticket) {
                if ((int) $ticket->id_don_hang !== 0) {
                    continue;
                }

                $ghe = $seatLookup->get((string) $ticket->ten_ghe);
                if (!$ghe) {
                    continue;
                }

                $updates = [];
                $giaVe = self::tinhGiaVeTheoKhungGio($lockedSuatChieu->thoi_gian_bat_dau, $ghe->gia_ghe);
                $maLoaiGhe = $ghe->ma_loai_ghe ?? self::maLoaiGheTheoGia($ghe->gia_ghe);
                $tinhTrang = (int) $ghe->tinh_trang === 0 ? Ve::DA_HUY : Ve::CHUA_THANH_TOAN;

                if ((int) $ticket->gia_ve !== (int) $giaVe) {
                    $updates['gia_ve'] = $giaVe;
                }
                if ((string) $ticket->ma_loai_ghe !== (string) $maLoaiGhe) {
                    $updates['ma_loai_ghe'] = $maLoaiGhe;
                }
                if ((int) $ticket->tinh_trang !== (int) $tinhTrang) {
                    $updates['tinh_trang'] = $tinhTrang;
                }

                if (!empty($updates)) {
                    Ve::whereKey($ticket->id)->update($updates);
                }
            }

            $existingSeats = $existingTickets
                ->pluck('ten_ghe')
                ->map(fn($tenGhe) => (string) $tenGhe)
                ->all();

            $existingSeatLookup = array_fill_keys($existingSeats, true);
            $usedCodes = [];
            $now = Carbon::now();
            $insert = [];

            foreach ($danhSachGhe as $ghe) {
                $tenGhe = (string) $ghe->ten_ghe;

                if (isset($existingSeatLookup[$tenGhe])) {
                    continue;
                }

                $existingSeatLookup[$tenGhe] = true;
                $insert[] = [
                    'ma_ve' => self::createTicketCode($usedCodes),
                    'gia_ve' => self::tinhGiaVeTheoKhungGio($lockedSuatChieu->thoi_gian_bat_dau, $ghe->gia_ghe),
                    'id_don_hang' => 0,
                    'id_suat_chieu' => $lockedSuatChieu->id,
                    'ten_ghe' => $tenGhe,
                    'ma_loai_ghe' => $ghe->ma_loai_ghe ?? self::maLoaiGheTheoGia($ghe->gia_ghe),
                    'tinh_trang' => (int) $ghe->tinh_trang === 0 ? Ve::DA_HUY : Ve::CHUA_THANH_TOAN,
                    'is_check_in' => 0,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            if (!empty($insert)) {
                Ve::insert($insert);
            }

            return [
                'status' => true,
                'created' => count($insert),
                'total' => count($existingSeatLookup),
                'message' => count($insert) > 0
                    ? 'Đã bổ sung ' . count($insert) . ' vé còn thiếu cho suất chiếu!'
                    : 'Vé cho suất chiếu này đã đầy đủ, không tạo trùng!',
            ];
        });
    }

    private static function createTicketCode(array &$usedCodes): string
    {
        do {
            $maVe = 'VE' . strtoupper(substr(Str::uuid()->toString(), 0, 8));
        } while (isset($usedCodes[$maVe]) || Ve::where('ma_ve', $maVe)->exists());

        $usedCodes[$maVe] = true;

        return $maVe;
    }

    private static function tinhGiaVeTheoKhungGio($thoiGianBatDau, $giaGhe): int
    {
        $giaCoBan = (int) $giaGhe;
        $gio = (int) substr((string) $thoiGianBatDau, 0, 2);

        if ($gio >= 19) {
            return $giaCoBan + 10000;
        }

        if ($gio >= 14) {
            return $giaCoBan + 5000;
        }

        return $giaCoBan;
    }

    private static function maLoaiGheTheoGia($giaGhe): string
    {
        $giaGhe = (int) $giaGhe;

        if ($giaGhe >= 85000) {
            return 'ghe_doi';
        }

        if ($giaGhe > 65000) {
            return 'ghe_vip';
        }

        return 'ghe_thuong';
    }
}
