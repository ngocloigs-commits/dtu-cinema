<?php

namespace Database\Seeders;

use App\Services\CinemaCatalogService;
use Illuminate\Database\Seeder;

class PhongChieuSeeder extends Seeder
{
    public function run(): void
    {
        app(CinemaCatalogService::class)->syncRoomsAndSeats();
    }
}
