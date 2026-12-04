<?php

namespace App\Console\Commands;

use App\Services\BalancedCinemaScheduleService;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

class RebalanceCinemaSchedule extends Command
{
    protected $signature = 'cinema:rebalance-schedule {--from= : First day, tomorrow or later} {--to= : Last day inclusive} {--dry-run : Roll back the planned changes}';
    protected $description = 'Xếp lại lịch local chưa đặt, luân phiên phim với nhiều khung giờ mỗi ngày.';

    public function handle(BalancedCinemaScheduleService $service): int
    {
        try {
            $result=$service->generate($this->option('from') ?: CarbonImmutable::tomorrow('Asia/Ho_Chi_Minh')->toDateString(), (string)$this->option('to'), (bool)$this->option('dry-run'));
            unset($result['new_show_ids'], $result['protected_show_ids'], $result['daily']);
            $this->line(json_encode($result, JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR));
            return self::SUCCESS;
        } catch (\Throwable $error) {
            $this->error($error->getMessage());
            return self::FAILURE;
        }
    }
}
