<?php

namespace App\Services;

use App\Models\Ve;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Throwable;

class CinemaRefreshService
{
    private const TIMEZONE = 'Asia/Ho_Chi_Minh';

    private const TURNOVER_MINUTES = 15;

    private const SLOTS = ['09:00:00', '11:30:00', '14:00:00', '16:30:00', '19:00:00', '21:30:00'];

    public function __construct(private CinemaCatalogService $catalog) {}

    public function refresh(string $from, string $to, bool $dryRun = false): array
    {
        $startDate = $this->parseDate($from);
        $endDate = $this->parseDate($to);
        if ($endDate->lt($startDate)) {
            throw new InvalidArgumentException('Ngày kết thúc phải lớn hơn hoặc bằng ngày bắt đầu.');
        }

        DB::beginTransaction();
        try {
            $movieIds = $this->catalog->sync();
            $this->catalog->syncRoomsAndSeats();
            // Serialise refreshes on the same rooms while preserving existing room definitions.
            $rooms = DB::table('phong_chieus')->where('is_active', 1)->where('tinh_trang', 1)
                ->orderBy('id')->lockForUpdate()->pluck('id');
            if ($rooms->isEmpty()) {
                throw new InvalidArgumentException('Không có phòng chiếu đang hoạt động.');
            }

            $now = Carbon::now(self::TIMEZONE);
            $summary = [
                'from' => $from, 'to' => $to, 'dry_run' => $dryRun,
                'movies' => count($movieIds), 'rooms' => $rooms->count(),
                'showtimes_created' => 0, 'showtimes_removed' => 0, 'tickets_created' => 0,
            ];
            $allMovies = DB::table('phims')->orderBy('id')->get()->keyBy('id');
            $movies = $allMovies->only($movieIds)->values();
            $metadata = $this->schedulingMetadata();
            $summary['showtimes_removed'] = $this->removeUnbookedInvalidShows(
                $movies->keyBy('id')->all(), $metadata, $from, $to, $now
            );

            for ($day = $startDate->copy(); $day->lte($endDate); $day->addDay()) {
                $eligibleMovies = $movies->filter(function ($movie) use ($day, $metadata) {
                    $entry = $metadata[$movie->ten_phim] ?? [];

                    return (int) $movie->tinh_trang !== 0 && $movie->ngay_phat_hanh !== null
                        && substr($movie->ngay_phat_hanh, 0, 10) <= $day->toDateString()
                        && (! isset($entry['scheduling_until']) || $day->toDateString() <= $entry['scheduling_until']);
                })->values();
                if ($eligibleMovies->isEmpty()) {
                    continue;
                }

                $schedules = $this->roomSchedules($day, $rooms->all(), $allMovies->all(), $metadata);
                foreach (self::SLOTS as $slotIndex => $time) {
                    foreach ($rooms as $roomIndex => $roomId) {
                        $movie = $eligibleMovies[($day->dayOfYear + $slotIndex * $rooms->count() + $roomIndex) % $eligibleMovies->count()];
                        $start = Carbon::parse($day->toDateString().' '.$time, self::TIMEZONE);
                        if ($start->lte($now)) {
                            continue;
                        }
                        $runtime = (int) ($movie->thoi_luong ?: ($metadata[$movie->ten_phim]['scheduling_runtime_minutes'] ?? 180));
                        $end = $start->copy()->addMinutes(max(1, $runtime));
                        // The schema stores a time only; keep generated shows within the same day.
                        if (! $end->isSameDay($start) || $this->conflicts($schedules[$roomId] ?? [], $start, $end)) {
                            continue;
                        }

                        $id = DB::table('suat_chieus')->insertGetId([
                            'id_phim' => $movie->id, 'id_phong_chieu' => $roomId,
                            'ngay_chieu' => $day->toDateString(), 'thoi_gian_bat_dau' => $start->format('H:i:s'),
                            'thoi_gian_ket_thuc' => $end->format('H:i:s'), 'tinh_trang' => 1,
                            'created_at' => $now, 'updated_at' => $now,
                        ]);
                        $summary['showtimes_created']++;
                        $schedules[$roomId][] = [$start, $end];
                    }
                }

                // Keep memory bounded to a day and one room's seats, including on large date ranges.
                $shows = DB::table('suat_chieus')->where('ngay_chieu', $day->toDateString())
                    ->whereIn('id_phim', $movieIds)->where('tinh_trang', 1)->orderBy('id')->get();
                foreach ($shows as $show) {
                    if (Carbon::parse($show->ngay_chieu.' '.$show->thoi_gian_bat_dau, self::TIMEZONE)->gt($now)) {
                        $summary['tickets_created'] += $this->fillTickets($show, $dryRun);
                    }
                }
            }

            if ($dryRun) {
                DB::rollBack();
            } else {
                DB::commit();
            }

            return $summary;
        } catch (Throwable $exception) {
            DB::rollBack();
            throw $exception;
        }
    }

