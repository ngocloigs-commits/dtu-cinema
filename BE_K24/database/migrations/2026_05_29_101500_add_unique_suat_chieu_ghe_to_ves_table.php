<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->cleanupSafeDuplicateTickets();
        $this->ensureNoDangerousDuplicates();

        Schema::table('ves', function (Blueprint $table) {
            $table->unique(['id_suat_chieu', 'ten_ghe'], 'ves_suat_chieu_ten_ghe_unique');
            $table->index('id_don_hang', 'ves_id_don_hang_index');
        });
    }

    public function down(): void
    {
        Schema::table('ves', function (Blueprint $table) {
            $table->dropUnique('ves_suat_chieu_ten_ghe_unique');
            $table->dropIndex('ves_id_don_hang_index');
        });
    }

    private function cleanupSafeDuplicateTickets(): void
    {
        $duplicates = DB::table('ves')
            ->select('id_suat_chieu', 'ten_ghe', DB::raw('COUNT(*) as total'))
            ->groupBy('id_suat_chieu', 'ten_ghe')
            ->havingRaw('COUNT(*) > 1')
            ->get();

        foreach ($duplicates as $duplicate) {
            $rows = DB::table('ves')
                ->where('id_suat_chieu', $duplicate->id_suat_chieu)
                ->where('ten_ghe', $duplicate->ten_ghe)
                ->orderBy('id')
                ->get();

            $protectedRows = $rows->filter(function ($row) {
                return (int) $row->id_don_hang > 0 || (int) $row->is_check_in === 1;
            });

            if ($protectedRows->count() > 1) {
                continue;
            }

            $keepRow = $protectedRows->first()
                ?? $rows->first(fn($row) => (int) $row->tinh_trang === 1)
                ?? $rows->first();

            $deleteIds = $rows
                ->filter(function ($row) use ($keepRow) {
                    return (int) $row->id !== (int) $keepRow->id
                        && (int) $row->id_don_hang === 0
                        && (int) $row->is_check_in === 0;
                })
                ->pluck('id')
                ->all();

            if (!empty($deleteIds)) {
                DB::table('ves')->whereIn('id', $deleteIds)->delete();
            }
        }
    }

    private function ensureNoDangerousDuplicates(): void
    {
        $duplicates = DB::table('ves')
            ->select('id_suat_chieu', 'ten_ghe', DB::raw('COUNT(*) as total'))
            ->groupBy('id_suat_chieu', 'ten_ghe')
            ->havingRaw('COUNT(*) > 1')
            ->limit(5)
            ->get();

        if ($duplicates->isEmpty()) {
            return;
        }

        $sample = $duplicates
            ->map(fn($item) => 'suat_chieu=' . $item->id_suat_chieu . ', ghe=' . $item->ten_ghe . ', total=' . $item->total)
            ->implode(' | ');

        throw new RuntimeException(
            'Con ve trung da gan don hang hoac check-in, can xu ly thu cong truoc khi them unique index: ' . $sample
        );
    }
};
