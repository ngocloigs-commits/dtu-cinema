<?php

namespace App\Services;

use App\Models\DonHang;
use App\Models\LogGiaoDich;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

final class SepayReconciliation
{
    public function poll(): bool
    {
        if (!SepayPaymentConfig::enabled()) {
            return false;
        }

        $accountId = SepayPaymentConfig::bankAccountId();
        if ($accountId === '') {
            return false;
        }
        $query = [
            'bank_account_id' => $accountId,
            'transfer_type' => 'in',
            'amount_in_min' => 1,
            'transaction_date_sort' => 'desc',
            'per_page' => min(100, max(1, (int) config('services.sepay.per_page', 100))),
        ];
        $lookbackDays = (int) config('services.sepay.lookback_days', 7);
        if ($lookbackDays > 0) {
            $query['transaction_date_from'] = now(DonHang::APP_TIMEZONE)
                ->subDays($lookbackDays)->startOfDay()->format('Y-m-d H:i:s');
        }

        try {
            return Cache::lock('sepay:poll-transactions:'.SepayPaymentConfig::mode(), 180)
                ->get(function () use ($query, $accountId) {
                    for ($page = 1; $page <= 10; $page++) {
                        $data = $this->fetchPage($query + ['page' => $page]);
                        if ($data === null) {
                            return false;
                        }

                        foreach ($data['data'] as $item) {
                            if (is_array($item)) {
                                $this->reconcile($item, $accountId);
                            }
                        }

                        if (!$data['meta']['pagination']['has_more']) {
                            return true;
                        }
                    }

                    Log::warning('SePay scan reached the page limit before reading the full window');

                    return false;
                });
        } catch (\Throwable $exception) {
            Log::error('SePay reconciliation failed', ['error_type' => get_class($exception)]);

            return false;
        }
    }

    public function acceptWebhook(array $payload): bool
    {
        if (($payload['transferType'] ?? null) !== 'in' || ($payload['accountNumber'] ?? null) !== SepayPaymentConfig::account()) {
            return true;
        }

        // Webhook IDs are numeric. The v2 API returns the UUID used by polling.
        $reference = $payload['referenceCode'] ?? null;
        if (!is_string($reference) || trim($reference) === '' || mb_strlen($reference) > 255
            || !is_int($payload['id'] ?? null) || $payload['id'] <= 0
            || !is_int($payload['transferAmount'] ?? null) || $payload['transferAmount'] <= 0
            || !is_string($payload['transactionDate'] ?? null)) {
            return false;
        }

        $accountId = SepayPaymentConfig::bankAccountId();
        if ($accountId === '') {
            return false;
        }
        $data = $this->fetchPage([
            'reference_number' => $reference,
            'bank_account_id' => $accountId,
            'transfer_type' => 'in',
            'per_page' => 20,
        ]);
        if ($data === null || $data['meta']['pagination']['has_more']) {
            return false;
        }

        $candidates = array_values(array_filter($data['data'], fn ($item) => is_array($item)
            && $this->isTargetTransaction($item, $accountId)
            && ($item['reference_number'] ?? null) === $reference
            && ($item['transaction_date'] ?? null) === $payload['transactionDate']
            && (int) $item['amount_in'] === $payload['transferAmount']));
        if (count($candidates) !== 1) {
            return false;
        }

        return $this->reconcile($candidates[0], $accountId);
    }

    private function fetchPage(array $query): ?array
    {
        $response = Http::acceptJson()->withToken(SepayPaymentConfig::token())
            ->connectTimeout(5)->timeout(12)->withoutRedirecting()
            ->get(SepayPaymentConfig::apiBaseUrl().'/v2/transactions', $query);
        if (!$response->successful()) {
            Log::warning('SePay transaction list request failed', ['http_status' => $response->status()]);

            return null;
        }

        $data = $response->json();
        if (($data['status'] ?? null) !== 'success' || !is_array($data['data'] ?? null)
            || !array_is_list($data['data']) || !is_bool($data['meta']['pagination']['has_more'] ?? null)) {
            Log::warning('SePay returned an invalid transaction list');

            return null;
        }

        return $data;
    }

