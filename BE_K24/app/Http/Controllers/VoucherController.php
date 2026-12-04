<?php

namespace App\Http\Controllers;

use App\Models\Voucher;
use App\Models\DonHang;
use App\Models\PhanQuyen;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Carbon\Carbon;

class VoucherController extends BaseController
{
    /**
     * @OA\Get(
     *     path="/admin/voucher/get-data",
     *     tags={"Voucher"},
     *     summary="Lấy danh sách voucher",
     *     description="Lấy tất cả voucher trong hệ thống",
     *     security={{"adminBearerAuth": {}}},
     *
     *     @OA\Response(
     *         response=200,
     *         description="Thành công",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Lấy dữ liệu voucher thành công"),
     *             @OA\Property(
     *                 property="data",
     *                 type="array",
     *                 @OA\Items(
     *                     @OA\Property(property="id", type="integer", example=1),
     *                     @OA\Property(property="ma_code", type="string", example="VOUCHER2025"),
     *                     @OA\Property(property="thoi_gian_bat_dau", type="string", format="date-time", example="2025-01-01 00:00:00"),
     *                     @OA\Property(property="thoi_gian_ket_thuc", type="string", format="date-time", example="2025-12-31 23:59:59"),
     *                     @OA\Property(property="so_giam_gia", type="number", example=10),
     *                     @OA\Property(property="so_tien_toi_da", type="number", example=100000),
     *                     @OA\Property(property="so_tien_giam_gia", type="number", example=50000),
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
     *     )
     * )
     */
    public function getData()
    {
        $user = Auth::guard('sanctum')->user();
        // Nếu là master admin thì bỏ qua kiểm tra quyền
        if ($user->is_master != 1) {
            $id_chuc_nang = 5;
            $id_chuc_vu   = $user->id_chuc_vu;
            $check        = PhanQuyen::where('id_chuc_vu', $id_chuc_vu)->where('id_chuc_nang', $id_chuc_nang)->first();
            if (!$check) {
                return response()->json([
                    'status'    =>  0,
                    'message'   =>  'Bạn không có quyền thực hiện chức năng này!'
                ]);
            }
        }

        $data = Voucher::all();
        return response()->json([
            'status' => true,
            'message' => 'Lấy dữ liệu voucher thành công',
            'data' => $data
        ]);
    }

    /**
     * @OA\Post(
     *     path="/admin/voucher/add-data",
     *     tags={"Voucher"},
     *     summary="Thêm voucher mới",
     *     description="Tạo voucher mới trong hệ thống",
     *     security={{"adminBearerAuth": {}}},
     *
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"ma_code","thoi_gian_bat_dau","thoi_gian_ket_thuc","so_giam_gia","so_tien_toi_da","so_tien_giam_gia","tinh_trang"},
     *             @OA\Property(property="ma_code", type="string", example="VOUCHER2025"),
     *             @OA\Property(property="thoi_gian_bat_dau", type="string", format="date-time", example="2025-01-01 00:00:00"),
     *             @OA\Property(property="thoi_gian_ket_thuc", type="string", format="date-time", example="2025-12-31 23:59:59"),
     *             @OA\Property(property="so_giam_gia", type="number", example=10),
     *             @OA\Property(property="so_tien_toi_da", type="number", example=100000),
     *             @OA\Property(property="so_tien_giam_gia", type="number", example=50000),
     *             @OA\Property(property="tinh_trang", type="integer", example=1)
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Thành công",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Thêm voucher thành công")
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Lỗi validation"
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
     *     )
     * )
     */
    public function addData(Request $request)
    {
        $user = Auth::guard('sanctum')->user();
        // Nếu là master admin thì bỏ qua kiểm tra quyền
        if ($user->is_master != 1) {
            $id_chuc_nang = 5;
            $id_chuc_vu   = $user->id_chuc_vu;
            $check        = PhanQuyen::where('id_chuc_vu', $id_chuc_vu)->where('id_chuc_nang', $id_chuc_nang)->first();
            if (!$check) {
                return response()->json([
                    'status'    =>  0,
                    'message'   =>  'Bạn không có quyền thực hiện chức năng này!'
                ]);
            }
        }

        $this->validateVoucher($request, true);
        Voucher::create([
            'ma_code'               => $request->ma_code,
            'thoi_gian_bat_dau'     => $request->thoi_gian_bat_dau,
            'thoi_gian_ket_thuc'    => $request->thoi_gian_ket_thuc,
            'so_giam_gia'           => $request->so_giam_gia,
            'so_tien_toi_da'        => $request->so_tien_toi_da,
            'so_tien_giam_gia'      => $request->so_tien_giam_gia,
            'tinh_trang'            => $request->tinh_trang
        ]);
        return response()->json([
            'status' => true,
            'message' => 'Thêm voucher thành công',
        ]);
    }