    public function fillTickets(object $showtime, bool $dryRun = false): int
    {
        return DB::transaction(function () use ($showtime, $dryRun) {
            // Match the client ticket generator's lock so concurrent requests cannot create duplicates.
            if (! DB::table('suat_chieus')->where('id', $showtime->id)->lockForUpdate()->exists()) {
                return 0;
            }

            return $this->insertMissingTickets($showtime, $dryRun);
        });
    }

    private function insertMissingTickets(object $showtime, bool $dryRun): int
    {
        $seats = DB::table('ghes')->where('id_phong_chieu', $showtime->id_phong_chieu)->orderBy('id')->get();
        $existingNames = DB::table('ves')->where('id_suat_chieu', $showtime->id)->pluck('ten_ghe')->all();
        $existing = array_fill_keys($existingNames, true);
        $hour = (int) substr($showtime->thoi_gian_bat_dau, 0, 2);
        $surcharge = $hour >= 19 ? 10000 : ($hour >= 14 ? 5000 : 0);
        $now = Carbon::now(self::TIMEZONE);
        $missing = [];

        foreach ($seats as $seat) {
            if (isset($existing[$seat->ten_ghe])) {
                continue;
            }
            $existing[$seat->ten_ghe] = true;
            $missing[] = [
                'ma_ve' => 'VE'.str_replace('-', '', Str::uuid()->toString()),
                'gia_ve' => (int) $seat->gia_ghe + $surcharge,
                'id_don_hang' => 0, 'id_suat_chieu' => $showtime->id, 'ten_ghe' => $seat->ten_ghe,
                'ma_loai_ghe' => $seat->ma_loai_ghe ?? 'ghe_thuong',
                'tinh_trang' => (int) $seat->tinh_trang === 0 ? Ve::DA_HUY : Ve::CHUA_THANH_TOAN,
                'is_check_in' => 0, 'created_at' => $now, 'updated_at' => $now,
            ];
        }
        if (! $dryRun) {
            foreach (array_chunk($missing, 75) as $chunk) {
                DB::table('ves')->insert($chunk);
            }
        }

        return count($missing);
    }

    private function removeUnbookedInvalidShows(array $movies, array $metadata, string $from, string $to, Carbon $now): int
    {
        $shows = DB::table('suat_chieus')->whereBetween('ngay_chieu', [$from, $to])
            ->orderBy('id')->lockForUpdate()->get([
                'id', 'id_phim', 'ngay_chieu', 'thoi_gian_bat_dau', 'thoi_gian_ket_thuc',
            ]);
        $removed = 0;
        foreach ($shows as $show) {
            $start = Carbon::parse($show->ngay_chieu.' '.$show->thoi_gian_bat_dau, self::TIMEZONE);
            if ($start->lte($now)) {
                continue;
            }
            $movie = $movies[$show->id_phim] ?? null;
            $entry = $movie ? ($metadata[$movie->ten_phim] ?? []) : [];
            $end = Carbon::parse($show->ngay_chieu.' '.$show->thoi_gian_ket_thuc, self::TIMEZONE);
            if ($end->lte($start)) {
                $end->addDay();
            }
            $runtime = max(1, (int) ($movie?->thoi_luong ?: ($entry['scheduling_runtime_minutes'] ?? 180)));
            $invalid = $movie === null || (int) $movie->tinh_trang === 0
                || $movie->ngay_phat_hanh === null || $movie->ngay_phat_hanh > $show->ngay_chieu
                || (isset($entry['scheduling_until']) && $entry['scheduling_until'] < $show->ngay_chieu)
                || (int) $start->diffInMinutes($end) !== $runtime;
            if (! $invalid) {
                continue;
            }

            // Booking locks tickets before assigning an order. This locking read waits for that
            // transaction and then reads its committed state, rather than a NOT EXISTS snapshot.
            // Keep show-then-ticket order consistent with VeGenerationService's seat generation.
            $tickets = DB::table('ves')->where('id_suat_chieu', $show->id)->orderBy('id')
                ->lockForUpdate()->get(['id', 'id_don_hang', 'tinh_trang', 'is_check_in']);
            if ($tickets->contains(fn ($ticket) => (int) $ticket->id_don_hang !== 0
                || (int) $ticket->tinh_trang === Ve::DA_THANH_TOAN || (int) $ticket->is_check_in === 1)) {
                continue;
            }
            foreach (array_chunk($tickets->pluck('id')->all(), 500) as $ids) {
                DB::table('ves')->whereIn('id', $ids)->where('id_don_hang', 0)
                    ->where('tinh_trang', '!=', Ve::DA_THANH_TOAN)->where('is_check_in', 0)->delete();
            }
            // A current DELETE condition also preserves the show if another ticket appeared.
            $removed += DB::table('suat_chieus')->where('id', $show->id)
                ->whereNotExists(fn ($query) => $query->select(DB::raw(1))->from('ves')
                    ->whereColumn('ves.id_suat_chieu', 'suat_chieus.id'))->delete();
        }

        return $removed;
    }

