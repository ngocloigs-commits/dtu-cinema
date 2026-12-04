<?php

namespace App\Console\Commands;

use App\Http\Controllers\DonHangController;
use Illuminate\Console\Command;

class HuyDonQuaHanThanhToanCommand extends Command
{
    protected $signature = 'donhang:huy-qua-han-thanh-toan';
    protected $description = 'Huy ve cua don hang chua thanh toan sau 30 phut';

    public function handle(): int
    {
        $expiredTickets = (new DonHangController())->capNhatDonQuaHanThanhToan();

        $this->info("Da huy {$expiredTickets} ve qua han thanh toan.");

        return self::SUCCESS;
    }
}
