<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (
            !Schema::hasTable('phong_chieus') ||
            !Schema::hasTable('ghes') ||
            !Schema::hasTable('suat_chieus') ||
            !Schema::hasTable('ves') ||
            !Schema::hasColumn('ghes', 'ma_loai_ghe') ||
            !Schema::hasColumn('ves', 'ma_loai_ghe')
        ) {
            return;
        }

        DB::table('phong_chieus')
            ->select('id', 'hang_ngang')
            ->orderBy('id')
            ->chunkById(100, function ($phongChieus) {
                foreach ($phongChieus as $phongChieu) {
                    $this->normalizeRoom((int) $phongChieu->id, (int) $phongChieu->hang_ngang);
                }
            });
    }

    public function down(): void
    {
        // Data cleanup is intentionally not reversible.
    }

    private function normalizeRoom(int $idPhongChieu, int $hangNgang): void
    {
        $maxCoupleSeatsPerRow = max(1, intdiv(max(1, $hangNgang), 2));
        $extraSeatNames = [];
        $extraSeatIds = [];

        DB::table('ghes')
            ->where('id_phong_chieu', $idPhongChieu)
            ->where('ma_loai_ghe', 'ghe_doi')
            ->select('id', 'ten_ghe')
            ->orderBy('id')
            ->get()
            ->each(function ($seat) use ($maxCoupleSeatsPerRow, &$extraSeatNames, &$extraSeatIds) {
                if ($this->seatColumnNumber((string) $seat->ten_ghe) > $maxCoupleSeatsPerRow) {
                    $extraSeatIds[] = (int) $seat->id;
                    $extraSeatNames[] = (string) $seat->ten_ghe;
                }
            });

        if (!empty($extraSeatIds)) {
            DB::table('ghes')->whereIn('id', $extraSeatIds)->delete();
        }

        $suatChieuIds = DB::table('suat_chieus')
            ->where('id_phong_chieu', $idPhongChieu)
            ->pluck('id')
            ->all();

        if (empty($suatChieuIds)) {
            return;
        }

        if (!empty($extraSeatNames)) {
            DB::table('ves')
                ->whereIn('id_suat_chieu', $suatChieuIds)
                ->where('id_don_hang', 0)
                ->whereIn('ten_ghe', array_values(array_unique($extraSeatNames)))
                ->delete();
        }

        $validSeatNames = DB::table('ghes')
            ->where('id_phong_chieu', $idPhongChieu)
            ->pluck('ten_ghe')
            ->map(fn($tenGhe) => (string) $tenGhe)
            ->all();

        $query = DB::table('ves')
            ->whereIn('id_suat_chieu', $suatChieuIds)
            ->where('id_don_hang', 0);

        if (empty($validSeatNames)) {
            $query->delete();
            return;
        }

        $query->whereNotIn('ten_ghe', $validSeatNames)->delete();
    }

    private function seatColumnNumber(string $seatName): int
    {
        preg_match('/\d+$/', $seatName, $matches);

        return isset($matches[0]) ? (int) $matches[0] : 0;
    }
};
