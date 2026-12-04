<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('dich_vus', function (Blueprint $table) {
            if (!Schema::hasColumn('dich_vus', 'loai_dich_vu')) {
                $table->string('loai_dich_vu', 50)->nullable()->after('ten_dich_vu');
            }

            if (!Schema::hasColumn('dich_vus', 'so_luong_ton')) {
                $table->integer('so_luong_ton')->default(0)->after('gia');
            }

            if (!Schema::hasColumn('dich_vus', 'nguong_canh_bao_ton')) {
                $table->integer('nguong_canh_bao_ton')->default(10)->after('so_luong_ton');
            }

            if (!Schema::hasColumn('dich_vus', 'can_quan_ly_ton_kho')) {
                $table->boolean('can_quan_ly_ton_kho')->default(true)->after('nguong_canh_bao_ton');
            }
        });

        Schema::table('chi_tiet_dich_vus', function (Blueprint $table) {
            if (!Schema::hasColumn('chi_tiet_dich_vus', 'so_luong')) {
                $table->integer('so_luong')->default(1)->after('id_dich_vu');
            }

            if (!Schema::hasColumn('chi_tiet_dich_vus', 'thanh_tien')) {
                $table->integer('thanh_tien')->nullable()->after('don_gia');
            }

            if (!Schema::hasColumn('chi_tiet_dich_vus', 'trang_thai_chuan_bi')) {
                $table->unsignedTinyInteger('trang_thai_chuan_bi')->default(0)->after('thanh_tien');
            }

            if (!Schema::hasColumn('chi_tiet_dich_vus', 'nhan_luc')) {
                $table->dateTime('nhan_luc')->nullable()->after('trang_thai_chuan_bi');
            }
        });

        DB::table('dich_vus')
            ->where('so_luong_ton', 0)
            ->update(['can_quan_ly_ton_kho' => false]);

        DB::table('chi_tiet_dich_vus')
            ->whereNull('thanh_tien')
            ->update(['thanh_tien' => DB::raw('don_gia')]);

        Schema::table('chi_tiet_dich_vus', function (Blueprint $table) {
            if (!Schema::hasIndex('chi_tiet_dich_vus', 'chi_tiet_dich_vus_service_status_index')) {
                $table->index(['id_dich_vu', 'trang_thai_chuan_bi'], 'chi_tiet_dich_vus_service_status_index');
            }
        });
    }

    public function down(): void
    {
        Schema::table('chi_tiet_dich_vus', function (Blueprint $table) {
            if (Schema::hasIndex('chi_tiet_dich_vus', 'chi_tiet_dich_vus_service_status_index')) {
                $table->dropIndex('chi_tiet_dich_vus_service_status_index');
            }
        });

        Schema::table('chi_tiet_dich_vus', function (Blueprint $table) {
            foreach (['nhan_luc', 'trang_thai_chuan_bi', 'thanh_tien', 'so_luong'] as $column) {
                if (Schema::hasColumn('chi_tiet_dich_vus', $column)) {
                    $table->dropColumn($column);
                }
            }
        });

        Schema::table('dich_vus', function (Blueprint $table) {
            foreach (['can_quan_ly_ton_kho', 'nguong_canh_bao_ton', 'so_luong_ton', 'loai_dich_vu'] as $column) {
                if (Schema::hasColumn('dich_vus', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
