<?php

use App\Services\CinemaCatalogService;
use App\Services\SuatChieuCleanupService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('donhang:huy-qua-han-thanh-toan')->everyMinute();
Schedule::call(fn () => SuatChieuCleanupService::cleanupCancelled())->hourly();

Artisan::command('cinema:sync-status', function () {
    app(CinemaCatalogService::class)->syncStatuses();
    $this->info('Đã cập nhật trạng thái phim theo ngày Việt Nam.');
})->purpose('Chuyển phim sắp chiếu sang đang chiếu và kết thúc đợt chiếu');

Schedule::command('cinema:sync-status')->dailyAt('00:01')->timezone('Asia/Ho_Chi_Minh');
