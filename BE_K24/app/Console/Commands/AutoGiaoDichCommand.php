<?php

namespace App\Console\Commands;

use App\Http\Controllers\DonHangController;
use App\Services\SepayPaymentConfig;
use Illuminate\Console\Command;

class AutoGiaoDichCommand extends Command
{
    protected $signature = 'auto:giaodich {--loop : Chạy liên tục mỗi 5 giây}';
    protected $description = 'Đối soát các giao dịch chuyển khoản từ SePay';

    public function handle(DonHangController $orders): int
    {
        if (!SepayPaymentConfig::enabled()) {
            $this->error('Chưa hoàn tất cấu hình SePay để đối soát.');
            return self::FAILURE;
        }

        do {
            $success = $orders->autoGiaoDich();
            if ($success) {
                $this->info('Đã kiểm tra giao dịch SePay.');
            } else {
                $this->error('Đối soát SePay chưa hoàn tất. Xem log Laravel.');
            }

            if (!$this->option('loop')) {
                return $success ? self::SUCCESS : self::FAILURE;
            }

            sleep($success ? 5 : 30);
        } while (true);
    }
}
