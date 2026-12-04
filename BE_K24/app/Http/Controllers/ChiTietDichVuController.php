<?php

namespace App\Http\Controllers;

use App\Models\ChiTietDichVu;
use App\Models\DonHang;
use App\Models\PhanQuyen;
use App\Models\Ve;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class ChiTietDichVuController extends BaseController
{
    /**
     * @OA\Get(
     *     path="/admin/don-hang/chi-tiet-dich-vu/{id}",
     *     tags={"Đơn hàng"},
     *     summary="Lấy chi tiết đơn hàng (dịch vụ và vé)",
     *     description="Lấy thông tin chi tiết của đơn hàng bao gồm danh sách dịch vụ và vé đã đặt",
     *     security={{"adminBearerAuth": {}}},
     *
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="ID của đơn hàng cần lấy chi tiết",
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *
     *     @OA\Response(
     *         response=200,
     *         description="Thành công",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Lấy chi tiết đơn hàng thành công"),
     *             @OA\Property(
     *                 property="data_dich_vu",
     *                 type="array",
     *                 description="Danh sách chi tiết dịch vụ của đơn hàng",
     *                 @OA\Items(
     *                     @OA\Property(property="id", type="integer", example=1),
     *                     @OA\Property(property="id_don_hang", type="integer", example=1),
     *                     @OA\Property(property="id_dich_vu", type="integer", example=1),
     *                     @OA\Property(property="don_gia", type="number", example=50000),
     *                     @OA\Property(property="ghi_chu", type="string", nullable=true, example=""),
     *                     @OA\Property(property="ten_dich_vu", type="string", example="Bắp rang bơ"),
     *                     @OA\Property(property="gia", type="number", example=50000),
     *                     @OA\Property(property="created_at", type="string", format="date-time", nullable=true),
     *                     @OA\Property(property="updated_at", type="string", format="date-time", nullable=true)
     *                 )
     *             ),
     *             @OA\Property(
     *                 property="data_ve",
     *                 type="array",
     *                 description="Danh sách vé của đơn hàng",
     *                 @OA\Items(
     *                     @OA\Property(property="ten_ghe", type="string", example="A1"),
     *                     @OA\Property(property="gia_ve", type="number", example=100000),
     *                     @OA\Property(property="ten_phim", type="string", example="Avengers: Endgame"),
     *                     @OA\Property(property="thoi_gian_bat_dau", type="string", format="time", example="14:00:00"),
     *                     @OA\Property(property="ngay_chieu", type="string", format="date", example="2024-01-15")
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Lỗi validation hoặc ID đơn hàng không hợp lệ",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="ID đơn hàng không hợp lệ. ID phải là số nguyên."),
     *             @OA\Property(property="data_dich_vu", type="array", @OA\Items()),
     *             @OA\Property(property="data_ve", type="array", @OA\Items())
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Chưa đăng nhập hoặc token không hợp lệ",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Bạn cần đăng nhập để thực hiện chức năng này")
     *         )
     *     ),
     *     @OA\Response(
     *         response=403,
     *         description="Không có quyền thực hiện chức năng này",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="integer", example=0),
     *             @OA\Property(property="message", type="string", example="Bạn không có quyền thực hiện chức năng này!")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Đơn hàng không tồn tại",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Đơn hàng không tồn tại"),
     *             @OA\Property(property="data_dich_vu", type="array", @OA\Items()),
     *             @OA\Property(property="data_ve", type="array", @OA\Items())
     *         )
     *     )
     * )
     */
    public function getDataChiTietDichVu($id = null)
    {
        $id = (int) (request()->route('id') ?? $id);

        $user = Auth::guard('sanctum')->user();
        if ($user->is_master != 1) {
            $id_chuc_nang = 12;
            $id_chuc_vu   = $user->id_chuc_vu;
            $check        = PhanQuyen::where('id_chuc_vu', $id_chuc_vu)->where('id_chuc_nang', $id_chuc_nang)->first();
            if (!$check) {
                return response()->json([
                    'status'    =>  0,
                    'message'   =>  'Bạn không có quyền thực hiện chức năng này!'
                ]);
            }
        }
        if (!is_numeric($id) || (int)$id != $id) {
            return response()->json([
                'status' => false,
                'message' => 'ID đơn hàng không hợp lệ',
                'data_dich_vu' => [],
                'data_ve' => []
            ]);
        }

        $id = (int)$id;
        $donHangById = DonHang::find($id);
        if (!$donHangById) {
            return response()->json([
                'status' => false,
                'message' => 'Đơn hàng không tồn tại',
                'data_dich_vu' => [],
                'data_ve' => []
            ]);
        }



        $data_dich_vu = ChiTietDichVu::where('chi_tiet_dich_vus.id_don_hang', $id)
            ->join('dich_vus', 'dich_vus.id', 'chi_tiet_dich_vus.id_dich_vu')
            ->select('chi_tiet_dich_vus.*', 'dich_vus.ten_dich_vu', 'dich_vus.gia')
            ->get()
            ->map(function ($item) {
                $item->trang_thai_chuan_bi_label = $this->labelTrangThaiDichVu((int) ($item->trang_thai_chuan_bi ?? 0));
                return $item;
            });

        $data_ve = Ve::where('ves.id_don_hang', $id)
            ->join('suat_chieus', 'suat_chieus.id', 'ves.id_suat_chieu')
            ->join('phims', 'phims.id', 'suat_chieus.id_phim')
            ->select('ves.ten_ghe', 'ves.gia_ve', 'phims.ten_phim', 'suat_chieus.thoi_gian_bat_dau', 'suat_chieus.ngay_chieu')
            ->get();

        return response()->json([
            'status' => true,
            'message' => 'Lấy chi tiết đơn hàng thành công',
            'data_dich_vu' => $data_dich_vu,
            'data_ve' => $data_ve,
        ]);
    }

    public function capNhatTrangThaiDichVu(Request $request)
    {
        $user = Auth::guard('sanctum')->user();
        if ($user->is_master != 1) {
            $id_chuc_nang = 12;
            $id_chuc_vu = $user->id_chuc_vu;
            $check = PhanQuyen::where('id_chuc_vu', $id_chuc_vu)->where('id_chuc_nang', $id_chuc_nang)->first();
            if (!$check) {
                return response()->json([
                    'status' => 0,
                    'message' => 'Ban khong co quyen thuc hien chuc nang nay!'
                ], 403);
            }
        }

        $request->validate([
            'id' => ['required', 'integer'],
            'trang_thai_chuan_bi' => ['required', 'integer', 'min:0', 'max:3'],
        ]);

        $chiTiet = ChiTietDichVu::find($request->id);
        if (!$chiTiet) {
            return response()->json([
                'status' => false,
                'message' => 'Khong tim thay dich vu trong don hang.'
            ], 404);
        }

        $chiTiet->trang_thai_chuan_bi = (int) $request->trang_thai_chuan_bi;
        $chiTiet->nhan_luc = (int) $request->trang_thai_chuan_bi === ChiTietDichVu::DA_NHAN
            ? Carbon::now('Asia/Ho_Chi_Minh')
            : null;
        $chiTiet->save();

        return response()->json([
            'status' => true,
            'message' => 'Da cap nhat trang thai dich vu.',
            'data' => [
                'id' => $chiTiet->id,
                'trang_thai_chuan_bi' => $chiTiet->trang_thai_chuan_bi,
                'trang_thai_chuan_bi_label' => $this->labelTrangThaiDichVu($chiTiet->trang_thai_chuan_bi),
                'nhan_luc' => optional($chiTiet->nhan_luc)->toIso8601String(),
            ],
        ]);
    }

    private function labelTrangThaiDichVu(int $status): string
    {
        return match ($status) {
            ChiTietDichVu::DANG_CHUAN_BI => 'Dang chuan bi',
            ChiTietDichVu::DA_CHUAN_BI => 'Da chuan bi',
            ChiTietDichVu::DA_NHAN => 'Da nhan',
            default => 'Cho chuan bi',
        };
    }
}
