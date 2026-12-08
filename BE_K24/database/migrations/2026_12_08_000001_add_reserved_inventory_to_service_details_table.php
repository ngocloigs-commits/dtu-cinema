<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('chi_tiet_dich_vus', function (Blueprint $table) {
            if (!Schema::hasColumn('chi_tiet_dich_vus', 'so_luong_giu_kho')) {
                $table->unsignedInteger('so_luong_giu_kho')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('chi_tiet_dich_vus', function (Blueprint $table) {
            $table->dropColumn('so_luong_giu_kho');
        });
    }
};
