<?php

namespace App\Services;

use App\Models\DonHang;

final class OrderPaymentDetails
{
    public static function forOrder(DonHang $order): ?array
    {
        if (!config('services.sepay.checkout_enabled')) {
            return null;
        }

        $bank = trim((string) config('services.sepay.bank_brand_name')) ?: 'MBBank';
        $bankCode = preg_replace('/\s+/', '', $bank);
        $account = trim((string) config('services.sepay.account_number'));
        $query = http_build_query([
            'amount' => (int) $order->tien_thuc_nhan,
            'addInfo' => $order->ma_don_hang,
        ], '', '&', PHP_QUERY_RFC3986);

        return [
            'link_qr_code' => 'https://img.vietqr.io/image/'.rawurlencode($bankCode).'-'.rawurlencode($account).'-compact.png?'.$query,
            'ngan_hang' => strcasecmp($bankCode, 'MBBank') === 0 ? 'MB Bank' : $bank,
            'so_tai_khoan' => $account,
            'chu_tai_khoan' => config('services.sepay.account_holder'),
            'noi_dung' => $order->ma_don_hang,
        ];
    }
}
