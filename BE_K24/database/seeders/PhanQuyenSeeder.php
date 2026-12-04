<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PhanQuyenSeeder extends Seeder
{
    public function run(): void
    {
        $phanQuyen = [
            // Admin (ID=1) có tất cả quyền
            [
                'id_chuc_vu' => 1,
                'id_chuc_nang' => 1, // Quản lý phim
            ],
            [
                'id_chuc_vu' => 1,
                'id_chuc_nang' => 2, // Quản lý suất chiếu
            ],
            [
                'id_chuc_vu' => 1,
                'id_chuc_nang' => 3, // Quản lý nhân viên
            ],
            [
                'id_chuc_vu' => 1,
                'id_chuc_nang' => 4, // Quản lý khách hàng
            ],
            [
                'id_chuc_vu' => 1,
                'id_chuc_nang' => 5, // Quản lý voucher
            ],
            [
                'id_chuc_vu' => 1,
                'id_chuc_nang' => 6, // Quản lý dịch vụ
            ],
            [
                'id_chuc_vu' => 1,
                'id_chuc_nang' => 7, // Báo cáo thống kê
            ],
            [
                'id_chuc_vu' => 1,
                'id_chuc_nang' => 8, // Quản lý phòng chiếu
            ],
            [
                'id_chuc_vu' => 1,
                'id_chuc_nang' => 9, // Quản trị hệ thống Master
            ],
            [
                'id_chuc_vu' => 1,
                'id_chuc_nang' => 10, // Quản lý ghế
            ],
            [
                'id_chuc_vu' => 1,
                'id_chuc_nang' => 11, // Quản lý vé
            ],
            [
                'id_chuc_vu' => 1,
                'id_chuc_nang' => 12, // Quản lý đơn hàng
            ],
            [
                'id_chuc_vu' => 1,
                'id_chuc_nang' => 13, // Quản lý bài viết
            ],
            [
                'id_chuc_vu' => 1,
                'id_chuc_nang' => 14, // Quản lý bình luận
            ],
            [
                'id_chuc_vu' => 1,
                'id_chuc_nang' => 15, // Quản lý slide
            ],

            // Quản lý (ID=2) có quyền xem và quản lý
            [
                'id_chuc_vu' => 2,
                'id_chuc_nang' => 1, // Quản lý phim
            ],
            [
                'id_chuc_vu' => 2,
                'id_chuc_nang' => 2, // Quản lý suất chiếu
            ],
            [
                'id_chuc_vu' => 2,
                'id_chuc_nang' => 3, // Quản lý nhân viên
            ],
            [
                'id_chuc_vu' => 2,
                'id_chuc_nang' => 4, // Quản lý khách hàng
            ],
            [
                'id_chuc_vu' => 2,
                'id_chuc_nang' => 5, // Quản lý voucher
            ],
            [
                'id_chuc_vu' => 2,
                'id_chuc_nang' => 6, // Quản lý dịch vụ
            ],
            [
                'id_chuc_vu' => 2,
                'id_chuc_nang' => 7, // Báo cáo thống kê
            ],
            [
                'id_chuc_vu' => 2,
                'id_chuc_nang' => 8, // Quản lý phòng chiếu
            ],
            [
                'id_chuc_vu' => 2,
                'id_chuc_nang' => 10, // Quản lý ghế
            ],
            [
                'id_chuc_vu' => 2,
                'id_chuc_nang' => 11, // Quản lý vé
            ],
            [
                'id_chuc_vu' => 2,
                'id_chuc_nang' => 12, // Quản lý đơn hàng
            ],
            [
                'id_chuc_vu' => 2,
                'id_chuc_nang' => 13, // Quản lý bài viết
            ],
            [
                'id_chuc_vu' => 2,
                'id_chuc_nang' => 14, // Quản lý bình luận
            ],
            [
                'id_chuc_vu' => 2,
                'id_chuc_nang' => 15, // Quản lý slide
            ],

            // Nhân viên bán vé (ID=3) có quyền xem và bán vé
            [
                'id_chuc_vu' => 3,
                'id_chuc_nang' => 1, // Xem phim
            ],
            [
                'id_chuc_vu' => 3,
                'id_chuc_nang' => 2, // Xem suất chiếu
            ],
            [
                'id_chuc_vu' => 3,
                'id_chuc_nang' => 4, // Xem khách hàng
            ],
            [
                'id_chuc_vu' => 3,
                'id_chuc_nang' => 5, // Xem voucher
            ],
            [
                'id_chuc_vu' => 3,
                'id_chuc_nang' => 11, // Quản lý vé
            ],
            [
                'id_chuc_vu' => 3,
                'id_chuc_nang' => 12, // Quản lý đơn hàng
            ],

            // Nhân viên kỹ thuật (ID=4) có quyền xem phim và suất chiếu
            [
                'id_chuc_vu' => 4,
                'id_chuc_nang' => 1, // Xem phim
            ],
            [
                'id_chuc_vu' => 4,
                'id_chuc_nang' => 2, // Xem suất chiếu
            ],
            [
                'id_chuc_vu' => 4,
                'id_chuc_nang' => 8, // Quản lý phòng chiếu
            ],
            [
                'id_chuc_vu' => 4,
                'id_chuc_nang' => 10, // Quản lý ghế
            ],

            // Nhân viên bán đồ ăn (ID=5) có quyền quản lý dịch vụ
            [
                'id_chuc_vu' => 5,
                'id_chuc_nang' => 6, // Quản lý dịch vụ
            ],

            // Nhân viên soát vé (ID=6) có quyền soát vé
            [
                'id_chuc_vu' => 6,
                'id_chuc_nang' => 11, // Quản lý vé
            ],
        ];
        DB::table('phan_quyens')->truncate();
        DB::table('phan_quyens')->delete();
        DB::table('phan_quyens')->insert($phanQuyen);
    }
}
