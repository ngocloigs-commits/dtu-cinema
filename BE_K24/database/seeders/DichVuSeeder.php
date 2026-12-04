<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DichVuSeeder extends Seeder
{
    public function run(): void
    {
        $dichVu = [
            [
                'ten_dich_vu' => 'Bắp Rang Bơ Lớn',
                'mo_ta' => 'Bắp rang bơ phần lớn, phù hợp một người xem phim trong suất chiếu dài.',
                'hinh_anh' => 'https://afamilycdn.com/Images/Uploaded/Share/2010/06/07/baprrang.jpg',
                'gia' => 65000,
                'tinh_trang' => 1,
            ],
            [
                'ten_dich_vu' => 'Nước Ngọt Coca-Cola',
                'mo_ta' => 'Ly nước ngọt lạnh dùng kèm bắp rang hoặc snack.',
                'hinh_anh' => 'https://iguov8nhvyobj.vcdn.cloud/media/wysiwyg/2020/072020/KICHI_VOUCHER_350x495.jpg',
                'gia' => 39000,
                'tinh_trang' => 1,
            ],
            [
                'ten_dich_vu' => 'My Combo',
                'mo_ta' => 'Combo 1 bắp lớn và 1 nước ngọt, mức giá phổ biến tại các cụm rạp lớn.',
                'hinh_anh' => 'https://statics.vincom.com.vn/xu-huong/anh_thumbnail/MicrosoftTeams-image-(13)-1696745006.png',
                'gia' => 95000,
                'tinh_trang' => 1,
            ],
            [
                'ten_dich_vu' => 'CGV Combo',
                'mo_ta' => 'Combo 1 bắp lớn và 2 nước ngọt dành cho hai người.',
                'hinh_anh' => 'https://danang.plus/wp-content/uploads/2022/10/gia-bap-nuoc-cgv-vincom-da-nang-4.jpg',
                'gia' => 125000,
                'tinh_trang' => 1,
            ],
            [
                'ten_dich_vu' => 'Nước Suối Aquafina',
                'mo_ta' => 'Chai nước suối 500ml, lựa chọn nhẹ và tiện khi xem phim.',
                'hinh_anh' => 'https://sonhawater.com/wp-content/uploads/2019/10/aquafina-355ml-new-2023.jpg',
                'gia' => 25000,
                'tinh_trang' => 1,
            ],
            [
                'ten_dich_vu' => 'Khoai Tây Chiên',
                'mo_ta' => 'Khoai tây chiên nóng dùng kèm tương cà hoặc tương ớt.',
                'hinh_anh' => 'https://iguov8nhvyobj.vcdn.cloud/media/wysiwyg/Newsoffer2/Dec2017/350x495_1.jpg',
                'gia' => 49000,
                'tinh_trang' => 1,
            ],
            [
                'ten_dich_vu' => 'Snack',
                'mo_ta' => 'Các loại snack đóng gói bán tại quầy thức ăn rạp phim.',
                'hinh_anh' => 'https://iguov8nhvyobj.vcdn.cloud/media/wysiwyg/2020/072020/KICHI_VOUCHER_350x495.jpg',
                'gia' => 35000,
                'tinh_trang' => 1,
            ],
            [
                'ten_dich_vu' => 'Combo Gia Đình',
                'mo_ta' => 'Combo 2 bắp lớn và 4 nước ngọt cho nhóm gia đình hoặc nhóm bạn.',
                'hinh_anh' => 'https://statics.vincom.com.vn/xu-huong/anh_thumbnail/MicrosoftTeams-image-(13)-1696745006.png',
                'gia' => 185000,
                'tinh_trang' => 1,
            ],
        ];

        DB::table('dich_vus')->truncate();
        DB::table('dich_vus')->insert($dichVu);
    }
}