    /**
     * @OA\Post(
     *     path="/admin/voucher/update",
     *     tags={"Voucher"},
     *     summary="Cập nhật voucher",
     *     description="Cập nhật thông tin voucher trong hệ thống",
     *     security={{"adminBearerAuth": {}}},
     *
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"id","ma_code","thoi_gian_bat_dau","thoi_gian_ket_thuc","so_giam_gia","so_tien_toi_da","so_tien_giam_gia","tinh_trang"},
     *             @OA\Property(property="id", type="integer", example=1),
     *             @OA\Property(property="ma_code", type="string", example="VOUCHER2025"),
     *             @OA\Property(property="thoi_gian_bat_dau", type="string", format="date-time", example="2025-01-01 00:00:00"),
     *             @OA\Property(property="thoi_gian_ket_thuc", type="string", format="date-time", example="2025-12-31 23:59:59"),
     *             @OA\Property(property="so_giam_gia", type="number", example=10),
     *             @OA\Property(property="so_tien_toi_da", type="number", example=100000),
     *             @OA\Property(property="so_tien_giam_gia", type="number", example=50000),
     *             @OA\Property(property="tinh_trang", type="integer", example=1)
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Thành công",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Cập nhật voucher thành công")
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Lỗi validation"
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
     *     )
     * )
     */
    public function update(Request $request)
    {
        $user = Auth::guard('sanctum')->user();
        // Nếu là master admin thì bỏ qua kiểm tra quyền
        if ($user->is_master != 1) {
            $id_chuc_nang = 5;
            $id_chuc_vu   = $user->id_chuc_vu;
            $check        = PhanQuyen::where('id_chuc_vu', $id_chuc_vu)->where('id_chuc_nang', $id_chuc_nang)->first();
            if (!$check) {
                return response()->json([
                    'status'    =>  0,
                    'message'   =>  'Bạn không có quyền thực hiện chức năng này!'
                ]);
            }
        }

        $this->validateVoucher($request, false);
        Voucher::where('id', $request->id)->update([
            'ma_code'               => $request->ma_code,
            'thoi_gian_bat_dau'     => $request->thoi_gian_bat_dau,
            'thoi_gian_ket_thuc'    => $request->thoi_gian_ket_thuc,
            'so_giam_gia'           => $request->so_giam_gia,
            'so_tien_toi_da'        => $request->so_tien_toi_da,
            'so_tien_giam_gia'      => $request->so_tien_giam_gia,
            'tinh_trang'            => $request->tinh_trang
        ]);


        return response()->json([
            'status' => true,
            'message' => 'Cập nhật voucher thành công',
        ]);
    }

