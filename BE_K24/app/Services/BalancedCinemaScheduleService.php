<?php

namespace App\Services;

use App\Models\Ve;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

/** Rebuild only unreserved local screenings; bookings and historical snapshots are immutable. */
class BalancedCinemaScheduleService
{
    private const ZONE = 'Asia/Ho_Chi_Minh';
    private const BANDS = [[540, 779], [780, 1079], [1080, 1380]];

    public function generate(string $from, string $to, bool $dryRun = false): array
    {
        if (!app()->environment(['local', 'testing']) || config('database.connections.'.config('database.default').'.driver') !== 'sqlite') {
            throw new RuntimeException('Rebalancing is only available for local/testing SQLite.');
        }
        $first = $this->date($from);
        $last = $this->date($to);
        $now = CarbonImmutable::now(self::ZONE);
        if ($first->lte($now->startOfDay()) || $last->lt($first) || $first->diffInDays($last) > 100) {
            throw new InvalidArgumentException('Chỉ xếp lại các ngày từ ngày mai, tối đa 101 ngày.');
        }
        $metadata = collect((new CinemaCatalogService)->movies())->keyBy('ten_phim');
        DB::beginTransaction();
        try {
            $rooms = DB::table('phong_chieus')->where('is_active', 1)->where('tinh_trang', 1)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            if ($rooms->isEmpty()) throw new RuntimeException('Không có phòng hoạt động.');
            foreach ($rooms as $room) {
                if ($room->hang_doc < 1 || $room->hang_doc > 26 || $room->hang_ngang < 1 || $room->hang_ngang > 100) {
                    throw new RuntimeException('Sơ đồ phòng không hợp lệ: '.$room->id);
                }
            }
            $movies = DB::table('phims')->whereIn('tinh_trang', [1, 2])->whereNotNull('ngay_phat_hanh')
                ->where('ngay_phat_hanh', '<=', $to)->orderBy('id')->get()->keyBy('id');
            if ($movies->isEmpty()) throw new RuntimeException('Không có phim đủ điều kiện.');
            $runtimes = [];
            foreach (DB::table('phims')->get(['id', 'ten_phim', 'thoi_luong']) as $movie) {
                $runtimes[$movie->id] = max(1, (int) ($movie->thoi_luong ?: ($metadata->get($movie->ten_phim)['scheduling_runtime_minutes'] ?? 180)));
            }

            $shows = DB::table('suat_chieus')->whereIn('id_phong_chieu', $rooms->keys())
                ->whereBetween('ngay_chieu', [$first->subDay()->toDateString(), $last->addDay()->toDateString()])
                ->orderBy('id')->lockForUpdate()->get();
            $snapshotIds = $this->snapshotShowIds();
            $protectedIds = DB::table('ves')->whereIn('id_suat_chieu', $shows->pluck('id'))
                ->where(fn ($query) => $query->where('id_don_hang', '!=', 0)->orWhere('tinh_trang', Ve::DA_THANH_TOAN)->orWhere('is_check_in', 1))
                ->lockForUpdate()->pluck('id_suat_chieu')->merge($snapshotIds)->unique()->flip();
            $replaceable = $shows->filter(fn ($show) => $show->ngay_chieu >= $from && $show->ngay_chieu <= $to
                && (int) $show->tinh_trang === 1 && !$protectedIds->has($show->id));
            $replaceableIds = $replaceable->pluck('id')->flip();
            $fixed = $shows->reject(fn ($show) => $replaceableIds->has($show->id));
            $blocks = [];
            foreach ($fixed as $show) {
                if ((int) $show->tinh_trang === 0 && !$protectedIds->has($show->id)) continue;
                [$start, $end] = $this->interval($show, $runtimes[$show->id_phim] ?? 0);
                $blocks[$show->id_phong_chieu][] = [$start, $end, 'fixed:'.$show->id];
            }
            $seatsCreated = $this->fillSeats($rooms, $now);
            $seats = DB::table('ghes')->whereIn('id_phong_chieu', $rooms->keys())->where('tinh_trang', 1)->orderBy('id')->get()
                ->filter(fn ($seat) => $this->validSeat($seat, $rooms[$seat->id_phong_chieu]))->groupBy('id_phong_chieu');
            $roomIds = $seats->keys()->all();
            if (!$roomIds) throw new RuntimeException('Không có ghế hợp lệ.');
            $target = max(1, (int) floor(count($roomIds) * 1.8));
            $lastShown = array_fill_keys($movies->keys()->all(), 0);
            $totals = array_fill_keys($movies->keys()->all(), 0);
            $planned = []; $days = []; $shortfall = [];
            for ($day = $first; $day->lte($last); $day = $day->addDay()) {
                $date = $day->toDateString();
                $eligible = $movies->filter(fn ($movie) => $movie->ngay_phat_hanh <= $date);
                $dailyFixed = $fixed->filter(fn ($show) => $show->ngay_chieu === $date && ((int) $show->tinh_trang !== 0 || $protectedIds->has($show->id)));
                $counts = []; $bands = [];
                foreach ($dailyFixed as $show) {
                    $counts[$show->id_phim] = ($counts[$show->id_phim] ?? 0) + 1;
                    $bands[$show->id_phim][$this->band($show->thoi_gian_bat_dau)] = true;
                }
                $selected = $eligible->filter(fn ($movie) => isset($counts[$movie->id]))->keys()->all();
                $candidates = $eligible->reject(fn ($movie) => in_array($movie->id, $selected, true))->sort(function ($a, $b) use ($lastShown, $totals, $day) {
                    return [$lastShown[$a->id], $totals[$a->id], ($a->id + $day->dayOfYear * 7) % 97]
                        <=> [$lastShown[$b->id], $totals[$b->id], ($b->id + $day->dayOfYear * 7) % 97];
                })->keys()->all();
                $selected = array_merge($selected, array_slice($candidates, 0, max(0, $target-count($selected))));
                $order = $selected;
                usort($order, fn ($a, $b) => [$runtimes[$b], $a] <=> [$runtimes[$a], $b]);
                $dailyPlans = [];
                foreach (self::BANDS as $band => $_) {
                    foreach ($order as $position => $movieId) {
                        if (isset($bands[$movieId][$band]) || ($counts[$movieId] ?? 0) >= 3) continue;
                        $placement = $this->place($movieId, $runtimes[$movieId], $day, $band, $roomIds, $blocks, $band === 2 && $position === 0);
                        if (!$placement) continue;
                        $dailyPlans[] = $placement;
                        $counts[$movieId] = ($counts[$movieId] ?? 0)+1;
                        $bands[$movieId][$band] = true;
                    }
                }
                // Do not leave a newly selected film with just one isolated screening.
                foreach ($selected as $movieId) {
                    if (($counts[$movieId] ?? 0) < 2 && !$dailyFixed->contains('id_phim', $movieId)) {
                        foreach ($dailyPlans as $index => $plan) if ($plan['id_phim'] === $movieId) {
                            $this->removeBlock($blocks, $plan['_key']);
                            unset($dailyPlans[$index]);
                        }
                        unset($counts[$movieId]);
                        $shortfall[] = ['date'=>$date, 'movie_id'=>$movieId, 'reason'=>'Không đủ chỗ cho hai khung giờ khác nhau.'];
                    }
                }
                foreach ($counts as $movieId => $count) {
                    if (isset($lastShown[$movieId])) { $lastShown[$movieId]=$day->getTimestamp(); $totals[$movieId]+=$count; }
                }
                $days[$date] = ['shows'=>array_sum($counts), 'movies'=>count($counts), 'movie_counts'=>$counts];
                array_push($planned, ...array_values($dailyPlans));
            }
            $removedTickets = 0;
            foreach (array_chunk($replaceable->pluck('id')->all(), 300) as $ids) {
                $removedTickets += DB::table('ves')->whereIn('id_suat_chieu', $ids)->where('id_don_hang', 0)
                    ->where('tinh_trang', '!=', Ve::DA_THANH_TOAN)->where('is_check_in', 0)->delete();
                if (DB::table('ves')->whereIn('id_suat_chieu', $ids)->exists()) throw new RuntimeException('Vé đã thay đổi; hủy xếp lại.');
                DB::table('suat_chieus')->whereIn('id', $ids)->delete();
            }
            $createdIds = []; $ticketsCreated = 0;
            foreach ($planned as $plan) {
                unset($plan['_key']);
                $id = DB::table('suat_chieus')->insertGetId($plan+['tinh_trang'=>1, 'created_at'=>$now, 'updated_at'=>$now]);
                $createdIds[] = $id;
                $hour = (int) substr($plan['thoi_gian_bat_dau'], 0, 2);
                $fee = $hour >= 19 ? 10000 : ($hour >= 14 ? 5000 : 0);
                $tickets = [];
                foreach ($seats[$plan['id_phong_chieu']] as $seat) $tickets[] = ['ma_ve'=>'VE'.str_replace('-', '', Str::uuid()->toString()),
                    'gia_ve'=>(int) $seat->gia_ghe+$fee, 'id_don_hang'=>0, 'id_suat_chieu'=>$id, 'ten_ghe'=>$seat->ten_ghe,
                    'ma_loai_ghe'=>$seat->ma_loai_ghe, 'tinh_trang'=>Ve::CHUA_THANH_TOAN, 'is_check_in'=>0, 'created_at'=>$now, 'updated_at'=>$now];
                foreach (array_chunk($tickets, 70) as $chunk) DB::table('ves')->insert($chunk);
                $ticketsCreated += count($tickets);
            }
            $summary = ['from'=>$from, 'to'=>$to, 'dry_run'=>$dryRun, 'eligible_movies'=>$movies->count(), 'active_rooms'=>count($roomIds),
                'seats_created'=>$seatsCreated, 'showtimes_removed'=>$replaceable->count(), 'tickets_removed'=>$removedTickets,
                'showtimes_created'=>count($planned), 'tickets_created'=>$ticketsCreated,
                'protected_show_ids'=>$fixed->filter(fn ($show) => $protectedIds->has($show->id))->pluck('id')->all(),
                'new_show_ids'=>$createdIds, 'daily'=>$days, 'movie_show_counts'=>$totals, 'shortfall'=>$shortfall];
            $dryRun ? DB::rollBack() : DB::commit();
            return $summary;
        } catch (\Throwable $error) {
            DB::rollBack();
            throw $error;
        }
    }

