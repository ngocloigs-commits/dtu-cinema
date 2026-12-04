<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class CinemaCatalogService
{
    public function movies(): array
    {
        $catalog = json_decode(file_get_contents(database_path('data/movie-catalog-2026-2027.json')), true, 512, JSON_THROW_ON_ERROR);

        return $catalog['movies'];
    }

    public function sync(): array
    {
        // Preserve primary keys referenced by orders, reviews and tickets.
        // https://laravel.com/docs/12.x/queries#update-or-insert
        return DB::transaction(function () {
            $movies = $this->movies();
            if (empty($movies)) {
                throw new InvalidArgumentException('Danh mục phim rỗng; dừng cập nhật.');
            }
            $ids = [];
            $legacyNames = DB::table('phims')->pluck('ten_phim')->all();
            foreach ($movies as $movie) {
                $values = Arr::only($movie, [
                    'ten_phim', 'dao_dien', 'dien_vien', 'hinh_anh', 'quoc_gia', 'nha_san_xuat',
                    'trailer', 'ngay_phat_hanh', 'ngon_ngu', 'the_loai', 'thoi_luong', 'noi_dung',
                ]);
                $values['tinh_trang'] = $this->status($movie);
                $values['hinh_anh'] = $values['hinh_anh'] ?? '';
                if ($values['hinh_anh'] === '') {
                    $values['hinh_anh'] = rtrim(config('app.url'), '/').'/images/movie-poster-pending.svg';
                }
                if (! empty($values['trailer'])) {
                    $values['trailer'] = preg_replace('~^https://www\.youtube\.com/watch\?v=([A-Za-z0-9_-]{11})$~', 'https://www.youtube.com/embed/$1', $values['trailer']);
                }
                $values['updated_at'] = now();
                $id = DB::table('phims')->where('ten_phim', $movie['ten_phim'])->value('id');
                if ($id) {
                    DB::table('phims')->where('id', $id)->update($values);
                } else {
                    $id = DB::table('phims')->insertGetId($values + ['created_at' => now()]);
                }
                $ids[] = (int) $id;
            }
            DB::table('phims')->whereNotIn('id', $ids)->update(['tinh_trang' => 0, 'updated_at' => now()]);
            DB::table('slides')->whereIn('tieu_de', $legacyNames)->update(['tinh_trang' => 0, 'updated_at' => now()]);
            foreach ($movies as $movie) {
                if (! empty($movie['banner_image'])) {
                    DB::table('slides')->updateOrInsert(['tieu_de' => $movie['ten_phim']], [
                        'hinh_anh' => $movie['banner_image'], 'tinh_trang' => $this->status($movie) === 0 ? 0 : 1,
                        'updated_at' => now(),
                    ]);
                }
            }

            return $ids;
        });
    }

    public function syncStatuses(): void
    {
        foreach ($this->movies() as $movie) {
            DB::table('phims')->where('ten_phim', $movie['ten_phim'])
                ->where('tinh_trang', '!=', $this->status($movie))
                ->update(['tinh_trang' => $this->status($movie), 'updated_at' => now()]);
            DB::table('slides')->where('tieu_de', $movie['ten_phim'])
                ->update(['tinh_trang' => $this->status($movie) === 0 ? 0 : 1]);
        }
    }

    private function status(array $movie): int
    {
        $today = CarbonImmutable::today('Asia/Ho_Chi_Minh')->toDateString();
        $lastDay = $movie['scheduling_until'] ?? CarbonImmutable::parse($movie['ngay_phat_hanh'])->addDays(56)->toDateString();

        return $movie['ngay_phat_hanh'] > $today ? 1 : ($lastDay < $today ? 0 : 2);
    }

    public function syncRoomsAndSeats(): void
    {
        if (! DB::table('phong_chieus')->exists()) {
            $dimensions = [[8, 10], [10, 11], [9, 9], [9, 10], [8, 9], [7, 9], [8, 10], [8, 8], [8, 10], [10, 11]];
            foreach ($dimensions as $index => [$width, $height]) {
                DB::table('phong_chieus')->insert([
                    'ten_phong' => 'Phòng '.($index + 1), 'hang_ngang' => $width, 'hang_doc' => $height,
                    'is_active' => 1, 'tinh_trang' => 1, 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }
        foreach (DB::table('phong_chieus')->get() as $room) {
            if ($room->hang_doc < 1 || $room->hang_doc > 26 || $room->hang_ngang < 1) {
                throw new InvalidArgumentException('Kích thước phòng chiếu không hợp lệ: '.$room->id);
            }
            $existing = DB::table('ghes')->where('id_phong_chieu', $room->id)->pluck('ten_ghe')->flip();
            $seats = [];
            for ($row = 0; $row < $room->hang_doc; $row++) {
                $couple = $row === $room->hang_doc - 1;
                $columns = $couple ? max(1, intdiv($room->hang_ngang, 2)) : $room->hang_ngang;
                for ($column = 1; $column <= $columns; $column++) {
                    $name = chr(65 + $row).$column;
                    if ($existing->has($name)) {
                        continue;
                    }
                    $type = $couple ? 'ghe_doi' : ($row >= 5 && $row <= 7 && $column >= 3 && $column <= 7 ? 'ghe_vip' : 'ghe_thuong');
                    $seats[] = [
                        'id_phong_chieu' => $room->id, 'ten_ghe' => $name, 'ma_loai_ghe' => $type,
                        'gia_ghe' => (string) match ($type) {
                            'ghe_doi' => 85000, 'ghe_vip' => 75000, default => 65000
                        },
                        'tinh_trang' => 1, 'created_at' => now(), 'updated_at' => now(),
                    ];
                }
            }
            foreach (array_chunk($seats, 100) as $chunk) {
                DB::table('ghes')->insert($chunk);
            }
        }
    }
}
