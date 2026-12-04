<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('chuc_nangs')) {
            DB::table('chuc_nangs')
                ->where('id', 9)
                ->update([
                    'ten_chuc_nang' => 'Quản trị hệ thống Master',
                    'updated_at' => now(),
                ]);
        }

        if (Schema::hasTable('phan_quyens')) {
            DB::table('phan_quyens')
                ->where('id_chuc_nang', 9)
                ->where('id_chuc_vu', '<>', 1)
                ->delete();
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('chuc_nangs')) {
            DB::table('chuc_nangs')
                ->where('id', 9)
                ->update([
                    'ten_chuc_nang' => 'Quản lý hệ thống',
                    'updated_at' => now(),
                ]);
        }
    }
};
