<?php

namespace Database\Seeders;

use App\Services\CinemaRefreshService;
use Illuminate\Database\Seeder;

class SuatChieuSeeder extends Seeder
{
    public function run(): void
    {
        app(CinemaRefreshService::class)->refresh('2026-11-02', '2027-02-20');
    }
}
