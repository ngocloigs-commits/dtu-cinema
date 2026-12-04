<?php

namespace App\Http\Controllers;

use App\Models\BaiViet;
use App\Models\Phim;
use App\Models\Slide;
use Illuminate\Http\Request;

class TrangChuController extends Controller
{
    /**
     * @OA\Get(
     *     path="/client/trang-chu/get-data",
     *     tags={"Trang chủ"},
     *     summary="Lấy dữ liệu trang chủ",
     *     description="Lấy dữ liệu trang chủ bao gồm danh sách phim (sắp xếp theo ngày phát hành), bài viết và slide đang hoạt động",
     *
     *     @OA\Response(
     *         response=200,
     *         description="Thành công",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="boolean", example=true),
     *             @OA\Property(
     *                 property="data_phim",
     *                 type="array",
     *                 description="Danh sách phim sắp xếp theo ngày phát hành (mới nhất trước)",
     *                 @OA\Items(
     *                     type="object",
     *                     @OA\Property(property="id", type="integer", example=1),
     *                     @OA\Property(property="ten_phim", type="string", example="Avatar"),
     *                     @OA\Property(property="dao_dien", type="string", nullable=true, example="James Cameron"),
     *                     @OA\Property(property="dien_vien", type="string", nullable=true, example="Sam Worthington"),
     *                     @OA\Property(property="hinh_anh", type="string", nullable=true, example="https://example.com/image.jpg"),
     *                     @OA\Property(property="quoc_gia", type="string", nullable=true, example="Mỹ"),
     *                     @OA\Property(property="nha_san_xuat", type="string", nullable=true, example="20th Century Studios"),
     *                     @OA\Property(property="trailer", type="string", nullable=true, example="https://youtube.com/watch?v=..."),
     *                     @OA\Property(property="ngay_phat_hanh", type="string", format="date", nullable=true, example="2024-12-20"),
     *                     @OA\Property(property="ngon_ngu", type="string", nullable=true, example="Tiếng Anh"),
     *                     @OA\Property(property="the_loai", type="string", nullable=true, example="Hành động, Khoa học viễn tưởng"),
     *                     @OA\Property(property="thoi_luong", type="integer", nullable=true, example=162),
     *                     @OA\Property(property="noi_dung", type="string", nullable=true, example="Nội dung mô tả phim..."),
     *                     @OA\Property(property="tinh_trang", type="integer", example=1),
     *                     @OA\Property(property="created_at", type="string", format="date-time", nullable=true),
     *                     @OA\Property(property="updated_at", type="string", format="date-time", nullable=true)
     *                 )
     *             ),
     *             @OA\Property(
     *                 property="data_bv",
     *                 type="array",
     *                 description="Danh sách bài viết đang hoạt động",
     *                 @OA\Items(
     *                     type="object",
     *                     @OA\Property(property="id", type="integer", example=1),
     *                     @OA\Property(property="tieu_de", type="string", example="Khuyến mãi mùa hè"),
     *                     @OA\Property(property="mo_ta_ngan", type="string", nullable=true, example="Mô tả ngắn về bài viết..."),
     *                     @OA\Property(property="noi_dung", type="string", nullable=true, example="Nội dung chi tiết bài viết..."),
     *                     @OA\Property(property="hinh_anh", type="string", nullable=true, example="https://example.com/image.jpg"),
     *                     @OA\Property(property="tag", type="string", nullable=true, example="khuyen-mai"),
     *                     @OA\Property(property="tinh_trang", type="integer", example=1),
     *                     @OA\Property(property="created_at", type="string", format="date-time", nullable=true),
     *                     @OA\Property(property="updated_at", type="string", format="date-time", nullable=true)
     *                 )
     *             ),
     *             @OA\Property(
     *                 property="data_slide",
     *                 type="array",
     *                 description="Danh sách slide đang hoạt động",
     *                 @OA\Items(
     *                     type="object",
     *                     @OA\Property(property="id", type="integer", example=1),
     *                     @OA\Property(property="tieu_de", type="string", example="Slide quảng cáo phim mới"),
     *                     @OA\Property(property="hinh_anh", type="string", nullable=true, example="https://example.com/slide.jpg"),
     *                     @OA\Property(property="tinh_trang", type="integer", example=1),
     *                     @OA\Property(property="created_at", type="string", format="date-time", nullable=true),
     *                     @OA\Property(property="updated_at", type="string", format="date-time", nullable=true)
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Lỗi validation"
     *     )
     * )
     */
    public function getData()
    {
        $dataPhim = Phim::orderBy('ngay_phat_hanh', 'desc')->get();
        $dataBaiViet = BaiViet::where('tinh_trang', 1)->get();
        $dataSlide = Slide::where('tinh_trang', 1)->get();

        return response()->json([
            'status' => true,
            'data_phim' => $dataPhim,
            'data_bv' => $dataBaiViet,
            'data_slide' => $dataSlide,
        ]);
    }
}
