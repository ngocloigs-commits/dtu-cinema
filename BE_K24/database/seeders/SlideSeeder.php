<?php

namespace Database\Seeders;

use App\Services\CinemaCatalogService;
use Illuminate\Database\Seeder;

class SlideSeeder extends Seeder
{
    public function run(): void
    {
        app(CinemaCatalogService::class)->sync();
    }
}
