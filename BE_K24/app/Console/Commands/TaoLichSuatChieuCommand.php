<?php

namespace App\Console\Commands;

use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Throwable;

class TaoLichSuatChieuCommand extends Command
{
    protected $signature = 'suat-chieu:tao-lich
        {--tu= : Ngay bat dau, dinh dang Y-m-d hoac d/m/Y. Mac dinh la hom nay}
        {--den=20/10 : Ngay ket thuc, dinh dang Y-m-d, d/m/Y hoac d/m}
        {--so-suat-moi-ngay=24 : So suat toi da tao cho moi ngay}';

    protected $description = 'Tao bo sung suat chieu theo khoang ngay va bo qua cac lich trung phong/gio.';

    private const TIMEZONE = 'Asia/Ho_Chi_Minh';
    private const DEFAULT_DURATION = 110;
    private const SHOWTIMES = [
        '09:00:00',
        '11:30:00',
        '14:00:00',
        '16:30:00',
        '19:00:00',
        '21:30:00',
    ];

    public function handle(): int
    {
        try {
            $startDate = $this->parseStartDate($this->option('tu'));
            $endDate = $this->parseEndDate($this->option('den'), $startDate);
        } catch (InvalidArgumentException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        if ($endDate->lt($startDate)) {
            $this->error('Ngay ket thuc phai lon hon hoac bang ngay bat dau.');

            return self::FAILURE;
        }

        $limitPerDay = max(1, (int) $this->option('so-suat-moi-ngay'));
        $rooms = $this->activeRooms();

        if ($rooms->isEmpty()) {
            $this->error('Khong co phong chieu dang hoat dong de tao suat chieu.');

            return self::FAILURE;
        }

        $rows = [];
        $createdCount = 0;
        $skippedCount = 0;
        $now = Carbon::now(self::TIMEZONE);

        for ($date = $startDate->copy(); $date->lte($endDate); $date->addDay()) {
            $movies = $this->activeMoviesForDate($date);

            if ($movies->isEmpty()) {
                $this->warn('Bo qua ngay ' . $date->format('d/m/Y') . ' vi khong co phim phu hop.');
                continue;
            }

            $daySchedules = $this->loadRoomSchedules($date, $rooms);
            $dailyCreated = 0;
            $movieOffset = $date->dayOfYear;

            foreach (self::SHOWTIMES as $slotIndex => $startTime) {
                foreach ($rooms as $roomIndex => $roomId) {
                    if ($dailyCreated >= $limitPerDay) {
                        break 2;
                    }

                    $movie = $movies[($movieOffset + $slotIndex + $roomIndex) % $movies->count()];
                    $duration = (int) ($movie->thoi_luong ?: self::DEFAULT_DURATION);
                    $endTime = $this->calculateEndTime($date, $startTime, $duration);

                    if ($endTime === null) {
                        $skippedCount++;
                        continue;
                    }

                    if ($this->hasTimeConflict($daySchedules[(int) $roomId], $startTime, $endTime)) {
                        $skippedCount++;
                        continue;
                    }

                    $rows[] = [
                        'id_phim' => $movie->id,
                        'id_phong_chieu' => $roomId,
                        'ngay_chieu' => $date->toDateString(),
                        'thoi_gian_bat_dau' => $startTime,
                        'thoi_gian_ket_thuc' => $endTime,
                        'tinh_trang' => 1,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];

                    $daySchedules[(int) $roomId][] = [$startTime, $endTime];
                    $dailyCreated++;
                    $createdCount++;
                }
            }
        }

        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table('suat_chieus')->insert($chunk);
        }

        $this->info(sprintf(
            'Da tao %d suat chieu tu %s den %s.',
            $createdCount,
            $startDate->format('d/m/Y'),
            $endDate->format('d/m/Y')
        ));

        if ($skippedCount > 0) {
            $this->warn("Da bo qua {$skippedCount} khung gio bi trung hoac khong hop le.");
        }

        return self::SUCCESS;
    }

