<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('khach_hangs', function (Blueprint $table) {
            if (!Schema::hasColumn('khach_hangs', 'diem_tich_luy')) {
                $table->integer('diem_tich_luy')->default(0)->after('is_block');
            }

            if (!Schema::hasColumn('khach_hangs', 'tong_chi_tieu')) {
                $table->integer('tong_chi_tieu')->default(0)->after('diem_tich_luy');
            }

            if (!Schema::hasColumn('khach_hangs', 'hang_thanh_vien')) {
                $table->string('hang_thanh_vien', 30)->default('bronze')->after('tong_chi_tieu');
            }

            if (!Schema::hasColumn('khach_hangs', 'ngay_nhan_voucher_sinh_nhat')) {
                $table->date('ngay_nhan_voucher_sinh_nhat')->nullable()->after('hang_thanh_vien');
            }
        });

        Schema::table('don_hangs', function (Blueprint $table) {
            if (!Schema::hasColumn('don_hangs', 'diem_tich_luy_da_cong')) {
                $table->integer('diem_tich_luy_da_cong')->default(0)->after('du_lieu_ve_huy');
            }

            if (!Schema::hasColumn('don_hangs', 'cong_diem_luc')) {
                $table->dateTime('cong_diem_luc')->nullable()->after('diem_tich_luy_da_cong');
            }
        });

        Schema::table('vouchers', function (Blueprint $table) {
            if (!Schema::hasColumn('vouchers', 'loai_voucher')) {
                $table->string('loai_voucher', 40)->nullable()->after('ma_code');
            }

            if (!Schema::hasColumn('vouchers', 'id_khach_hang')) {
                $table->unsignedBigInteger('id_khach_hang')->nullable()->after('loai_voucher');
            }

            if (!Schema::hasColumn('vouchers', 'so_lan_su_dung')) {
                $table->integer('so_lan_su_dung')->default(0)->after('so_tien_giam_gia');
            }

            if (!Schema::hasColumn('vouchers', 'so_lan_da_dung')) {
                $table->integer('so_lan_da_dung')->default(0)->after('so_lan_su_dung');
            }
        });

        Schema::table('vouchers', function (Blueprint $table) {
            if (!Schema::hasIndex('vouchers', 'vouchers_customer_type_index')) {
                $table->index(['id_khach_hang', 'loai_voucher'], 'vouchers_customer_type_index');
            }
        });

        DB::table('khach_hangs')
            ->whereNull('hang_thanh_vien')
            ->update(['hang_thanh_vien' => 'bronze']);
    }

    public function down(): void
    {
        Schema::table('vouchers', function (Blueprint $table) {
            if (Schema::hasIndex('vouchers', 'vouchers_customer_type_index')) {
                $table->dropIndex('vouchers_customer_type_index');
            }
        });

        Schema::table('vouchers', function (Blueprint $table) {
            foreach (['so_lan_da_dung', 'so_lan_su_dung', 'id_khach_hang', 'loai_voucher'] as $column) {
                if (Schema::hasColumn('vouchers', $column)) {
                    $table->dropColumn($column);
                }
            }
        });

        Schema::table('don_hangs', function (Blueprint $table) {
            foreach (['cong_diem_luc', 'diem_tich_luy_da_cong'] as $column) {
                if (Schema::hasColumn('don_hangs', $column)) {
                    $table->dropColumn($column);
                }
            }
        });

        Schema::table('khach_hangs', function (Blueprint $table) {
            foreach (['ngay_nhan_voucher_sinh_nhat', 'hang_thanh_vien', 'tong_chi_tieu', 'diem_tich_luy'] as $column) {
                if (Schema::hasColumn('khach_hangs', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
