<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('danh_gias', function (Blueprint $table) {
            if (!Schema::hasColumn('danh_gias', 'id_phim')) {
                $table->integer('id_phim')->nullable()->after('id_khach_hang');
            }
        });
    }

    public function down(): void
    {
        Schema::table('danh_gias', function (Blueprint $table) {
            if (Schema::hasColumn('danh_gias', 'id_phim')) {
                $table->dropColumn('id_phim');
            }
        });
    }
};
