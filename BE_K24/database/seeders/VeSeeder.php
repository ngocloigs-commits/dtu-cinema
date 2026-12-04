<?php

namespace Database\Seeders;

use App\Models\SuatChieu;
use App\Services\CinemaRefreshService;
use Illuminate\Database\Seeder;

class VeSeeder extends Seeder
{
    public function run(): void
    {
        $service = app(CinemaRefreshService::class);
        SuatChieu::orderBy('id')->chunkById(100, function ($shows) use ($service) {
            foreach ($shows as $show) {
                $service->fillTickets($show);
            }
        });
    }
}
