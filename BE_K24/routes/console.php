<?php

use App\Models\Phim;
use App\Services\CinemaCatalogService;
use App\Services\SepayPaymentConfig;
use App\Services\SuatChieuCleanupService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('donhang:huy-qua-han-thanh-toan')->everyMinute();
Schedule::command('auto:giaodich')->everyFiveMinutes()->withoutOverlapping(5)
    ->when(fn () => SepayPaymentConfig::enabled());
Schedule::call(fn () => SuatChieuCleanupService::cleanupCancelled())->hourly();

Artisan::command('cinema:sync-status', function () {
    app(CinemaCatalogService::class)->syncStatuses();
    $this->info('Đã cập nhật trạng thái phim theo ngày Việt Nam.');
})->purpose('Chuyển phim sắp chiếu sang đang chiếu và kết thúc đợt chiếu');

Schedule::command('cinema:sync-status')->dailyAt('00:01')->timezone('Asia/Ho_Chi_Minh');

Artisan::command('cinema:check-database', function () {
    try {
        DB::connection()->selectOne('select 1');

        return 0;
    } catch (PDOException $exception) {
        $sqlState = (string) ($exception->errorInfo[0] ?? $exception->getCode());
        $driverCode = $exception->errorInfo[1] ?? null;
        $this->error(sprintf('Database connection failed (SQLSTATE %s, driver code %s).', $sqlState ?: 'unknown', $driverCode ?? 'unknown'));

        return 1;
    }
})->purpose('Kiểm tra kết nối cơ sở dữ liệu cho quá trình khởi động');

Artisan::command('cinema:init-demo', function () {
    if (Phim::query()->exists()) {
        return 0;
    }

    $today = now();

    return $this->call('cinema:refresh', [
        '--from' => $today->toDateString(),
        '--to' => $today->copy()->addDays(14)->toDateString(),
    ]);
})->purpose('Tạo danh mục và lịch chiếu mẫu khi cơ sở dữ liệu chưa có phim');
