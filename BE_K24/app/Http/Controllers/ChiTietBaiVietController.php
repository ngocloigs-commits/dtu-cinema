<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\BaiViet;

class ChiTietBaiVietController extends Controller
{
    /**
     * @OA\Post(
     *     path="/client/chi-tiet-bai-viet/get-data",
     *     tags={"Bài viết"},
     *     summary="Lấy chi tiết bài viết (client)",
     *     description="Lấy thông tin chi tiết của một bài viết theo ID",
     *     security={{"clientBearerAuth": {}}},
     *
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"id"},
     *             @OA\Property(property="id", type="integer", example=1, description="ID của bài viết cần lấy chi tiết")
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
     *                         property="data",
     *                         type="object",
     *                         description="Thông tin chi tiết bài viết",
     *                         @OA\Property(property="id", type="integer", example=1),
     *                         @OA\Property(property="tieu_de", type="string", example="Top 5 bộ phim Việt đáng mong chờ trong năm 2025"),
     *                         @OA\Property(property="mo_ta_ngan", type="string", example="Danh sách những bộ phim Việt hứa hẹn sẽ gây bão phòng vé năm 2025"),
     *                         @OA\Property(property="noi_dung", type="string", example="<p>Nội dung chi tiết bài viết...</p>"),
     *                         @OA\Property(property="hinh_anh", type="string", example="https://example.com/image.jpg"),
     *                         @OA\Property(property="tag", type="string", example="phim-viet,review,2025"),
     *                         @OA\Property(property="tinh_trang", type="integer", example=1),
     *                         @OA\Property(property="created_at", type="string", format="date-time", nullable=true),
     *                         @OA\Property(property="updated_at", type="string", format="date-time", nullable=true)
     *                     )
     *                 ),
     *                 @OA\Schema(
     *                     type="object",
     *                     @OA\Property(property="status", type="boolean", example=false),
     *                     @OA\Property(property="message", type="string", example="Không tồn tại bài viết này!!!")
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
    public function getDataBaiViet(Request $request)
    {
        $data = BaiViet::where('id', $request->id)->first();
        $data_bai_viet_khac = BaiViet::where('id', '!=', $request->id)
            ->where('tinh_trang', 1)
            ->latest('created_at')
            ->latest('id')
            ->get();
        if ($data) {
            return response()->json([
                'status'     =>  true,
                'data'       =>  $data,
                'data_bai_viet_khac' => $data_bai_viet_khac
            ]);
        }
        return response()->json([
            'status'     =>  false,
            'message'    =>  "Không tồn tại bài viết này!!!"
        ]);
    }
}