    private function place(int $movieId, int $runtime, CarbonImmutable $day, int $band, array $rooms, array &$blocks, bool $late): ?array
    {
        [$low, $high] = self::BANDS[$band];
        $times = range($low, $high, 15);
        $jitter = (($day->dayOfYear+$movieId)%3)*5;
        $times = array_values(array_unique(array_filter(array_merge([$low], array_map(fn ($time) => $time+$jitter, $times), [$high]), fn ($time) => $time <= $high)));
        sort($times);
        if ($late) $times = array_merge([1380], array_values(array_diff($times, [1380])));
        $offset = ($day->dayOfYear+$movieId)%count($rooms);
        $roomOrder = array_merge(array_slice($rooms, $offset), array_slice($rooms, 0, $offset));
        foreach ($times as $minute) {
            $start = $day->addMinutes($minute); $end = $start->addMinutes($runtime);
            foreach ($roomOrder as $roomId) {
                $fits = true;
                foreach ($blocks[$roomId] ?? [] as [$before, $after]) if ($start->getTimestamp() < $after+900 && $end->getTimestamp()+900 > $before) { $fits=false; break; }
                if (!$fits) continue;
                $key = $day->toDateString().':'.$movieId.':'.$band;
                $blocks[$roomId][] = [$start->getTimestamp(), $end->getTimestamp(), $key];
                return ['id_phim'=>$movieId, 'id_phong_chieu'=>$roomId, 'ngay_chieu'=>$day->toDateString(),
                    'thoi_gian_bat_dau'=>$start->format('H:i:s'), 'thoi_gian_ket_thuc'=>$end->format('H:i:s'), '_key'=>$key];
            }
        }
        return null;
    }

