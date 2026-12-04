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

        $staffRoleIds = DB::table('chuc_vus')
            ->where('id', '<>', 1)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        if (empty($staffRoleIds)) {
            return;
        }

        $now = now();
        $baselinePermissionIds = [7, 11, 12];

        foreach ($staffRoleIds as $roleId) {
            foreach ($baselinePermissionIds as $permissionId) {
                DB::table('phan_quyens')->updateOrInsert(
                    [
                        'id_chuc_vu' => $roleId,
                        'id_chuc_nang' => $permissionId,
                    ],
                    [
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]
                );
            }
        }
    }

    public function down(): void
    {
        // Khong xoa quyen khi rollback de tranh mat cau hinh dang dung tren he thong.
    }
};
