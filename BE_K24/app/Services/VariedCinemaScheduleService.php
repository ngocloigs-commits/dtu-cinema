<?php

namespace App\Services;

use App\Models\Ve;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Throwable;

/** Additive local/demo scheduling. Existing films, shows, seats and tickets are never rewritten. */
class VariedCinemaScheduleService
{
    private const ZONE = 'Asia/Ho_Chi_Minh';
    private const TURNOVER = 15;
    private const OPEN = 9 * 60;
    private const LAST_START = 23 * 60;

    public function generate(string $from, string $to, bool $dryRun = false): array
    {
        $first = $this->date($from);
        $last = $this->date($to);
        if ($last->lt($first) || $first->diffInDays($last) > 100) {
            throw new InvalidArgumentException('Chọn khoảng ngày tăng dần, tối đa 101 ngày.');
        }
        $now = CarbonImmutable::now(self::ZONE);
        $metadata = collect((new CinemaCatalogService)->movies())->keyBy('ten_phim');
        $movies = DB::table('phims')->whereIn('tinh_trang', [1, 2])->orderBy('id')->get()
            ->filter(fn ($movie) => $movie->ngay_phat_hanh && $movie->ngay_phat_hanh <= $to)
            ->keyBy('id');
        $rooms = DB::table('phong_chieus')->where('is_active', 1)->where('tinh_trang', 1)->orderBy('id')->get()->keyBy('id');
        if ($rooms->isEmpty() || $movies->isEmpty()) throw new InvalidArgumentException('Không có phòng hoặc phim đủ điều kiện.');
        foreach ($rooms as $room) {
            if ($room->hang_doc < 1 || $room->hang_doc > 26 || $room->hang_ngang < 1 || $room->hang_ngang > 100) {
                throw new InvalidArgumentException('Sơ đồ phòng không hợp lệ: '.$room->id);
            }
        }
        $runtimes = [];
        $provisional = [];
        foreach ($movies as $movie) {
            $runtimes[$movie->id] = max(1, (int) ($movie->thoi_luong ?: ($metadata->get($movie->ten_phim)['scheduling_runtime_minutes'] ?? 180)));
            if (!$movie->thoi_luong) $provisional[] = $movie->id;
        }
        DB::beginTransaction();
        try {
            DB::table('phong_chieus')->whereIn('id', $rooms->keys())->orderBy('id')->lockForUpdate()->get();
            $seatsCreated = $this->fillSeats($rooms);
            $seats = DB::table('ghes')->whereIn('id_phong_chieu', $rooms->keys())->where('tinh_trang', 1)->orderBy('id')->get()
                ->filter(fn ($seat) => $this->validSeat($seat, $rooms[$seat->id_phong_chieu]))->groupBy('id_phong_chieu');
            $existing = DB::table('suat_chieus')->whereIn('id_phong_chieu', $rooms->keys())
                ->whereBetween('ngay_chieu', [$first->subDay()->toDateString(), $last->addDay()->toDateString()])
                ->where(function ($query) {
                    $query->where('tinh_trang', '!=', 0)->orWhereExists(function ($tickets) {
                        $tickets->selectRaw('1')->from('ves')->whereColumn('ves.id_suat_chieu', 'suat_chieus.id')
                            ->where(function ($protected) {
                                $protected->where('id_don_hang', '!=', 0)->orWhere('tinh_trang', 2)->orWhere('is_check_in', 1);
                            });
                    });
                })->orderBy('ngay_chieu')->orderBy('thoi_gian_bat_dau')->lockForUpdate()->get();
            $blocks = []; $counts = array_fill_keys($movies->keys()->all(), 0); $daily = [];
            foreach ($existing as $show) {
                $start = CarbonImmutable::parse($show->ngay_chieu.' '.$show->thoi_gian_bat_dau, self::ZONE);
                $end = CarbonImmutable::parse($show->ngay_chieu.' '.$show->thoi_gian_ket_thuc, self::ZONE);
                if ($end->lte($start)) $end = $end->addDay();
                $runtimeEnd = $start->addMinutes($runtimes[$show->id_phim] ?? 0);
                if ($runtimeEnd->gt($end)) $end = $runtimeEnd;
                $blocks[$show->id_phong_chieu][] = [$start->getTimestamp(), $end->getTimestamp()];
                if (isset($counts[$show->id_phim]) && $start->gt($now) && $show->ngay_chieu >= $from && $show->ngay_chieu <= $to) {
                    $counts[$show->id_phim]++;
                    $daily[$show->ngay_chieu][$show->id_phim] = ($daily[$show->ngay_chieu][$show->id_phim] ?? 0) + 1;
                }
            }
            $planned = [];
            $append = function ($movie, $room, CarbonImmutable $start) use (&$planned, &$blocks, &$counts, &$daily, $runtimes) {
                $end = $start->addMinutes($runtimes[$movie->id]);
                $planned[] = ['id_phim'=>$movie->id, 'id_phong_chieu'=>$room->id, 'ngay_chieu'=>$start->toDateString(),
                    'thoi_gian_bat_dau'=>$start->format('H:i:s'), 'thoi_gian_ket_thuc'=>$end->format('H:i:s')];
                $blocks[$room->id][] = [$start->getTimestamp(), $end->getTimestamp()];
                $counts[$movie->id]++;
                $daily[$start->toDateString()][$movie->id] = ($daily[$start->toDateString()][$movie->id] ?? 0) + 1;
            };
            // Give films with no future screening their first opportunity before filling extra slots.
            $uncovered = $movies->filter(fn ($movie) => $counts[$movie->id] === 0)->sortByDesc('ngay_phat_hanh');
            foreach ($uncovered as $movie) {
                $placed = false;
                for ($day = $first; $day->lte($last) && !$placed; $day = $day->addDay()) {
                    if ($movie->ngay_phat_hanh > $day->toDateString()) continue;
                    for ($minute = self::OPEN; $minute <= self::LAST_START && !$placed; $minute += 15) {
                        $start = $day->addMinutes($minute);
                        if ($start->lte($now)) continue;
                        foreach ($this->rotate($rooms->values()->all(), $day->dayOfYear + $movie->id) as $room) {
                            if (!isset($seats[$room->id]) || !$this->fits($blocks[$room->id] ?? [], $start, $runtimes[$movie->id])) continue;
                            $append($movie, $room, $start); $placed = true; break;
                        }
                    }
                }
            }
            for ($day = $first; $day->lte($last); $day = $day->addDay()) {
                $eligible = $movies->filter(fn ($movie) => $movie->ngay_phat_hanh <= $day->toDateString());
                $lateStart = $day->addMinutes(self::LAST_START);
                foreach ($this->rotate($rooms->values()->all(), $day->dayOfYear) as $room) {
                    if ($lateStart->lte($now) || !isset($seats[$room->id])) continue;
                    foreach ($eligible->sortBy(fn ($movie) => $counts[$movie->id]) as $movie) {
                        if (!$this->fits($blocks[$room->id] ?? [], $lateStart, $runtimes[$movie->id])) continue;
                        $append($movie, $room, $lateStart); break 2;
                    }
                }
                // Change the minute offset by day/room; 09:00 and 23:00 remain boundary candidates.
                foreach ($this->rotate($rooms->values()->all(), $day->dayOfYear) as $room) {
                    if (!isset($seats[$room->id])) continue;
                    $offset = (($day->dayOfYear + $room->id) % 3) * 5;
                    $times = array_unique(array_merge([self::OPEN], range(self::OPEN + $offset, self::LAST_START, 15), [self::LAST_START]));
                    sort($times);
                    foreach ($times as $minute) {
                        $start = $day->addMinutes($minute);
                        if ($start->lte($now)) continue;
                        $ordered = $eligible->sort(function ($a, $b) use ($counts, $daily, $day, $room) {
                            return [$counts[$a->id], $daily[$day->toDateString()][$a->id] ?? 0, ($a->id + $day->dayOfYear + $room->id) % 97]
                                <=> [$counts[$b->id], $daily[$day->toDateString()][$b->id] ?? 0, ($b->id + $day->dayOfYear + $room->id) % 97];
                        });
                        foreach ($ordered as $movie) {
                            if (!$this->fits($blocks[$room->id] ?? [], $start, $runtimes[$movie->id])) continue;
                            $append($movie, $room, $start); break;
                        }
                    }
                }
            }
            $ticketsCreated = 0; $ids = [];
            foreach ($planned as $row) {
                $id = DB::table('suat_chieus')->insertGetId($row + ['tinh_trang'=>1, 'created_at'=>$now, 'updated_at'=>$now]);
                $ids[] = $id;
                $tickets = [];
                $hour = (int) substr($row['thoi_gian_bat_dau'], 0, 2);
                $fee = $hour >= 19 ? 10000 : ($hour >= 14 ? 5000 : 0);
                foreach ($seats[$row['id_phong_chieu']] as $seat) {
                    $tickets[] = ['ma_ve'=>'VE'.str_replace('-', '', Str::uuid()->toString()), 'gia_ve'=>(int)$seat->gia_ghe+$fee,
                        'id_don_hang'=>0, 'id_suat_chieu'=>$id, 'ten_ghe'=>$seat->ten_ghe, 'ma_loai_ghe'=>$seat->ma_loai_ghe,
                        'tinh_trang'=>Ve::CHUA_THANH_TOAN, 'is_check_in'=>0, 'created_at'=>$now, 'updated_at'=>$now];
                }
                foreach (array_chunk($tickets, 70) as $chunk) DB::table('ves')->insert($chunk);
                $ticketsCreated += count($tickets);
            }
            $summary = ['from'=>$from,'to'=>$to,'dry_run'=>$dryRun,'eligible_movies'=>$movies->count(),'active_rooms'=>$seats->count(),
                'seats_created'=>$seatsCreated,'showtimes_created'=>count($planned),'tickets_created'=>$ticketsCreated,
                'uncovered_movies'=>$movies->filter(fn($movie)=>$counts[$movie->id]===0)->pluck('ten_phim')->values()->all(),
                'provisional_runtime_movie_ids'=>$provisional,'new_show_ids'=>$ids];
            $dryRun ? DB::rollBack() : DB::commit();
            return $summary;
        } catch (Throwable $error) {
            DB::rollBack(); throw $error;
        }
    }

