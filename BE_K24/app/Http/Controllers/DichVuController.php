<?php

namespace App\Http\Controllers;

use App\Models\ChiTietDichVu;
use App\Models\DichVu;
use App\Models\PhanQuyen;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DichVuController extends BaseController
{
    /**
     * @OA\Get(
     *     path="/admin/dich-vu/get-data",
     *     tags={"Dịch vụ"},
     *     summary="Lấy danh sách dịch vụ",
     *     description="Lấy tất cả dịch vụ trong hệ thống",
     *     security={{"adminBearerAuth": {}}},
     *
     *     @OA\Response(
     *         response=200,
     *         description="Thành công",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Lấy dữ liệu dịch vụ thành công"),
     *             @OA\Property(
     *                 property="data",
     *                 type="array",
     *                 @OA\Items(
     *                     @OA\Property(property="id", type="integer", example=1),
     *                     @OA\Property(property="ten_dich_vu", type="string", example="Combo bắp nước"),
     *                     @OA\Property(property="hinh_anh", type="string", example="combo.jpg"),
     *                     @OA\Property(property="gia", type="number", example=50000),
     *                     @OA\Property(property="mo_ta", type="string", example="Combo bắp rang và nước ngọt"),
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
            $id_chuc_nang = 6;
            $id_chuc_vu   = $user->id_chuc_vu;
            $check        = PhanQuyen::where('id_chuc_vu', $id_chuc_vu)->where('id_chuc_nang', $id_chuc_nang)->first();
            if (!$check) {
                return response()->json([
                    'status'    =>  0,
                    'message'   =>  'Bạn không có quyền thực hiện chức năng này!'
                ]);
            }
        }

        $data = DichVu::orderBy('ten_dich_vu')
            ->get()
            ->map(fn ($dichVu) => $this->formatDichVu($dichVu));
        return response()->json([
            'status' => true,
            'message' => 'Lấy dữ liệu dịch vụ thành công',
            'data' => $data
        ]);
    }

    /**
     * @OA\Post(
     *     path="/admin/dich-vu/add-data",
     *     tags={"Dịch vụ"},
     *     summary="Thêm dịch vụ mới",
     *     description="Tạo dịch vụ mới trong hệ thống",
     *     security={{"adminBearerAuth": {}}},
     *
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"ten_dich_vu","hinh_anh","gia","mo_ta","tinh_trang"},
     *             @OA\Property(property="ten_dich_vu", type="string", example="Combo bắp nước"),
     *             @OA\Property(property="hinh_anh", type="string", example="combo.jpg"),
     *             @OA\Property(property="gia", type="number", example=50000),
     *             @OA\Property(property="mo_ta", type="string", example="Combo bắp rang và nước ngọt"),
     *             @OA\Property(property="tinh_trang", type="integer", example=1)
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Thành công",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Thêm dịch vụ thành công"),
     *             @OA\Property(property="data", type="object")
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
        $this->validateService($request);
        $user = Auth::guard('sanctum')->user();
        // Nếu là master admin thì bỏ qua kiểm tra quyền
        if ($user->is_master != 1) {
            $id_chuc_nang = 6;
            $id_chuc_vu   = $user->id_chuc_vu;
            $check        = PhanQuyen::where('id_chuc_vu', $id_chuc_vu)->where('id_chuc_nang', $id_chuc_nang)->first();
            if (!$check) {
                return response()->json([
                    'status'    =>  0,
                    'message'   =>  'Bạn không có quyền thực hiện chức năng này!'
                ]);
            }
        }

        $data = DichVu::create([
            'ten_dich_vu'   => $request->ten_dich_vu,
            'loai_dich_vu'  => $request->loai_dich_vu,
            'hinh_anh'      => $request->hinh_anh,
            'gia'           => $request->gia,
            'so_luong_ton'  => max(0, (int) $request->input('so_luong_ton', 0)),
            'nguong_canh_bao_ton' => max(0, (int) $request->input('nguong_canh_bao_ton', 10)),
            'can_quan_ly_ton_kho' => $request->boolean('can_quan_ly_ton_kho', true),
            'mo_ta'         => $request->mo_ta,
            'tinh_trang'    => $request->tinh_trang
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Thêm dịch vụ thành công',
            'data' => $data
        ]);
    }

    /**
     * @OA\Post(
     *     path="/admin/dich-vu/update",
     *     tags={"Dịch vụ"},
     *     summary="Cập nhật dịch vụ",
     *     description="Cập nhật thông tin dịch vụ trong hệ thống",
     *     security={{"adminBearerAuth": {}}},
     *
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"id","ten_dich_vu","hinh_anh","gia","mo_ta","tinh_trang"},
     *             @OA\Property(property="id", type="integer", example=1),
     *             @OA\Property(property="ten_dich_vu", type="string", example="Combo bắp nước"),
     *             @OA\Property(property="hinh_anh", type="string", example="combo.jpg"),
     *             @OA\Property(property="gia", type="number", example=50000),
     *             @OA\Property(property="mo_ta", type="string", example="Combo bắp rang và nước ngọt"),
     *             @OA\Property(property="tinh_trang", type="integer", example=1)
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Thành công",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Cập nhật dịch vụ thành công")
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
        $this->validateService($request);
        $user = Auth::guard('sanctum')->user();
        // Nếu là master admin thì bỏ qua kiểm tra quyền
        if ($user->is_master != 1) {
            $id_chuc_nang = 6;
            $id_chuc_vu   = $user->id_chuc_vu;
            $check        = PhanQuyen::where('id_chuc_vu', $id_chuc_vu)->where('id_chuc_nang', $id_chuc_nang)->first();
            if (!$check) {
                return response()->json([
                    'status'    =>  0,
                    'message'   =>  'Bạn không có quyền thực hiện chức năng này!'
                ]);
            }
        }

        DichVu::where('id', $request->id)->update([
            'ten_dich_vu'   => $request->ten_dich_vu,
            'loai_dich_vu'  => $request->loai_dich_vu,
            'hinh_anh'      => $request->hinh_anh,
            'gia'           => $request->gia,
            'so_luong_ton'  => max(0, (int) $request->input('so_luong_ton', 0)),
            'nguong_canh_bao_ton' => max(0, (int) $request->input('nguong_canh_bao_ton', 10)),
            'can_quan_ly_ton_kho' => $request->boolean('can_quan_ly_ton_kho', true),
            'mo_ta'         => $request->mo_ta,
            'tinh_trang'    => $request->tinh_trang
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Cập nhật dịch vụ thành công',
        ]);
    }

    /**
     * @OA\Post(
     *     path="/admin/dich-vu/delete",
     *     tags={"Dịch vụ"},
     *     summary="Xóa dịch vụ",
     *     description="Xóa dịch vụ khỏi hệ thống",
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
     *             @OA\Property(property="message", type="string", example="Xóa dịch vụ thành công")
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
    public function destroy(Request $request)
    {
        $user = Auth::guard('sanctum')->user();
        // Nếu là master admin thì bỏ qua kiểm tra quyền
        if ($user->is_master != 1) {
            $id_chuc_nang = 6;
            $id_chuc_vu   = $user->id_chuc_vu;
            $check        = PhanQuyen::where('id_chuc_vu', $id_chuc_vu)->where('id_chuc_nang', $id_chuc_nang)->first();
            if (!$check) {
                return response()->json([
                    'status'    =>  0,
                    'message'   =>  'Bạn không có quyền thực hiện chức năng này!'
                ]);
            }
        }

        if (ChiTietDichVu::where('id_dich_vu', $request->id)->exists()) {
            DichVu::where('id', $request->id)->update(['tinh_trang' => 0]);

            return response()->json([
                'status' => true,
                'message' => 'Dich vu da co trong don hang nen da chuyen sang trang thai ngung hoat dong thay vi xoa.',
            ]);
        }

        DichVu::where('id', $request->id)->delete();

        return response()->json([
            'status' => true,
            'message' => 'Xóa dịch vụ thành công',
        ]);
    }

    /**
     * @OA\Post(
     *     path="/admin/dich-vu/change-status",
     *     tags={"Dịch vụ"},
     *     summary="Thay đổi trạng thái dịch vụ",
     *     description="Thay đổi trạng thái hoạt động của dịch vụ trong hệ thống",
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
     *             @OA\Property(property="message", type="string", example="Thay đổi trạng thái dịch vụ thành công")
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
            $id_chuc_nang = 6;
            $id_chuc_vu   = $user->id_chuc_vu;
            $check        = PhanQuyen::where('id_chuc_vu', $id_chuc_vu)->where('id_chuc_nang', $id_chuc_nang)->first();
            if (!$check) {
                return response()->json([
                    'status'    =>  0,
                    'message'   =>  'Bạn không có quyền thực hiện chức năng này!'
                ]);
            }
        }

        $dichvu = DichVu::where('id', $request->id)->first();
        $dichvu->tinh_trang = !$dichvu->tinh_trang;
        $dichvu->save();

        return response()->json([
            'status' => true,
            'message' => 'Thay đổi trạng thái dịch vụ thành công',
        ]);
    }

    private function validateService(Request $request): void
    {
        $request->validate([
            'ten_dich_vu' => ['required', 'string', 'max:255'],
            'gia' => ['required', 'integer', 'min:0'],
            'tinh_trang' => ['required', 'integer', 'in:0,1'],
        ], ['gia.min' => 'Giá dịch vụ không được âm.']);
    }

    private function formatDichVu(DichVu $dichVu): array
    {
        $soLuongTon = (int) ($dichVu->so_luong_ton ?? 0);
        $nguongCanhBao = (int) ($dichVu->nguong_canh_bao_ton ?? 0);
        $canQuanLyTonKho = (bool) ($dichVu->can_quan_ly_ton_kho ?? true);

        return array_merge($dichVu->toArray(), [
            'so_luong_ton' => $soLuongTon,
            'nguong_canh_bao_ton' => $nguongCanhBao,
            'can_quan_ly_ton_kho' => $canQuanLyTonKho,
            'het_hang' => $canQuanLyTonKho && $soLuongTon <= 0,
            'sap_het_hang' => $canQuanLyTonKho && $soLuongTon > 0 && $soLuongTon <= $nguongCanhBao,
        ]);
    }
}
