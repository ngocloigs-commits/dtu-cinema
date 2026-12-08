<?php

namespace App\Services;

use App\Models\ChiTietDichVu;
use App\Models\DichVu;
use App\Models\DonHang;
use App\Models\SuatChieu;
use App\Models\Ve;
use App\Models\Voucher;
use Illuminate\Support\Facades\DB;

class OrderPaymentService
{
    public static function markPaid(DonHang $donHang): bool
    {
        $wasUnpaid = !$donHang->daThanhToan();

        $donHang->is_thanh_toan = DonHang::DA_THANH_TOAN;
        if (DonHang::hasColumn('trang_thai')) {
            $donHang->trang_thai = DonHang::TRANG_THAI_DA_THANH_TOAN;
        }
        $donHang->save();

        Ve::where('id_don_hang', $donHang->id)->update([
            'tinh_trang' => Ve::DA_THANH_TOAN,
        ]);

        if ($wasUnpaid && SepayPaymentConfig::orderMode($donHang) !== SepayPaymentConfig::SANDBOX) {
            MailDatVeService::dispatch($donHang);
            LoyaltyService::applyPaidOrder($donHang);
        }

        return $wasUnpaid;
    }

    public static function restoreCancelledOrderIfPossible(DonHang $donHang): bool
    {
        if (!$donHang->daHuy()) {
            return true;
        }

        if (!DonHang::hasColumn('du_lieu_ve_huy') || empty($donHang->du_lieu_ve_huy)) {
            return false;
        }

        $ticketIds = collect($donHang->du_lieu_ve_huy)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->unique()
            ->values();

        if ($ticketIds->isEmpty()) {
            return false;
        }

        return DB::transaction(function () use ($donHang, $ticketIds) {
            $tickets = Ve::whereIn('id', $ticketIds)->orderBy('id')->lockForUpdate()->get();

            if ($tickets->count() !== $ticketIds->count()) {
                return false;
            }

            $canRestoreTickets = $tickets->every(function (Ve $ticket) {
                return (int) $ticket->id_don_hang === 0
                    && (int) $ticket->tinh_trang === Ve::CHUA_THANH_TOAN
                    && (int) ($ticket->is_check_in ?? 0) === 0;
            });

            if (!$canRestoreTickets) {
                return false;
            }

            $activeShowtimeCount = SuatChieu::whereIn('id', $tickets->pluck('id_suat_chieu')->unique())
                ->where('tinh_trang', 1)
                ->count();

            if ($activeShowtimeCount !== $tickets->pluck('id_suat_chieu')->unique()->count()) {
                return false;
            }

            // Legacy cancelled orders still hold their stock because cancellation did not increment inventory.
            $inventory = ChiTietDichVu::where('id_don_hang', $donHang->id)
                ->where('so_luong_giu_kho', '>', 0)
                ->groupBy('id_dich_vu')
                ->selectRaw('id_dich_vu, SUM(so_luong_giu_kho) as quantity')
                ->pluck('quantity', 'id_dich_vu');
            $services = DichVu::whereIn('id', $inventory->keys())
                ->orderBy('id')->lockForUpdate()->get()->keyBy('id');

            if ($inventory->contains(fn ($quantity, $id) => !$services->has($id)
                || (int) $services[$id]->so_luong_ton < (int) $quantity)) {
                return false;
            }

            $voucher = $donHang->id_voucher ? Voucher::lockForUpdate()->find($donHang->id_voucher) : null;
            if ($voucher && (int) $voucher->so_lan_su_dung > 0
                && (int) $voucher->so_lan_da_dung >= (int) $voucher->so_lan_su_dung) {
                return false;
            }

            foreach ($inventory as $id => $quantity) {
                $services[$id]->decrement('so_luong_ton', (int) $quantity);
            }
            if ($voucher) {
                $voucher->increment('so_lan_da_dung');
            }

            Ve::whereIn('id', $ticketIds)->update([
                'id_don_hang' => $donHang->id,
                'tinh_trang' => Ve::CHUA_THANH_TOAN,
                'is_check_in' => 0,
            ]);

            if (DonHang::hasColumn('trang_thai')) {
                $donHang->trang_thai = DonHang::TRANG_THAI_CHO_THANH_TOAN;
            }
            if (DonHang::hasColumn('ly_do_huy')) {
                $donHang->ly_do_huy = null;
            }
            if (DonHang::hasColumn('huy_luc')) {
                $donHang->huy_luc = null;
            }
            if (DonHang::hasColumn('du_lieu_ve_huy')) {
                $donHang->du_lieu_ve_huy = null;
            }
            $donHang->save();
            $donHang->refresh();

            return true;
        });
    }

    public static function releaseInventory(DonHang $donHang): void
    {
        $items = ChiTietDichVu::where('id_don_hang', $donHang->id)
            ->where('so_luong_giu_kho', '>', 0)
            ->orderBy('id_dich_vu')
            ->get(['id_dich_vu', 'so_luong_giu_kho']);
        foreach ($items as $item) {
            DichVu::whereKey($item->id_dich_vu)->increment('so_luong_ton', $item->so_luong_giu_kho);
        }
    }
}
