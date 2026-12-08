<?php

namespace App\Services;

use App\Models\DonHang;

final class OrderPaymentDetails
{
    public static function forOrder(DonHang $order): ?array
    {
        $mode = SepayPaymentConfig::orderMode($order);
        if (!SepayPaymentConfig::enabled() || $mode !== SepayPaymentConfig::mode()) {
            return null;
        }
        if ($mode === SepayPaymentConfig::SANDBOX) {
            return ['mode' => $mode, 'noi_dung' => $order->ma_don_hang];
        }

        $bank = SepayPaymentConfig::bankBrand();
        $bankCode = preg_replace('/\s+/', '', $bank);
        $account = SepayPaymentConfig::account();
        $query = http_build_query([
            'amount' => (int) $order->tien_thuc_nhan,
            'addInfo' => $order->ma_don_hang,
        ], '', '&', PHP_QUERY_RFC3986);

        return [
            'mode' => $mode,
            'link_qr_code' => 'https://img.vietqr.io/image/'.rawurlencode($bankCode).'-'.rawurlencode($account).'-compact.png?'.$query,
            'ngan_hang' => strcasecmp($bankCode, 'MBBank') === 0 ? 'MB Bank' : $bank,
            'so_tai_khoan' => $account,
            'chu_tai_khoan' => config('services.sepay.account_holder'),
            'noi_dung' => $order->ma_don_hang,
        ];
    }
}
