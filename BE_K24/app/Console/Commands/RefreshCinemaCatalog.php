<?php

namespace App\Console\Commands;

use App\Services\CinemaRefreshService;
use Illuminate\Console\Command;
use Throwable;

class RefreshCinemaCatalog extends Command
{
    protected $signature = 'cinema:refresh
        {--from=2026-11-02 : Ngày bắt đầu (YYYY-MM-DD)}
        {--to=2027-02-20 : Ngày kết thúc, bao gồm cả ngày này (YYYY-MM-DD)}
        {--dry-run : Xem số liệu dự kiến, không lưu thay đổi}';

    protected $description = 'Cập nhật danh mục phim, ghế và lịch chiếu; bảo toàn vé đã đặt và lịch sử.';

    public function handle(CinemaRefreshService $service): int
    {
        try {
            $result = $service->refresh((string) $this->option('from'), (string) $this->option('to'), (bool) $this->option('dry-run'));
        } catch (Throwable $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }
        $this->info($result['dry_run'] ? 'DRY RUN — không lưu thay đổi.' : 'Đã cập nhật dữ liệu rạp phim.');
        $this->table(['Từ ngày', 'Đến ngày', 'Phim', 'Phòng', 'Suất mới', 'Suất cũ thay thế', 'Vé ghế bổ sung'], [[
            $result['from'], $result['to'], $result['movies'], $result['rooms'],
            $result['showtimes_created'], $result['showtimes_removed'], $result['tickets_created'],
        ]]);

        return self::SUCCESS;
    }
}