    private function fillSeats($rooms): int
    {
        $count = 0;
        foreach ($rooms as $room) {
            $existing = DB::table('ghes')->where('id_phong_chieu',$room->id)->pluck('ten_ghe')->all();
            for ($row=0;$row<$room->hang_doc;$row++) {
                $couple = $row===$room->hang_doc-1;
                $columns = $couple ? max(1,intdiv($room->hang_ngang,2)) : $room->hang_ngang;
                for($column=1;$column<=$columns;$column++) {
                    $name=chr(65+$row).$column;
                    if(in_array($name,$existing,true))continue;
                    $type=$couple?'ghe_doi':($row>=5&&$row<=7&&$column>=3&&$column<=7?'ghe_vip':'ghe_thuong');
                    DB::table('ghes')->insert(['ten_ghe'=>$name,'gia_ghe'=>$type==='ghe_doi'?85000:($type==='ghe_vip'?75000:65000),
                        'ma_loai_ghe'=>$type,'id_phong_chieu'=>$room->id,'tinh_trang'=>1,'created_at'=>now(),'updated_at'=>now()]);
                    $count++;
                }
            }
        }
        return $count;
    }

    private function validSeat($seat, $room): bool
    {
        if (!preg_match('/^([A-Z])([1-9][0-9]*)$/',$seat->ten_ghe,$match) || !is_numeric($seat->gia_ghe) || (float)$seat->gia_ghe<0
            || !in_array($seat->ma_loai_ghe,CinemaChatParser::SEAT_TYPES,true)) return false;
        $row=ord($match[1])-65;
        $columns=$row===$room->hang_doc-1?max(1,intdiv($room->hang_ngang,2)):$room->hang_ngang;
        return $row<$room->hang_doc && (int)$match[2]<=$columns;
    }

    private function fits(array $blocks, CarbonImmutable $start, int $runtime): bool
    {
        $s=$start->getTimestamp(); $e=$start->addMinutes($runtime)->getTimestamp();
        foreach($blocks as [$before,$after]) if($s<$after+self::TURNOVER*60 && $e+self::TURNOVER*60>$before)return false;
        return true;
    }

    private function rotate(array $items, int $offset): array
    {
        $offset%=count($items);
        return array_merge(array_slice($items,$offset),array_slice($items,0,$offset));
    }

    private function date(string $value): CarbonImmutable
    {
        try {
            $date=CarbonImmutable::createFromFormat('!Y-m-d',$value,self::ZONE);
            if($date && $date->format('Y-m-d')===$value)return $date;
        } catch(Throwable) {}
        throw new InvalidArgumentException('Ngày phải có định dạng YYYY-MM-DD.');
    }
}
