<?php

namespace App\Console\Commands;

use App\Services\AdminCatalogImportService;
use Illuminate\Console\Command;

class ImportAdminCatalog extends Command
{
    protected $signature = 'cinema:import-admin-catalog {snapshot : Reviewed local JSON file} {--dry-run : Roll back changes}';
    protected $description = 'Bổ sung dịch vụ và voucher chung còn thiếu từ bản chụp dữ liệu đã kiểm tra.';

    public function handle(AdminCatalogImportService $service): int
    {
        try {
            $snapshot = json_decode(file_get_contents($this->argument('snapshot')), true, 512, JSON_THROW_ON_ERROR);
            $result = $service->import($snapshot, (bool) $this->option('dry-run'));
            $this->line(json_encode($result, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
            return self::SUCCESS;
        } catch (\Throwable $error) {
            $this->error($error->getMessage());
            return self::FAILURE;
        }
    }
}
