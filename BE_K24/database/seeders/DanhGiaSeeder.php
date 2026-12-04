<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DanhGiaSeeder extends Seeder
{
    public function run(): void
    {
        $customers = DB::table('khach_hangs')
            ->where('is_active', 1)
            ->select('id')
            ->limit(12)
            ->pluck('id')
            ->values();

        $movies = DB::table('phims')
            ->select('id')
            ->orderBy('id')
            ->pluck('id')
            ->values();

        if ($customers->isEmpty() || $movies->isEmpty()) {
            return;
        }

        $reviewTemplates = [
            ['so_sao' => 5, 'noi_dung' => 'Phim có nhịp kể cuốn, hình ảnh đẹp và âm thanh rạp rất đã. Mình sẽ giới thiệu cho bạn bè đi xem.'],
            ['so_sao' => 4, 'noi_dung' => 'Nội dung ổn, diễn viên diễn tự nhiên. Một vài đoạn hơi chậm nhưng tổng thể đáng tiền vé.'],
            ['so_sao' => 4, 'noi_dung' => 'Trải nghiệm xem tại rạp tốt, màu phim và nhạc nền tạo cảm xúc. Phù hợp để xem cuối tuần.'],
            ['so_sao' => 5, 'noi_dung' => 'Câu chuyện dễ theo dõi, có nhiều cảnh gây ấn tượng. Phần kết làm mình khá hài lòng.'],
            ['so_sao' => 3, 'noi_dung' => 'Phim giải trí được, nhưng kịch bản vẫn còn vài chỗ dễ đoán. Đi cùng nhóm bạn thì vẫn vui.'],
        ];

        $rows = [];
        $now = now();

        foreach ($movies as $movieIndex => $movieId) {
            for ($i = 0; $i < 4; $i++) {
                $template = $reviewTemplates[($movieIndex + $i) % count($reviewTemplates)];
                $rows[] = [
                    'id_khach_hang' => $customers[($movieIndex + $i) % $customers->count()],
                    'id_phim' => $movieId,
                    'id_ve' => 0,
                    'so_sao' => $template['so_sao'],
                    'noi_dung' => $template['noi_dung'],
                    'tinh_trang' => 1,
                    'created_at' => $now->copy()->subDays(($movieIndex % 9) + $i)->subHours($i + 1),
                    'updated_at' => $now,
                ];
            }
        }

        DB::table('danh_gias')->truncate();
        DB::table('danh_gias')->insert($rows);
    }
}
