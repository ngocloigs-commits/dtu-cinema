<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('don_hangs', function (Blueprint $table) {
            if (!Schema::hasColumn('don_hangs', 'trang_thai')) {
                $table->unsignedTinyInteger('trang_thai')->default(0)->after('is_thanh_toan');
            }
            if (!Schema::hasColumn('don_hangs', 'ly_do_huy')) {
                $table->string('ly_do_huy')->nullable()->after('id_voucher');
            }
            if (!Schema::hasColumn('don_hangs', 'huy_luc')) {
                $table->dateTime('huy_luc')->nullable()->after('ly_do_huy');
            }
            if (!Schema::hasColumn('don_hangs', 'du_lieu_ve_huy')) {
                $table->json('du_lieu_ve_huy')->nullable()->after('huy_luc');
            }

            if (!Schema::hasIndex('don_hangs', 'don_hangs_customer_status_index')) {
                $table->index(['id_khach_hang', 'trang_thai'], 'don_hangs_customer_status_index');
            }
            if (!Schema::hasIndex('don_hangs', 'don_hangs_ngay_status_index')) {
                $table->index(['ngay_dat', 'trang_thai'], 'don_hangs_ngay_status_index');
            }
        });

        DB::table('don_hangs')
            ->where('is_thanh_toan', 1)
            ->update(['trang_thai' => 1]);

        $this->deduplicatePermissions();

        Schema::table('phan_quyens', function (Blueprint $table) {
            if (!Schema::hasIndex('phan_quyens', 'phan_quyens_role_feature_unique')) {
                $table->unique(['id_chuc_vu', 'id_chuc_nang'], 'phan_quyens_role_feature_unique');
            }
            if (!Schema::hasIndex('phan_quyens', 'phan_quyens_feature_index')) {
                $table->index('id_chuc_nang', 'phan_quyens_feature_index');
            }
        });

        Schema::table('ghes', function (Blueprint $table) {
            if (!Schema::hasIndex('ghes', 'ghes_phong_chieu_index')) {
                $table->index('id_phong_chieu', 'ghes_phong_chieu_index');
            }
            if (!Schema::hasIndex('ghes', 'ghes_phong_chieu_ten_ghe_unique')) {
                $table->unique(['id_phong_chieu', 'ten_ghe'], 'ghes_phong_chieu_ten_ghe_unique');
            }
        });

        Schema::table('suat_chieus', function (Blueprint $table) {
            if (!Schema::hasIndex('suat_chieus', 'suat_chieus_room_start_index')) {
                $table->index(['id_phong_chieu', 'ngay_chieu', 'thoi_gian_bat_dau'], 'suat_chieus_room_start_index');
            }
            if (!Schema::hasIndex('suat_chieus', 'suat_chieus_phim_index')) {
                $table->index('id_phim', 'suat_chieus_phim_index');
            }
        });

        Schema::table('chi_tiet_dich_vus', function (Blueprint $table) {
            if (!Schema::hasIndex('chi_tiet_dich_vus', 'chi_tiet_dich_vus_don_hang_index')) {
                $table->index('id_don_hang', 'chi_tiet_dich_vus_don_hang_index');
            }
            if (!Schema::hasIndex('chi_tiet_dich_vus', 'chi_tiet_dich_vus_dich_vu_index')) {
                $table->index('id_dich_vu', 'chi_tiet_dich_vus_dich_vu_index');
            }
        });
    }

    public function down(): void
    {
        Schema::table('chi_tiet_dich_vus', function (Blueprint $table) {
            if (Schema::hasIndex('chi_tiet_dich_vus', 'chi_tiet_dich_vus_don_hang_index')) {
                $table->dropIndex('chi_tiet_dich_vus_don_hang_index');
            }
            if (Schema::hasIndex('chi_tiet_dich_vus', 'chi_tiet_dich_vus_dich_vu_index')) {
                $table->dropIndex('chi_tiet_dich_vus_dich_vu_index');
            }
        });

        Schema::table('suat_chieus', function (Blueprint $table) {
            if (Schema::hasIndex('suat_chieus', 'suat_chieus_room_start_index')) {
                $table->dropIndex('suat_chieus_room_start_index');
            }
            if (Schema::hasIndex('suat_chieus', 'suat_chieus_phim_index')) {
                $table->dropIndex('suat_chieus_phim_index');
            }
        });

        Schema::table('ghes', function (Blueprint $table) {
            if (Schema::hasIndex('ghes', 'ghes_phong_chieu_ten_ghe_unique')) {
                $table->dropUnique('ghes_phong_chieu_ten_ghe_unique');
            }
            if (Schema::hasIndex('ghes', 'ghes_phong_chieu_index')) {
                $table->dropIndex('ghes_phong_chieu_index');
            }
        });

        Schema::table('phan_quyens', function (Blueprint $table) {
            if (Schema::hasIndex('phan_quyens', 'phan_quyens_role_feature_unique')) {
                $table->dropUnique('phan_quyens_role_feature_unique');
            }
            if (Schema::hasIndex('phan_quyens', 'phan_quyens_feature_index')) {
                $table->dropIndex('phan_quyens_feature_index');
            }
        });

        Schema::table('don_hangs', function (Blueprint $table) {
            if (Schema::hasIndex('don_hangs', 'don_hangs_customer_status_index')) {
                $table->dropIndex('don_hangs_customer_status_index');
            }
            if (Schema::hasIndex('don_hangs', 'don_hangs_ngay_status_index')) {
                $table->dropIndex('don_hangs_ngay_status_index');
            }
            foreach (['trang_thai', 'ly_do_huy', 'huy_luc', 'du_lieu_ve_huy'] as $column) {
                if (Schema::hasColumn('don_hangs', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }

    private function deduplicatePermissions(): void
    {
        $duplicates = DB::table('phan_quyens')
            ->select('id_chuc_vu', 'id_chuc_nang', DB::raw('MIN(id) as keep_id'))
            ->groupBy('id_chuc_vu', 'id_chuc_nang')
            ->havingRaw('COUNT(*) > 1')
            ->get();

        foreach ($duplicates as $duplicate) {
            DB::table('phan_quyens')
                ->where('id_chuc_vu', $duplicate->id_chuc_vu)
                ->where('id_chuc_nang', $duplicate->id_chuc_nang)
                ->where('id', '<>', $duplicate->keep_id)
                ->delete();
        }
    }
};
