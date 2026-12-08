<?php

namespace App\Http\Controllers;

use App\Models\DonHang;
use App\Models\LogGiaoDich;
use App\Models\NhanVien;
use App\Models\PhanQuyen;
use App\Services\OrderPaymentService;
use App\Services\SepayPaymentConfig;
use App\Services\SepayReconciliation;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class SepayDoiSoatController extends BaseController
{
    private const APP_TIMEZONE = 'Asia/Ho_Chi_Minh';
    private const PERMISSION_ORDER = 12;

    public function getData(Request $request)
    {
        if ($permissionResponse = $this->kiemTraQuyenDoiSoat()) {
            return $permissionResponse;
        }

        $reconciledCount = $this->khopLaiGiaoDichTonDong();
        app(DonHangController::class)->capNhatDonQuaHanThanhToan();

        $query = LogGiaoDich::query();
        $this->apDungBoLoc($query, $request);

        $summaryQuery = clone $query;
        $summary = $summaryQuery
            ->select('match_status', DB::raw('COUNT(*) as total'))
            ->groupBy('match_status')
            ->pluck('total', 'match_status')
            ->toArray();

        $limit = min(300, max(20, (int) $request->input('limit', 100)));
        $logs = $query
            ->orderByDesc('transactionDate')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();

        $ordersById = DonHang::whereIn('id', $logs->pluck('id_don_hang')->filter()->unique())
            ->get()
            ->keyBy('id');

        $codes = $logs->pluck('code')->filter()->unique();
        $ordersByCode = DonHang::whereIn('ma_don_hang', $codes)
            ->get()
            ->keyBy('ma_don_hang');

        return response()->json([
            'status' => true,
            'message' => 'Lấy danh sách đối soát SePay thành công.',
            'data' => $logs->map(function (LogGiaoDich $log) use ($ordersById, $ordersByCode) {
                $order = $log->id_don_hang ? $ordersById->get($log->id_don_hang) : null;
                $suggestedOrder = $log->code ? $ordersByCode->get($log->code) : null;

                return $this->formatLog($log, $order, $suggestedOrder);
            })->values(),
            'summary' => $this->formatSummary($summary),
            'statuses' => $this->statuses(),
            'reconciled_count' => $reconciledCount,
            'server_time' => Carbon::now(self::APP_TIMEZONE)->toIso8601String(),
        ]);
    }

    public function khopThuCong(Request $request)
    {
        if ($permissionResponse = $this->kiemTraQuyenDoiSoat()) {
            return $permissionResponse;
        }

        if (!SepayPaymentConfig::enabled()) {
            return response()->json(['status' => false, 'message' => 'SePay chưa được cấu hình.'], 503);
        }

        $validated = $request->validate([
            'id' => ['required', 'integer'],
            'ma_don_hang' => ['required', 'string'],
            'cho_phep_sai_so_tien' => ['nullable', 'boolean'],
            'ghi_chu' => ['nullable', 'string', 'max:255'],
        ]);

        $result = DB::transaction(function () use ($validated) {
            $log = LogGiaoDich::lockForUpdate()->find($validated['id']);
            if (!$log) {
                return [
                    'ok' => false,
                    'http' => 404,
                    'message' => 'Không tìm thấy giao dịch SePay.',
                ];
            }

            $mode = $log->payment_mode ?? SepayPaymentConfig::LIVE;
            if ($mode !== SepayPaymentConfig::mode() || $log->match_status === LogGiaoDich::STATUS_DUPLICATE_PAYMENT) {
                return ['ok' => false, 'http' => 409, 'message' => 'Giao dịch cần được đối soát riêng.'];
            }
            if ($log->daKhop()) {
                if ($log->code === trim($validated['ma_don_hang'])) {
                    return ['ok' => true, 'message' => 'Giao dịch này đã được khớp.'];
                }

                return ['ok' => false, 'http' => 409, 'message' => 'Giao dịch đã được khớp với đơn hàng khác.'];
            }

            $donHang = DonHang::where('ma_don_hang', trim($validated['ma_don_hang']))
                ->lockForUpdate()
                ->first();

            if (!$donHang) {
                $log->update([
                    'match_status' => LogGiaoDich::STATUS_UNMATCHED,
                    'match_note' => 'Không tìm thấy đơn hàng khi khớp thủ công.',
                    'processed_by' => Auth::id(),
                    'processed_at' => Carbon::now(self::APP_TIMEZONE),
                ]);

                return [
                    'ok' => false,
                    'http' => 404,
                    'message' => 'Không tìm thấy đơn hàng cần khớp.',
                ];
            }

            if (SepayPaymentConfig::orderMode($donHang) !== $mode) {
                return ['ok' => false, 'http' => 409, 'message' => 'Chế độ thanh toán của đơn không khớp với giao dịch.'];
            }

            $receivedAmount = (int) $log->creditAmount;
            $expectedAmount = (int) $donHang->tien_thuc_nhan;
            $amountDifference = $receivedAmount - $expectedAmount;
            $allowWrongAmount = (bool) ($validated['cho_phep_sai_so_tien'] ?? false);

            $baseLogData = [
                'id_don_hang' => $donHang->id,
                'code' => $donHang->ma_don_hang,
                'expected_amount' => $expectedAmount,
                'amount_difference' => $amountDifference,
                'processed_by' => Auth::id(),
                'processed_at' => Carbon::now(self::APP_TIMEZONE),
            ];

            if ($amountDifference !== 0 && !$allowWrongAmount) {
                $log->update($baseLogData + [
                    'match_status' => LogGiaoDich::STATUS_WRONG_AMOUNT,
                    'match_note' => 'Số tiền không khớp, cần xác nhận cho phép sai số tiền trước khi khớp thủ công.',
                ]);

                return [
                    'ok' => false,
                    'http' => 422,
                    'message' => 'Số tiền giao dịch không khớp với đơn hàng.',
                    'data' => [
                        'received_amount' => $receivedAmount,
                        'expected_amount' => $expectedAmount,
                        'amount_difference' => $amountDifference,
                    ],
                ];
            }

            if ($donHang->daThanhToan()) {
                $log->update($baseLogData + [
                    'match_status' => LogGiaoDich::STATUS_DUPLICATE_PAYMENT,
                    'match_note' => 'Đơn đã thanh toán. Giao dịch chuyển thêm cần đối soát.',
                ]);

                return ['ok' => false, 'http' => 409, 'message' => 'Đơn đã thanh toán. Giao dịch chuyển thêm cần đối soát.'];
            }

            if (!$this->giaoDichNamTrongHanThanhToan($donHang, $log)) {
                $log->update($baseLogData + [
                    'match_status' => LogGiaoDich::STATUS_EXPIRED_ORDER,
                    'match_note' => 'Giao dich phat sinh sau han giu ghe, khong the khop thanh toan.',
                ]);

                return [
                    'ok' => false,
                    'http' => 409,
                    'message' => 'Giao dich phat sinh sau han giu ghe, khong the khop thanh toan.',
                ];
            }

            if ($donHang->daHuy() && !OrderPaymentService::restoreCancelledOrderIfPossible($donHang)) {
                $log->update($baseLogData + [
                    'match_status' => LogGiaoDich::STATUS_CANCELLED_ORDER,
                    'match_note' => 'Đơn hàng đã bị hủy nên không thể khớp thủ công.',
                ]);

                return [
                    'ok' => false,
                    'http' => 409,
                    'message' => 'Đơn hàng đã bị hủy, không thể xác nhận thanh toán.',
                ];
            }

            $donHang->refresh();
            OrderPaymentService::markPaid($donHang);

            $note = trim((string) ($validated['ghi_chu'] ?? ''));
            $log->update($baseLogData + [
                'match_status' => LogGiaoDich::STATUS_MANUAL_MATCHED,
                'match_note' => $note !== ''
                    ? $note
                    : 'Admin khớp thủ công và xác nhận thanh toán.',
            ]);

            return [
                'ok' => true,
                'message' => 'Đã khớp giao dịch và cập nhật thanh toán.',
            ];
        });

        return response()->json([
            'status' => $result['ok'],
            'message' => $result['message'],
            'data' => $result['data'] ?? null,
        ], $result['http'] ?? 200);
    }

    public function boQua(Request $request)
    {
        if ($permissionResponse = $this->kiemTraQuyenDoiSoat()) {
            return $permissionResponse;
        }

        $validated = $request->validate([
            'id' => ['required', 'integer'],
            'ghi_chu' => ['nullable', 'string', 'max:255'],
        ]);

        return DB::transaction(function () use ($validated) {
            $log = LogGiaoDich::lockForUpdate()->find($validated['id']);
            if (!$log) {
                return response()->json(['status' => false, 'message' => 'Không tìm thấy giao dịch SePay.'], 404);
            }

            if ($log->daKhop() || $log->match_status === LogGiaoDich::STATUS_DUPLICATE_PAYMENT
                || ($log->payment_mode ?? SepayPaymentConfig::LIVE) !== SepayPaymentConfig::mode()) {
                return response()->json(['status' => false, 'message' => 'Không thể bỏ qua giao dịch ở trạng thái này.'], 409);
            }

            $log->update([
                'match_status' => LogGiaoDich::STATUS_IGNORED,
                'match_note' => trim((string) ($validated['ghi_chu'] ?? '')) ?: 'Admin đánh dấu bỏ qua.',
                'processed_by' => Auth::id(),
                'processed_at' => Carbon::now(self::APP_TIMEZONE),
            ]);

            return response()->json(['status' => true, 'message' => 'Đã đánh dấu bỏ qua giao dịch.']);
        });
    }

    public function quetLai()
    {
        if ($permissionResponse = $this->kiemTraQuyenDoiSoat()) {
            return $permissionResponse;
        }

        if (!SepayPaymentConfig::enabled()) {
            return response()->json([
                'status' => false,
                'message' => 'Máy chủ chưa hoàn tất cấu hình SePay để đối soát.',
            ], 503);
        }

        if (!app(DonHangController::class)->autoGiaoDich()) {
            return response()->json([
                'status' => false,
                'message' => 'Chưa quét xong giao dịch SePay. Kiểm tra cấu hình và nhật ký máy chủ.',
            ], 502);
        }

        $reconciledCount = $this->khopLaiGiaoDichTonDong();

        return response()->json([
            'status' => true,
            'message' => $reconciledCount > 0
                ? "Đã quét lại SePay và tự khớp {$reconciledCount} giao dịch tồn đọng."
                : 'Đã gọi lại tiến trình kiểm tra giao dịch SePay.',
            'reconciled_count' => $reconciledCount,
        ]);
    }

    private function apDungBoLoc($query, Request $request): void
    {
        $status = $request->input('match_status');
        if ($status && $status !== 'all') {
            $query->where('match_status', $status);
        }

        if ($request->filled('begin')) {
            $query->whereDate('transactionDate', '>=', $request->begin);
        }

        if ($request->filled('end')) {
            $query->whereDate('transactionDate', '<=', $request->end);
        }

        if ($request->filled('search')) {
            $keyword = '%' . trim((string) $request->input('search')) . '%';
            $query->where(function ($subQuery) use ($keyword) {
                $subQuery
                    ->where('refNo', 'like', $keyword)
                    ->orWhere('code', 'like', $keyword)
                    ->orWhere('description', 'like', $keyword)
                    ->orWhere('match_note', 'like', $keyword);
            });
        }
    }

    private function formatLog(LogGiaoDich $log, ?DonHang $order, ?DonHang $suggestedOrder): array
    {
        $expectedAmount = $log->expected_amount;
        $amountDifference = $log->amount_difference;

        if (!$order && $suggestedOrder && $expectedAmount === null) {
            $expectedAmount = (int) $suggestedOrder->tien_thuc_nhan;
            $amountDifference = (int) $log->creditAmount - $expectedAmount;
        }

        return [
            'id' => $log->id,
            'refNo' => $log->refNo,
            'payment_mode' => $log->payment_mode ?? SepayPaymentConfig::LIVE,
            'creditAmount' => (int) $log->creditAmount,
            'description' => $log->description,
            'transactionDate' => $log->transactionDate,
            'code' => $log->code,
            'id_don_hang' => $log->id_don_hang,
            'match_status' => $log->match_status ?: LogGiaoDich::STATUS_UNMATCHED,
            'match_status_label' => $this->statusLabel($log->match_status),
            'expected_amount' => $expectedAmount,
            'amount_difference' => $amountDifference,
            'match_note' => $log->match_note,
            'processed_by' => $log->processed_by,
            'processed_at' => optional($log->processed_at)->toIso8601String(),
            'don_hang' => $order ? $this->formatOrder($order) : null,
            'suggested_order' => $suggestedOrder ? $this->formatOrder($suggestedOrder) : null,
            'created_at' => optional($log->created_at)->toIso8601String(),
            'updated_at' => optional($log->updated_at)->toIso8601String(),
        ];
    }

    private function formatOrder(DonHang $donHang): array
    {
        return [
            'id' => $donHang->id,
            'ma_don_hang' => $donHang->ma_don_hang,
            'tien_thuc_nhan' => (int) $donHang->tien_thuc_nhan,
            'is_thanh_toan' => (int) $donHang->is_thanh_toan,
            'trang_thai' => (int) ($donHang->trang_thai ?? DonHang::TRANG_THAI_CHO_THANH_TOAN),
            'ngay_dat' => $donHang->ngay_dat,
            'han_thanh_toan' => $donHang->daThanhToan() || $donHang->daHuy()
                ? null
                : $donHang->hanThanhToan()->toIso8601String(),
        ];
    }

    private function formatSummary(array $summary): array
    {
        $data = [];
        foreach ($this->statuses() as $status) {
            $data[$status['value']] = (int) ($summary[$status['value']] ?? 0);
        }

        return $data;
    }

    private function statuses(): array
    {
        return [
            ['value' => 'all', 'label' => 'Tất cả'],
            ['value' => LogGiaoDich::STATUS_MATCHED, 'label' => 'Đã khớp tự động'],
            ['value' => LogGiaoDich::STATUS_MANUAL_MATCHED, 'label' => 'Đã khớp thủ công'],
            ['value' => LogGiaoDich::STATUS_UNMATCHED, 'label' => 'Chưa nhận diện'],
            ['value' => LogGiaoDich::STATUS_WRONG_AMOUNT, 'label' => 'Sai số tiền'],
            ['value' => LogGiaoDich::STATUS_DUPLICATE_PAYMENT, 'label' => 'Cần đối soát'],
            ['value' => LogGiaoDich::STATUS_CANCELLED_ORDER, 'label' => 'Đơn đã hủy'],
            ['value' => LogGiaoDich::STATUS_EXPIRED_ORDER, 'label' => 'Quá hạn giữ ghế'],
            ['value' => LogGiaoDich::STATUS_IGNORED, 'label' => 'Đã bỏ qua'],
        ];
    }

    private function statusLabel(?string $status): string
    {
        return collect($this->statuses())->firstWhere('value', $status)['label'] ?? 'Chưa nhận diện';
    }

    private function khopLaiGiaoDichTonDong(int $limit = 500): int
    {
        $mode = SepayPaymentConfig::mode();
        $logIds = LogGiaoDich::where('match_status', LogGiaoDich::STATUS_UNMATCHED)
            ->where(function ($query) use ($mode) {
                $query->where('payment_mode', $mode);
                if ($mode === SepayPaymentConfig::LIVE) {
                    $query->orWhereNull('payment_mode');
                }
            })
            ->whereNotNull('code')
            ->where(function ($query) {
                $query->whereNull('id_don_hang')
                    ->orWhere('id_don_hang', '<=', 0);
            })
            ->orderByDesc('transactionDate')
            ->limit($limit)
            ->pluck('id');

        $matchedCount = 0;

        foreach ($logIds as $logId) {
            $matched = DB::transaction(function () use ($logId, $mode) {
                $log = LogGiaoDich::lockForUpdate()->find($logId);
                if (!$log || $log->match_status !== LogGiaoDich::STATUS_UNMATCHED || empty($log->code)) {
                    return false;
                }

                $donHang = DonHang::where('ma_don_hang', $log->code)
                    ->lockForUpdate()
                    ->first();

                if (!$donHang) {
                    $log->update([
                        'match_note' => 'Chưa tìm thấy đơn hàng từ nội dung chuyển khoản.',
                    ]);
                    return false;
                }

                if (SepayPaymentConfig::orderMode($donHang) !== $mode) {
                    return false;
                }

                $receivedAmount = (int) $log->creditAmount;
                $expectedAmount = (int) $donHang->tien_thuc_nhan;
                $amountDifference = $receivedAmount - $expectedAmount;

                $baseLogData = [
                    'id_don_hang' => $donHang->id,
                    'code' => $donHang->ma_don_hang,
                    'expected_amount' => $expectedAmount,
                    'amount_difference' => $amountDifference,
                    'processed_at' => Carbon::now(self::APP_TIMEZONE),
                ];

                if ($amountDifference !== 0) {
                    $log->update($baseLogData + [
                        'match_status' => LogGiaoDich::STATUS_WRONG_AMOUNT,
                        'match_note' => 'Số tiền chuyển khoản không khớp với giá trị đơn hàng.',
                    ]);
                    return false;
                }

                if ($donHang->daThanhToan()) {
                    $log->update($baseLogData + [
                        'match_status' => LogGiaoDich::STATUS_DUPLICATE_PAYMENT,
                        'match_note' => 'Đơn đã thanh toán. Giao dịch chuyển thêm cần đối soát.',
                    ]);
                    return false;
                }

                if (!$this->giaoDichNamTrongHanThanhToan($donHang, $log)) {
                    $log->update($baseLogData + [
                        'match_status' => LogGiaoDich::STATUS_EXPIRED_ORDER,
                        'match_note' => 'Giao dich phat sinh sau han giu ghe, khong tu dong xac nhan thanh toan.',
                    ]);
                    return false;
                }

                if ($donHang->daHuy() && !OrderPaymentService::restoreCancelledOrderIfPossible($donHang)) {
                    $log->update($baseLogData + [
                        'match_status' => LogGiaoDich::STATUS_CANCELLED_ORDER,
                        'match_note' => 'Đơn hàng đã bị hủy, không tự động xác nhận thanh toán.',
                    ]);
                    return false;
                }

                $donHang->refresh();
                OrderPaymentService::markPaid($donHang);

                $log->update($baseLogData + [
                    'match_status' => LogGiaoDich::STATUS_MATCHED,
                    'match_note' => 'Tự động khớp lại giao dịch tồn đọng và xác nhận thanh toán.',
                ]);

                return true;
            });

            if ($matched) {
                $matchedCount++;
            }
        }

        return $matchedCount;
    }

    private function giaoDichNamTrongHanThanhToan(DonHang $donHang, LogGiaoDich $log): bool
    {
        return SepayReconciliation::withinHold($donHang, $log->transactionDate);
    }

    private function kiemTraQuyenDoiSoat()
    {
        $user = Auth::guard('sanctum')->user();
        if (!$user || !$user instanceof NhanVien) {
            return response()->json([
                'status' => false,
                'message' => 'Bạn cần đăng nhập admin để thực hiện chức năng này.',
            ], 401);
        }

        if ((int) $user->is_master === 1) {
            return null;
        }

        $hasPermission = PhanQuyen::where('id_chuc_vu', $user->id_chuc_vu)
            ->where('id_chuc_nang', self::PERMISSION_ORDER)
            ->exists();

        if (!$hasPermission) {
            return response()->json([
                'status' => 0,
                'message' => 'Bạn không có quyền thực hiện chức năng này!',
            ], 403);
        }

        return null;
    }
}