    private function roomSchedules(Carbon $day, array $roomIds, array $movies, array $metadata): array
    {
        $shows = DB::table('suat_chieus')->whereIn('id_phong_chieu', $roomIds)
            ->whereBetween('ngay_chieu', [$day->copy()->subDay()->toDateString(), $day->toDateString()])
            ->where(function ($query) {
                $query->where('tinh_trang', '!=', 0)->orWhereExists(function ($tickets) {
                    $tickets->select(DB::raw(1))->from('ves')->whereColumn('ves.id_suat_chieu', 'suat_chieus.id')
                        ->where(function ($protected) {
                            $protected->where('id_don_hang', '!=', 0)->orWhere('tinh_trang', Ve::DA_THANH_TOAN)
                                ->orWhere('is_check_in', 1);
                        });
                });
            })->get();
        $schedules = [];
        foreach ($shows as $show) {
            $start = Carbon::parse($show->ngay_chieu.' '.$show->thoi_gian_bat_dau, self::TIMEZONE);
            $end = Carbon::parse($show->ngay_chieu.' '.$show->thoi_gian_ket_thuc, self::TIMEZONE);
            if ($end->lte($start)) {
                $end->addDay();
            }
            // A booked show retains its stored times, but a corrected runtime must still reserve
            // the whole screening interval so new shows cannot overlap its actual running time.
            $movie = $movies[$show->id_phim] ?? null;
            $entry = $movie ? ($metadata[$movie->ten_phim] ?? []) : [];
            $runtime = max(1, (int) ($movie?->thoi_luong ?: ($entry['scheduling_runtime_minutes'] ?? 180)));
            $runtimeEnd = $start->copy()->addMinutes($runtime);
            if ($runtimeEnd->gt($end)) {
                $end = $runtimeEnd;
            }
            $schedules[$show->id_phong_chieu][] = [$start, $end];
        }

        return $schedules;
    }

    private function conflicts(array $existing, Carbon $start, Carbon $end): bool
    {
        foreach ($existing as [$otherStart, $otherEnd]) {
            if ($start->lt($otherEnd->copy()->addMinutes(self::TURNOVER_MINUTES))
                && $end->copy()->addMinutes(self::TURNOVER_MINUTES)->gt($otherStart)) {
                return true;
            }
        }

        return false;
    }

    private function schedulingMetadata(): array
    {
        $metadata = [];
        foreach ($this->catalog->movies() as $movie) {
            if (! isset($movie['scheduling_until']) && isset($movie['ngay_phat_hanh'])) {
                $movie['scheduling_until'] = Carbon::parse($movie['ngay_phat_hanh'], self::TIMEZONE)
                    ->addDays(56)->toDateString();
            }
            $metadata[$movie['ten_phim']] = $movie;
        }

        return $metadata;
    }

    private function parseDate(string $value): Carbon
    {
        try {
            $date = Carbon::createFromFormat('!Y-m-d', $value, self::TIMEZONE);
            if ($date !== false && $date->format('Y-m-d') === $value) {
                return $date;
            }
        } catch (Throwable) {
            // Report the same validation message for invalid and overflowing dates.
        }
        throw new InvalidArgumentException('Ngày không hợp lệ. Dùng định dạng YYYY-MM-DD.');
    }
}