    private function removeBlock(array &$blocks, string $key): void
    {
        foreach ($blocks as &$roomBlocks) $roomBlocks = array_values(array_filter($roomBlocks, fn ($block) => $block[2] !== $key));
    }

    private function snapshotShowIds(): array
    {
        $ids = [];
        foreach (DB::table('don_hangs')->whereNotNull('du_lieu_ve_huy')->select('du_lieu_ve_huy')->cursor() as $order) {
            $snapshot = json_decode($order->du_lieu_ve_huy, true, 512, JSON_THROW_ON_ERROR);
            foreach ($snapshot ?? [] as $ticket) if (is_array($ticket) && isset($ticket['id_suat_chieu'])) $ids[] = (int) $ticket['id_suat_chieu'];
        }
        return array_values(array_unique($ids));
    }

    private function interval(object $show, int $runtime): array
    {
        $start = CarbonImmutable::parse($show->ngay_chieu.' '.$show->thoi_gian_bat_dau, self::ZONE);
        $end = CarbonImmutable::parse($show->ngay_chieu.' '.$show->thoi_gian_ket_thuc, self::ZONE);
        if ($end->lte($start)) $end=$end->addDay();
        return [$start->getTimestamp(), max($end->getTimestamp(), $start->addMinutes($runtime)->getTimestamp())];
    }

