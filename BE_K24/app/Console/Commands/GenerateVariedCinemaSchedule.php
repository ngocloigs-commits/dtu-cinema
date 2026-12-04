<?php

namespace App\Console\Commands;

use App\Services\VariedCinemaScheduleService;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Throwable;

class GenerateVariedCinemaSchedule extends Command
{
    protected $signature = 'cinema:varied-schedule {--from= : First day YYYY-MM-DD} {--to= : Last day inclusive YYYY-MM-DD} {--dry-run : Roll back all changes}';
    protected $description = 'Bổ sung lịch chiếu đa dạng, ghế và vé vào chỗ trống; giữ nguyên dữ liệu đã có.';

    public function handle(VariedCinemaScheduleService $service): int
    {
        try {
            $result = $service->generate($this->option('from') ?: CarbonImmutable::today('Asia/Ho_Chi_Minh')->toDateString(),
                (string)$this->option('to'), (bool)$this->option('dry-run'));
            $this->line(json_encode($result, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
            return self::SUCCESS;
        } catch (Throwable $error) {
            $this->error($error->getMessage());
            return self::FAILURE;
        }
    }
}
