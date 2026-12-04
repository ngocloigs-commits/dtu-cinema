<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const SEAT_PRICES = [
        'ghe_thuong' => 65000,
        'ghe_vip' => 75000,
        'ghe_doi' => 85000,
    ];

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
            ->select('id', 'hang_ngang', 'hang_doc')
            ->orderBy('id')
            ->chunkById(100, function ($phongChieus) {
                foreach ($phongChieus as $phongChieu) {
                    $this->normalizeRoom(
                        (int) $phongChieu->id,
                        (int) $phongChieu->hang_ngang,
                        (int) $phongChieu->hang_doc
                    );
                }
            });
    }

    public function down(): void
    {
        // Data repair is intentionally not reversible.
    }

    private function normalizeRoom(int $idPhongChieu, int $hangNgang, int $hangDoc): void
    {
        $seats = DB::table('ghes')
            ->where('id_phong_chieu', $idPhongChieu)
            ->select('id', 'ten_ghe', 'ma_loai_ghe')
            ->orderBy('id')
            ->get();

        if ($seats->isEmpty()) {
            return;
        }

        $coupleRows = $this->inferCoupleRows($seats, $hangNgang, $hangDoc);
        $seatTypeByName = [];

        foreach ($seats as $seat) {
            $seatName = (string) $seat->ten_ghe;
            $seatType = $this->seatTypeByLayout($seatName, $coupleRows);
            $seatTypeByName[$seatName] = $seatType;

            DB::table('ghes')
                ->where('id', $seat->id)
                ->update([
                    'ma_loai_ghe' => $seatType,
                    'gia_ghe' => self::SEAT_PRICES[$seatType],
                ]);
        }

        $suatChieus = DB::table('suat_chieus')
            ->where('id_phong_chieu', $idPhongChieu)
            ->select('id', 'thoi_gian_bat_dau')
            ->get();

        foreach ($suatChieus as $suatChieu) {
            $tickets = DB::table('ves')
                ->where('id_suat_chieu', $suatChieu->id)
                ->where('id_don_hang', 0)
                ->whereIn('ten_ghe', array_keys($seatTypeByName))
                ->select('id', 'ten_ghe')
                ->get();

            foreach ($tickets as $ticket) {
                $seatType = $seatTypeByName[(string) $ticket->ten_ghe] ?? 'ghe_thuong';

                DB::table('ves')
                    ->where('id', $ticket->id)
                    ->update([
                        'ma_loai_ghe' => $seatType,
                        'gia_ve' => $this->ticketPriceByShowtime(
                            (string) $suatChieu->thoi_gian_bat_dau,
                            self::SEAT_PRICES[$seatType]
                        ),
                    ]);
            }
        }
    }

    private function inferCoupleRows(Collection $seats, int $hangNgang, int $hangDoc): array
    {
        $maxCoupleSeatsPerRow = max(1, intdiv(max(1, $hangNgang), 2));
        $coupleRows = [];
        $rows = [];

        foreach ($seats as $seat) {
            $parts = $this->seatNameParts((string) $seat->ten_ghe);
            if (!$parts) {
                continue;
            }

            [$rowLabel] = $parts;
            $rows[$rowLabel][] = $seat;

            if ((string) $seat->ma_loai_ghe === 'ghe_doi') {
                $coupleRows[$rowLabel] = true;
            }
        }

        $lastRowsStartIndex = max(0, $hangDoc - 2);
        foreach ($rows as $rowLabel => $rowSeats) {
            $rowIndex = $this->rowIndex($rowLabel);
            if (
                $rowIndex >= $lastRowsStartIndex &&
                count($rowSeats) <= $maxCoupleSeatsPerRow
            ) {
                $coupleRows[$rowLabel] = true;
            }
        }

        if (empty($coupleRows) && $hangDoc > 0) {
            $coupleRows[chr($hangDoc - 1 + 65)] = true;
        }

        return $coupleRows;
    }

    private function seatTypeByLayout(string $seatName, array $coupleRows): string
    {
        $parts = $this->seatNameParts($seatName);
        if (!$parts) {
            return 'ghe_thuong';
        }

        [$rowLabel, $columnNumber] = $parts;

        if (isset($coupleRows[$rowLabel])) {
            return 'ghe_doi';
        }

        if (in_array($rowLabel, ['F', 'G', 'H'], true) && $columnNumber >= 3 && $columnNumber <= 7) {
            return 'ghe_vip';
        }

        return 'ghe_thuong';
    }

    private function seatNameParts(string $seatName): ?array
    {
        if (!preg_match('/^([A-Za-z]+)(\d+)$/', $seatName, $matches)) {
            return null;
        }

        return [strtoupper($matches[1]), (int) $matches[2]];
    }

    private function rowIndex(string $rowLabel): int
    {
        $rowLabel = strtoupper($rowLabel);
        $index = 0;

        for ($i = 0; $i < strlen($rowLabel); $i++) {
            $index = $index * 26 + (ord($rowLabel[$i]) - 64);
        }

        return max(0, $index - 1);
    }

    private function ticketPriceByShowtime(string $thoiGianBatDau, int $basePrice): int
    {
        $hour = (int) substr($thoiGianBatDau, 0, 2);

        if ($hour >= 19) {
            return $basePrice + 10000;
        }

        if ($hour >= 14) {
            return $basePrice + 5000;
        }

        return $basePrice;
    }
};