    private function reconcile(array $item, string $accountId): bool
    {
        $id = $item['id'] ?? null;
        if (!$this->isTargetTransaction($item, $accountId) || !is_string($id) || !Str::isUuid($id)) {
            return false;
        }

        $id = strtolower($id);
        $mode = SepayPaymentConfig::mode();

        return DB::transaction(function () use ($item, $id, $mode) {
            // Previously imported live UUIDs predate the new provenance columns.
            if ($mode === SepayPaymentConfig::LIVE
                && LogGiaoDich::whereNull('payment_mode')->where('refNo', $id)->exists()) {
                return true;
            }

            $code = $this->orderCode($item);
            $amount = (int) $item['amount_in'];
            $transactionDate = is_string($item['transaction_date'] ?? null)
                ? Str::substr($item['transaction_date'], 0, 50) : null;
            $description = implode(' ', array_filter([
                $item['code'] ?? null, $item['transaction_content'] ?? null, $item['reference_number'] ?? null,
            ], 'is_string'));
            $log = LogGiaoDich::firstOrCreate(
                ['payment_mode' => $mode, 'sepay_transaction_id' => $id],
                [
                    'refNo' => $id,
                    'creditAmount' => $amount,
                    'description' => Str::substr(trim($description), 0, 255),
                    'transactionDate' => $transactionDate,
                    'code' => $code,
                    'match_status' => LogGiaoDich::STATUS_UNMATCHED,
                    'raw_payload' => $item,
                ],
            );
            if (!$log->wasRecentlyCreated) {
                return true;
            }

            $order = $code === null ? null : DonHang::where('ma_don_hang', $code)->lockForUpdate()->first();
            if (!$order || SepayPaymentConfig::orderMode($order) !== $mode) {
                $log->update(['match_note' => 'Không có đơn hàng phù hợp với chế độ của giao dịch.']);

                return true;
            }

            $expected = (int) $order->tien_thuc_nhan;
            $log->fill([
                'id_don_hang' => $order->id,
                'expected_amount' => $expected,
                'amount_difference' => $amount - $expected,
            ]);

            [$status, $note] = match (true) {
                $order->daThanhToan() => [LogGiaoDich::STATUS_DUPLICATE_PAYMENT, 'Đơn đã thanh toán. Cần đối soát giao dịch chuyển thêm.'],
                $amount !== $expected => [LogGiaoDich::STATUS_WRONG_AMOUNT, 'Số tiền chuyển khoản không khớp giá trị đơn hàng.'],
                !self::withinHold($order, $transactionDate) => [LogGiaoDich::STATUS_EXPIRED_ORDER, 'Giao dịch thiếu thời điểm hợp lệ hoặc phát sinh ngoài thời hạn giữ ghế.'],
                $order->daHuy() && !OrderPaymentService::restoreCancelledOrderIfPossible($order) => [LogGiaoDich::STATUS_CANCELLED_ORDER, 'Đơn đã hủy và không thể khôi phục ghế đã giữ.'],
                default => [LogGiaoDich::STATUS_MATCHED, 'Tự động khớp giao dịch và xác nhận thanh toán.'],
            };
            if ($status === LogGiaoDich::STATUS_MATCHED) {
                OrderPaymentService::markPaid($order);
                $log->processed_at = now(DonHang::APP_TIMEZONE);
            }
            $log->match_status = $status;
            $log->match_note = $note;
            $log->save();

            return true;
        }, 3);
    }

    public static function withinHold(DonHang $order, ?string $date): bool
    {
        if (!$date || !preg_match('/\A\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}\z/', $date)) {
            return false;
        }

        try {
            $paidAt = Carbon::createFromFormat('!Y-m-d H:i:s', $date, DonHang::APP_TIMEZONE);

            return $paidAt && $paidAt->format('Y-m-d H:i:s') === $date
                && $paidAt->betweenIncluded($order->thoiDiemBatDauGiuVe(), $order->hanThanhToan());
        } catch (\Exception) {
            return false;
        }
    }

    private function isTargetTransaction(array $item, string $accountId): bool
    {
        $amount = $item['amount_in'] ?? null;
        $id = $item['bank_account_id'] ?? null;

        return ($item['transfer_type'] ?? null) === 'in'
            && (is_int($amount) || (is_string($amount) && ctype_digit($amount)))
            && filter_var($amount, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 2147483647]]) !== false
            && ($item['account_number'] ?? null) === SepayPaymentConfig::account()
            && is_string($id) && strtolower($id) === $accountId;
    }

    private function orderCode(array $item): ?string
    {
        foreach ([$item['code'] ?? null, $item['transaction_content'] ?? null] as $value) {
            if (is_string($value)
                && preg_match('/(?<![[:alnum:]])DH-?([a-f0-9]{8}(?:-?[a-f0-9]{4}){3}-?[a-f0-9]{12}|[a-f0-9]{8})(?![[:alnum:]-])/i', $value, $matches)) {
                $hex = strtolower(str_replace('-', '', $matches[1]));
                if (strlen($hex) === 8) {
                    return 'DH'.$hex;
                }

                return 'DH-'.substr($hex, 0, 8).'-'.substr($hex, 8, 4).'-'.substr($hex, 12, 4)
                    .'-'.substr($hex, 16, 4).'-'.substr($hex, 20);
            }
        }

        return null;
    }
}