    private function band(string $time): int { return $time < '13:00:00' ? 0 : ($time < '18:00:00' ? 1 : 2); }

    private function fillSeats($rooms, CarbonImmutable $now): int
    {
        $created = 0;
        foreach ($rooms as $room) {
            $existing = DB::table('ghes')->where('id_phong_chieu', $room->id)->pluck('ten_ghe')->all();
            for ($row=0; $row<$room->hang_doc; $row++) {
                $couple=$row===$room->hang_doc-1; $columns=$couple ? max(1,intdiv($room->hang_ngang,2)) : $room->hang_ngang;
                for ($column=1; $column<=$columns; $column++) {
                    $name=chr(65+$row).$column;
                    if (in_array($name,$existing,true)) continue;
                    $type=$couple?'ghe_doi':($row>=5&&$row<=7&&$column>=3&&$column<=7?'ghe_vip':'ghe_thuong');
                    DB::table('ghes')->insert(['id_phong_chieu'=>$room->id,'ten_ghe'=>$name,'ma_loai_ghe'=>$type,
                        'gia_ghe'=>$type==='ghe_doi'?85000:($type==='ghe_vip'?75000:65000),'tinh_trang'=>1,'created_at'=>$now,'updated_at'=>$now]);
                    $created++;
                }
            }
        }
        return $created;
    }

    private function validSeat(object $seat, object $room): bool
    {
        if (!preg_match('/^([A-Z])([1-9][0-9]*)$/',$seat->ten_ghe,$match) || !is_numeric($seat->gia_ghe) || (float)$seat->gia_ghe<0
            || !in_array($seat->ma_loai_ghe,CinemaChatParser::SEAT_TYPES,true)) return false;
        $row=ord($match[1])-65;
        $columns=$row===$room->hang_doc-1?max(1,intdiv($room->hang_ngang,2)):$room->hang_ngang;
        return $row<$room->hang_doc && (int)$match[2]<=$columns;
    }

    private function date(string $value): CarbonImmutable
    {
        try {
            $date=CarbonImmutable::createFromFormat('!Y-m-d',$value,self::ZONE);
            if ($date && $date->format('Y-m-d')===$value) return $date;
        } catch (\Throwable) {}
        throw new InvalidArgumentException('Ngày phải có định dạng YYYY-MM-DD.');
    }
}
