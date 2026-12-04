<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('ghes', 'ma_loai_ghe')) {
            Schema::table('ghes', function (Blueprint $table) {
                $table->string('ma_loai_ghe', 20)->default('ghe_thuong')->after('gia_ghe');
            });
        }

        if (!Schema::hasColumn('ves', 'ma_loai_ghe')) {
            Schema::table('ves', function (Blueprint $table) {
                $table->string('ma_loai_ghe', 20)->default('ghe_thuong')->after('ten_ghe');
            });
        }

        DB::table('ghes')
            ->whereRaw('CAST(gia_ghe AS UNSIGNED) > ?', [65000])
            ->update(['ma_loai_ghe' => 'ghe_vip']);

        DB::table('ghes')
            ->whereRaw('CAST(gia_ghe AS UNSIGNED) >= ?', [85000])
            ->update(['ma_loai_ghe' => 'ghe_doi']);

        DB::table('ves')
            ->select('id', 'id_suat_chieu', 'ten_ghe', 'gia_ve')
            ->orderBy('id')
            ->chunkById(500, function ($ves) {
                foreach ($ves as $ve) {
                    $maLoaiGhe = DB::table('ghes')
                        ->join('suat_chieus', 'suat_chieus.id_phong_chieu', '=', 'ghes.id_phong_chieu')
                        ->where('suat_chieus.id', $ve->id_suat_chieu)
                        ->where('ghes.ten_ghe', $ve->ten_ghe)
                        ->value('ghes.ma_loai_ghe') ?? $this->maLoaiGheTheoGia((int) $ve->gia_ve);

                    DB::table('ves')->where('id', $ve->id)->update([
                        'ma_loai_ghe' => $maLoaiGhe,
                    ]);
                }
            });
    }

    public function down(): void
    {
        if (Schema::hasColumn('ves', 'ma_loai_ghe')) {
            Schema::table('ves', function (Blueprint $table) {
                $table->dropColumn('ma_loai_ghe');
            });
        }

        if (Schema::hasColumn('ghes', 'ma_loai_ghe')) {
            Schema::table('ghes', function (Blueprint $table) {
                $table->dropColumn('ma_loai_ghe');
            });
        }
    }

    private function maLoaiGheTheoGia(int $giaVe): string
    {
        if ($giaVe >= 85000) {
            return 'ghe_doi';
        }

        if ($giaVe > 65000) {
            return 'ghe_vip';
        }

        return 'ghe_thuong';
    }
};