    private function parseStartDate(?string $value): Carbon
    {
        if ($value === null || trim($value) === '') {
            return Carbon::today(self::TIMEZONE);
        }

        return $this->parseDate($value, Carbon::today(self::TIMEZONE));
    }

    private function parseEndDate(?string $value, Carbon $startDate): Carbon
    {
        $endDate = $this->parseDate($value ?: '20/10', $startDate);

        if ($endDate->lt($startDate) && $this->isDayMonthOnly($value ?: '20/10')) {
            $endDate->addYear();
        }

        return $endDate;
    }

    private function parseDate(string $value, Carbon $baseDate): Carbon
    {
        $value = trim($value);

        foreach (['Y-m-d', 'd/m/Y', 'd-m-Y'] as $format) {
            try {
                $date = Carbon::createFromFormat($format, $value, self::TIMEZONE);
            } catch (Throwable) {
                continue;
            }

            if ($date !== false && $date->format($format) === $value) {
                return $date->startOfDay();
            }
        }

        if (preg_match('/^(\d{1,2})[\/-](\d{1,2})$/', $value, $matches)) {
            return Carbon::create(
                (int) $baseDate->year,
                (int) $matches[2],
                (int) $matches[1],
                0,
                0,
                0,
                self::TIMEZONE
            );
        }

        throw new InvalidArgumentException('Dinh dang ngay khong hop le. Hay dung Y-m-d, d/m/Y hoac d/m.');
    }

    private function isDayMonthOnly(string $value): bool
    {
        return preg_match('/^\d{1,2}[\/-]\d{1,2}$/', trim($value)) === 1;
    }

    private function activeRooms(): Collection
    {
        return DB::table('phong_chieus')
            ->where('tinh_trang', 1)
            ->where('is_active', 1)
            ->orderBy('id')
            ->pluck('id')
            ->values();
    }

    private function activeMoviesForDate(Carbon $date): Collection
    {
        return DB::table('phims')
            ->where('tinh_trang', '!=', 0)
            ->where(function ($query) use ($date): void {
                $query->whereNull('ngay_phat_hanh')
                    ->orWhereDate('ngay_phat_hanh', '<=', $date->toDateString());
            })
            ->orderBy('id')
            ->get(['id', 'thoi_luong']);
    }

    private function loadRoomSchedules(Carbon $date, Collection $rooms): array
    {
        $schedules = [];

        foreach ($rooms as $roomId) {
            $schedules[(int) $roomId] = [];
        }

        $existingShowtimes = DB::table('suat_chieus')
            ->whereDate('ngay_chieu', $date->toDateString())
            ->whereIn('id_phong_chieu', $rooms)
            ->where('tinh_trang', '!=', 0)
            ->get(['id_phong_chieu', 'thoi_gian_bat_dau', 'thoi_gian_ket_thuc']);

        foreach ($existingShowtimes as $showtime) {
            $schedules[(int) $showtime->id_phong_chieu][] = [
                substr((string) $showtime->thoi_gian_bat_dau, 0, 8),
                substr((string) $showtime->thoi_gian_ket_thuc, 0, 8),
            ];
        }

        return $schedules;
    }

    private function calculateEndTime(Carbon $date, string $startTime, int $duration): ?string
    {
        if ($duration <= 0) {
            return null;
        }

        $startAt = Carbon::createFromFormat(
            'Y-m-d H:i:s',
            $date->toDateString() . ' ' . $startTime,
            self::TIMEZONE
        );

        $endAt = $startAt->copy()->addMinutes($duration);

        if ($endAt->toDateString() !== $date->toDateString()) {
            return null;
        }

        return $endAt->format('H:i:s');
    }

    private function hasTimeConflict(array $schedules, string $startTime, string $endTime): bool
    {
        foreach ($schedules as [$existingStart, $existingEnd]) {
            if ($startTime < $existingEnd && $endTime > $existingStart) {
                return true;
            }
        }

        return false;
    }
}
