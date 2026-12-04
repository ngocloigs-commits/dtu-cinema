<?php

namespace App\Console\Commands;

use App\Services\PublicCinemaContentImportService;
use Illuminate\Console\Command;

class ImportPublicCinemaContent extends Command
{
    protected $signature = 'cinema:import-public-content {--snapshot= : Reviewed JSON snapshot file} {--dry-run : Roll back changes}';
    protected $description = 'Bổ sung bài viết và banner còn thiếu từ bản chụp dữ liệu công khai đã kiểm tra.';

    public function handle(PublicCinemaContentImportService $service): int
    {
        try {
            $path = $this->option('snapshot') ?: database_path('data/public-content-20261115.json');
            $snapshot = json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
            $result = $service->import($snapshot, (bool) $this->option('dry-run'));
            $this->line(json_encode($result, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
            return self::SUCCESS;
        } catch (\Throwable $error) {
            $this->error($error->getMessage());
            return self::FAILURE;
        }
    }
}
