<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('chuc_vus') || !Schema::hasTable('phan_quyens')) {
            return;
        }

        $managerRoleId = DB::table('chuc_vus')
            ->where('id', 2)
            ->orWhere('slug_chuc_vu', 'quan-ly')
            ->value('id');

        if (!$managerRoleId) {
            return;
        }

        DB::table('phan_quyens')->updateOrInsert(
            [
                'id_chuc_vu' => (int) $managerRoleId,
                'id_chuc_nang' => 3,
            ],
            [
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );
    }

    public function down(): void
    {
        // Khong xoa quyen khi rollback de tranh mat cau hinh dang dung tren he thong.
    }
};
