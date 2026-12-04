<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class NhanVienSeeder extends Seeder
{
    public function run(): void
    {
        $nhanVien = [
            [
                'email' => 'admin123@gmail.com',
                'ho_va_ten' => 'Admin',
                'password' => '123456',
                'so_dien_thoai' => '0901234567',
                'dia_chi' => '123 Nguyễn Huệ, Q.1, TP.HCM',
                'ngay_sinh' => '1990-01-15',
                'tinh_trang' => 1,
                'id_chuc_vu' => 1,
                'is_master' => 1, // Admin có quyền tất cả áp dụng cho tất cả các chức vụ
            ],
            [
                'email' => 'nhanvien@gmail.com',
                'ho_va_ten' => 'Mai An Tiêm',
                'password' => '123456',
                'so_dien_thoai' => '0901234587',
                'dia_chi' => '123 Nguyễn Huệ, Q.1, TP.HCM',
                'ngay_sinh' => '1990-01-15',
                'tinh_trang' => 1,
                'id_chuc_vu' => 2,
                'is_master' => 0, // Nhân viên không có quyền tất cả
            ],
            [
                'email' => 'thungan@cinema.com',
                'ho_va_ten' => 'Trạng Quỳnh',
                'password' => '123456',
                'so_dien_thoai' => '0909000003',
                'dia_chi' => '789 Trần Hưng Đạo, Q.5, TP.HCM',
                'ngay_sinh' => '1993-06-15',
                'tinh_trang' => 0,
                'id_chuc_vu' => 3,
                'is_master' => 0, // Thủ quỹ không có quyền tất cả
            ],
            [
                'email' => 'soatve@cinema.com',
                'ho_va_ten' => 'Thạch Sanh',
                'password' => '123456',
                'so_dien_thoai' => '0909000004',
                'dia_chi' => '321 Hai Bà Trưng, Q.3, TP.HCM',
                'ngay_sinh' => '1995-09-10',
                'tinh_trang' => 1,
                'id_chuc_vu' => 6,
                'is_master' => 0, // Sở hữu vé không có quyền tất cả
            ],
            [
                'email' => 'bapnuoc@cinema.com',
                'ho_va_ten' => 'Tý Quậy',
                'password' => '123456',
                'so_dien_thoai' => '0909000005',
                'dia_chi' => '654 Nguyễn Trãi, Q.5, TP.HCM',
                'ngay_sinh' => '1998-11-25',
                'tinh_trang' => 1,
                'id_chuc_vu' => 5,
                'is_master' => 0, // Bán nước không có quyền tất cả
            ],
            [
                'email' => 'kythuat@cinema.com',
                'ho_va_ten' => 'Thỏ 7 Màu',
                'password' => '123456',
                'so_dien_thoai' => '0909000005',
                'dia_chi' => '654 Nguyễn Trãi, Q.5, TP.HCM',
                'ngay_sinh' => '1998-11-25',
                'tinh_trang' => 0,
                'id_chuc_vu' => 4,
                'is_master' => 0, // Kỹ thuật viên không có quyền tất cả
            ]
        ];
        DB::table('nhan_viens')->truncate();
        DB::table('nhan_viens')->delete();
        DB::table('nhan_viens')->insert($nhanVien);
    }
}
