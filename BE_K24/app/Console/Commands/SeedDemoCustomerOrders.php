<?php

namespace App\Console\Commands;

use App\Services\DemoCustomerOrdersService;
use Illuminate\Console\Command;
use Throwable;

class SeedDemoCustomerOrders extends Command
{
    protected $signature = 'cinema:demo-orders {--password-file= : Local file containing a demo-only password} {--dry-run : Roll back generated data}';
    protected $description = 'Tạo 30 tài khoản và 60 đơn hàng giả lập cho database SQLite local.';

    public function handle(DemoCustomerOrdersService $service): int
    {
        try {
            $path=(string)$this->option('password-file');
            $password=$path!==''&&is_file($path)?trim(file_get_contents($path)):'';
            if($password==='')throw new \RuntimeException('Provide a local password file; never pass a real password on the command line.');
            $result=$service->seed($password,(bool)$this->option('dry-run'));
            unset($result['accounts']);
            $this->line(json_encode($result,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR));
            return self::SUCCESS;
        } catch(Throwable $error) {
            $this->error($error->getMessage());
            return self::FAILURE;
        }
    }
}