    /**
     * @OA\Post(
     *     path="/admin/voucher/delete",
     *     tags={"Voucher"},
     *     summary="Xóa voucher",
     *     description="Xóa voucher khỏi hệ thống",
     *     security={{"adminBearerAuth": {}}},
     *
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"id"},
     *             @OA\Property(property="id", type="integer", example=1)
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Thành công",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Xóa voucher thành công")
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Lỗi validation"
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
     *     )
     * )
     */
    private function validateVoucher(Request $request, bool $creating): void
    {
        $startRules = ['required', 'date'];
        if ($creating) $startRules[] = 'after_or_equal:'.Carbon::now('Asia/Ho_Chi_Minh')->toDateString();
        $request->validate([
            'ma_code' => ['required', 'string', 'max:255', Rule::unique('vouchers', 'ma_code')->ignore($creating ? null : $request->id)],
            'thoi_gian_bat_dau' => $startRules,
            'thoi_gian_ket_thuc' => ['required', 'date', 'after_or_equal:thoi_gian_bat_dau'],
            'so_giam_gia' => ['required', 'integer', 'between:0,100'],
            'so_tien_toi_da' => ['required', 'integer', 'min:0'],
            'so_tien_giam_gia' => ['required', 'integer', 'min:0'],
            'tinh_trang' => ['required', 'integer', 'in:0,1'],
        ], [
            'thoi_gian_bat_dau.after_or_equal' => 'Ngày bắt đầu voucher mới không được ở quá khứ.',
            'thoi_gian_ket_thuc.after_or_equal' => 'Ngày kết thúc không được trước ngày bắt đầu.',
            'so_giam_gia.between' => 'Phần trăm giảm giá phải từ 0 đến 100.',
            'so_tien_toi_da.min' => 'Số tiền tối đa không được âm.',
            'so_tien_giam_gia.min' => 'Số tiền giảm giá không được âm.',
        ]);
    }

    public function destroy(Request $request)
    {
        $user = Auth::guard('sanctum')->user();
        // Nếu là master admin thì bỏ qua kiểm tra quyền
        if ($user->is_master != 1) {
            $id_chuc_nang = 5;
            $id_chuc_vu   = $user->id_chuc_vu;
            $check        = PhanQuyen::where('id_chuc_vu', $id_chuc_vu)->where('id_chuc_nang', $id_chuc_nang)->first();
            if (!$check) {
                return response()->json([
                    'status'    =>  0,
                    'message'   =>  'Bạn không có quyền thực hiện chức năng này!'
                ]);
            }
        }

        if (DonHang::where('id_voucher', $request->id)->exists()) {
            Voucher::where('id', $request->id)->update(['tinh_trang' => 0]);

            return response()->json([
                'status' => true,
                'message' => 'Voucher da duoc su dung trong don hang nen da chuyen sang trang thai ngung hoat dong thay vi xoa.',
            ]);
        }

        Voucher::where('id', $request->id)->delete();
        return response()->json([
            'status' => true,
            'message' => 'Xóa voucher thành công',
        ]);
    }

    /**
     * @OA\Post(
     *     path="/admin/voucher/change-status",
     *     tags={"Voucher"},
     *     summary="Thay đổi trạng thái voucher",
     *     description="Thay đổi trạng thái hoạt động của voucher trong hệ thống",
     *     security={{"adminBearerAuth": {}}},
     *
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"id"},
     *             @OA\Property(property="id", type="integer", example=1)
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Thành công",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Thay đổi trạng thái voucher thành công")
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Lỗi validation"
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
     *     )
     * )
     */
    public function changeStatus(Request $request)
    {
        $user = Auth::guard('sanctum')->user();
        // Nếu là master admin thì bỏ qua kiểm tra quyền
        if ($user->is_master != 1) {
            $id_chuc_nang = 5;
            $id_chuc_vu   = $user->id_chuc_vu;
            $check        = PhanQuyen::where('id_chuc_vu', $id_chuc_vu)->where('id_chuc_nang', $id_chuc_nang)->first();
            if (!$check) {
                return response()->json([
                    'status'    =>  0,
                    'message'   =>  'Bạn không có quyền thực hiện chức năng này!'
                ]);
            }
        }

        $voucher = Voucher::where('id', $request->id)->first();
        $voucher->tinh_trang = !$voucher->tinh_trang;
        $voucher->save();

        return response()->json([
            'status' => true,
            'message' => 'Thay đổi trạng thái voucher thành công',
        ]);
    }
}
