<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('chuc_nangs')) {
            return;
        }

        DB::table('chuc_nangs')->updateOrInsert(
            ['id' => 15],
            [
                'ten_chuc_nang' => 'Quản lý slide',
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );

        if (!Schema::hasTable('phan_quyens')) {
            return;
        }

        $roleIds = Schema::hasTable('chuc_vus')
            ? DB::table('chuc_vus')->whereIn('id', [1, 2])->pluck('id')->all()
            : [1, 2];

        foreach ($roleIds as $roleId) {
            DB::table('phan_quyens')->updateOrInsert(
                [
                    'id_chuc_vu' => $roleId,
                    'id_chuc_nang' => 15,
                ],
                [
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('phan_quyens')) {
            DB::table('phan_quyens')
                ->where('id_chuc_nang', 15)
                ->delete();
        }

        if (Schema::hasTable('chuc_nangs')) {
            DB::table('chuc_nangs')
                ->where('id', 15)
                ->delete();
        }
    }
};
