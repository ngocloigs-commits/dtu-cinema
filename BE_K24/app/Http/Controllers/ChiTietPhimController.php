<?php

namespace App\Http\Controllers;

use App\Models\Phim;
use App\Models\SuatChieu;
use Illuminate\Http\Request;

class ChiTietPhimController extends Controller
{
    /**
     * @OA\Post(
     *     path="/client/chi-tiet-phim/get-data",
     *     tags={"Phim"},
     *     summary="Lấy chi tiết phim (client)",
     *     description="Lấy thông tin chi tiết của một phim bao gồm thông tin phim, danh sách suất chiếu đang hoạt động và danh sách phim khác",
     *     security={{"clientBearerAuth": {}}},
     *
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"id"},
     *             @OA\Property(property="id", type="integer", example=1, description="ID của phim cần lấy chi tiết")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Kết quả trả về",
     *         @OA\JsonContent(
     *             oneOf={
     *                 @OA\Schema(
     *                     type="object",
     *                     @OA\Property(property="status", type="boolean", example=true),
     *                     @OA\Property(
     *                         property="data_phim",
     *                         type="object",
     *                         description="Thông tin chi tiết phim",
     *                         @OA\Property(property="id", type="integer", example=1),
     *                         @OA\Property(property="ten_phim", type="string", example="Avatar"),
     *                         @OA\Property(property="dao_dien", type="string", nullable=true, example="James Cameron"),
     *                         @OA\Property(property="dien_vien", type="string", nullable=true, example="Sam Worthington"),
     *                         @OA\Property(property="hinh_anh", type="string", nullable=true, example="https://example.com/image.jpg"),
     *                         @OA\Property(property="quoc_gia", type="string", nullable=true, example="Mỹ"),
     *                         @OA\Property(property="nha_san_xuat", type="string", nullable=true, example="20th Century Studios"),
     *                         @OA\Property(property="trailer", type="string", nullable=true, example="https://youtube.com/watch?v=..."),
     *                         @OA\Property(property="ngay_phat_hanh", type="string", format="date", nullable=true, example="2024-12-20"),
     *                         @OA\Property(property="ngon_ngu", type="string", nullable=true, example="Tiếng Anh"),
     *                         @OA\Property(property="the_loai", type="string", nullable=true, example="Hành động, Khoa học viễn tưởng"),
     *                         @OA\Property(property="thoi_luong", type="integer", nullable=true, example=162),
     *                         @OA\Property(property="noi_dung", type="string", nullable=true, example="Nội dung mô tả phim..."),
     *                         @OA\Property(property="tinh_trang", type="integer", example=2),
     *                         @OA\Property(property="created_at", type="string", format="date-time", nullable=true),
     *                         @OA\Property(property="updated_at", type="string", format="date-time", nullable=true)
     *                     ),
     *                     @OA\Property(
     *                         property="data_suat_chieu",
     *                         type="array",
     *                         description="Danh sách suất chiếu đang hoạt động (tinh_trang = 1) của phim",
     *                         @OA\Items(
     *                             type="object",
     *                             @OA\Property(property="id", type="integer", example=1),
     *                             @OA\Property(property="id_phim", type="integer", example=1),
     *                             @OA\Property(property="id_phong_chieu", type="integer", example=1),
     *                             @OA\Property(property="ngay_chieu", type="string", format="date", example="2025-01-15"),
     *                             @OA\Property(property="thoi_gian_bat_dau", type="string", format="time", example="14:00:00"),
     *                             @OA\Property(property="thoi_gian_ket_thuc", type="string", format="time", example="16:30:00"),
     *                             @OA\Property(property="tinh_trang", type="integer", example=1),
     *                             @OA\Property(property="created_at", type="string", format="date-time", nullable=true),
     *                             @OA\Property(property="updated_at", type="string", format="date-time", nullable=true)
     *                         )
     *                     ),
     *                     @OA\Property(
     *                         property="list_phim_khac",
     *                         type="array",
     *                         description="Danh sách các phim khác (không bao gồm phim hiện tại)",
     *                         @OA\Items(
     *                             type="object",
     *                             @OA\Property(property="id", type="integer", example=2),
     *                             @OA\Property(property="ten_phim", type="string", example="Dune: Part Two"),
     *                             @OA\Property(property="dao_dien", type="string", nullable=true, example="Denis Villeneuve"),
     *                             @OA\Property(property="dien_vien", type="string", nullable=true, example="Timothée Chalamet"),
     *                             @OA\Property(property="hinh_anh", type="string", nullable=true, example="https://example.com/dune.jpg"),
     *                             @OA\Property(property="quoc_gia", type="string", nullable=true, example="Mỹ"),
     *                             @OA\Property(property="nha_san_xuat", type="string", nullable=true, example="Legendary Pictures"),
     *                             @OA\Property(property="trailer", type="string", nullable=true, example="https://youtube.com/watch?v=..."),
     *                             @OA\Property(property="ngay_phat_hanh", type="string", format="date", nullable=true, example="2025-01-10"),
     *                             @OA\Property(property="ngon_ngu", type="string", nullable=true, example="Tiếng Anh"),
     *                             @OA\Property(property="the_loai", type="string", nullable=true, example="Khoa học viễn tưởng"),
     *                             @OA\Property(property="thoi_luong", type="integer", nullable=true, example=155),
     *                             @OA\Property(property="noi_dung", type="string", nullable=true, example="Nội dung mô tả phim..."),
     *                             @OA\Property(property="tinh_trang", type="integer", example=1),
     *                             @OA\Property(property="created_at", type="string", format="date-time", nullable=true),
     *                             @OA\Property(property="updated_at", type="string", format="date-time", nullable=true)
     *                         )
     *                     )
     *                 ),
     *                 @OA\Schema(
     *                     type="object",
     *                     @OA\Property(property="status", type="boolean", example=false),
     *                     @OA\Property(property="message", type="string", example="Không tồn tại phim này!!!")
     *                 )
     *             }
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Lỗi validation"
     *     )
     * )
     */
    public function getDataPhim(Request $request)
    {
        $data_phim = Phim::where('id', $request->id)->first();
        $now = \Carbon\CarbonImmutable::now('Asia/Ho_Chi_Minh');

        $suat_chieu = SuatChieu::where('id_phim', $request->id)
            ->join('phong_chieus', 'phong_chieus.id', 'suat_chieus.id_phong_chieu')
            ->where('suat_chieus.tinh_trang', 1) // nếu cần lọc chỉ suất chiếu đang hoạt động
            ->where(function ($query) use ($now) {
                $query->where('ngay_chieu', '>', $now->toDateString())
                    ->orWhere(function ($today) use ($now) {
                        $today->where('ngay_chieu', $now->toDateString())
                            ->where('thoi_gian_bat_dau', '>', $now->format('H:i:s'));
                    });
            })
            ->orderBy('ngay_chieu')
            ->orderBy('thoi_gian_bat_dau')
            ->select('suat_chieus.*', 'phong_chieus.ten_phong')
            ->get();

        $list_phim_khac = Phim::where('id', '!=', $request->id)->get();

        if ($data_phim) {
            return response()->json([
                'status'            => true,
                'data_phim'         => $data_phim,
                'data_suat_chieu'   => $suat_chieu,
                'list_phim_khac'     => $list_phim_khac
            ]);
        }
        return response()->json([
            'status'     =>  false,
            'message'    =>  "Không tồn tại phim này!!!"
        ]);
    }
}
