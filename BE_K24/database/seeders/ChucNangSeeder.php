<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ChucNangSeeder extends Seeder
{
    public function run(): void
    {
        $chucNang = [
            [
                'id' => 1,
                'ten_chuc_nang' => 'Quản lý phim',
            ],
            [
                'id' => 2,
                'ten_chuc_nang' => 'Quản lý suất chiếu',
            ],
            [
                'id' => 3,
                'ten_chuc_nang' => 'Quản lý nhân viên',
            ],
            [
                'id' => 4,
                'ten_chuc_nang' => 'Quản lý khách hàng',
            ],
            [
                'id' => 5,
                'ten_chuc_nang' => 'Quản lý voucher',
            ],
            [
                'id' => 6,
                'ten_chuc_nang' => 'Quản lý dịch vụ',
            ],
            [
                'id' => 7,
                'ten_chuc_nang' => 'Báo cáo thống kê',
            ],
            [
                'id' => 8,
                'ten_chuc_nang' => 'Quản lý phòng chiếu',
            ],
            [
                'id' => 9,
                'ten_chuc_nang' => 'Quản trị hệ thống Master',
            ],
            [
                'id' => 10,
                'ten_chuc_nang' => 'Quản lý ghế',
            ],
            [
                'id' => 11,
                'ten_chuc_nang' => 'Quản lý vé',
            ],
            [
                'id' => 12,
                'ten_chuc_nang' => 'Quản lý đơn hàng',
            ],
            [
                'id' => 13,
                'ten_chuc_nang' => 'Quản lý bài viết',
            ],
            [
                'id' => 14,
                'ten_chuc_nang' => 'Quản lý bình luận',
            ],
            [
                'id' => 15,
                'ten_chuc_nang' => 'Quản lý slide',
            ],
        ];
        DB::table('chuc_nangs')->truncate();
        DB::table('chuc_nangs')->delete();
        DB::table('chuc_nangs')->insert($chucNang);
    }
}
