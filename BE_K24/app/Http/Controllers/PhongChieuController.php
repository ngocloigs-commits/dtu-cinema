<?php

namespace App\Http\Controllers;

use App\Models\Ghe;
use App\Models\PhanQuyen;
use App\Models\PhongChieu;
use App\Models\SuatChieu;
use App\Models\Ve;
use App\Services\VeGenerationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PhongChieuController extends BaseController
{
    /**
     * @OA\Get(
     *     path="/admin/phong-chieu/get-data",
     *     tags={"Phòng chiếu"},
     *     summary="Lấy danh sách phòng chiếu",
     *     description="Lấy tất cả phòng chiếu trong hệ thống",
     *     security={{"adminBearerAuth": {}}},
     *
     *     @OA\Response(
     *         response=200,
     *         description="Thành công",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Lấy dữ liệu phòng chiếu thành công"),
     *             @OA\Property(
     *                 property="data",
     *                 type="array",
     *                 @OA\Items(
     *                     @OA\Property(property="id", type="integer", example=1),
     *                     @OA\Property(property="ten_phong", type="string", example="Phòng 1"),
     *                     @OA\Property(property="hang_ngang", type="integer", example=10),
     *                     @OA\Property(property="hang_doc", type="integer", example=8),
     *                     @OA\Property(property="tinh_trang", type="integer", example=1),
     *                     @OA\Property(property="created_at", type="string", format="date-time", nullable=true),
     *                     @OA\Property(property="updated_at", type="string", format="date-time", nullable=true)
     *                 )
     *             )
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
     *     )
     * )
     */
    public function getData()
    {
        $user = Auth::guard('sanctum')->user();
        // Nếu là master admin thì bỏ qua kiểm tra quyền
        if ($user->is_master != 1) {
            $id_chuc_nang = 8;
            $id_chuc_vu   = $user->id_chuc_vu;
            $check        = PhanQuyen::where('id_chuc_vu', $id_chuc_vu)->where('id_chuc_nang', $id_chuc_nang)->first();
            if (!$check) {
                return response()->json([
                    'status'    =>  0,
                    'message'   =>  'Bạn không có quyền thực hiện chức năng này!'
                ]);
            }
        }

        $data = PhongChieu::all();
        return response()->json([
            'status'  => true,
            'message' => 'Lấy dữ liệu phòng chiếu thành công',
            'data'    => $data,
        ]);
    }

    public function destroyAll(Request $request)
    {
        $masterCheck = $this->requireMasterAdmin();
        if ($masterCheck !== true) {
            return $masterCheck;
        }

        $confirmation = $this->requireBulkDeleteConfirmation($request);
        if ($confirmation !== true) {
            return $confirmation;
        }

        if (Ve::where('tinh_trang', Ve::DA_THANH_TOAN)->exists()) {
            return response()->json([
                'status' => false,
                'message' => 'Khong the xoa toan bo phong chieu khi da co ve thanh toan.'
            ], 409);
        }

        $user = Auth::guard('sanctum')->user();
        if ($user->is_master != 1) {
            $id_chuc_nang = 8;
            $id_chuc_vu   = $user->id_chuc_vu;
            $check        = PhanQuyen::where('id_chuc_vu', $id_chuc_vu)->where('id_chuc_nang', $id_chuc_nang)->first();
            if (!$check) {
                return response()->json([
                    'status'    =>  0,
                    'message'   =>  'Báº¡n khĂ´ng cĂ³ quyá»n thá»±c hiá»‡n chá»©c nÄƒng nĂ y!'
                ]);
            }
        }

        $result = DB::transaction(function () {
            $soPhongChieu = PhongChieu::count();
            $soGhe = Ghe::count();
            $soSuatChieu = SuatChieu::count();
            $soVe = Ve::count();

            Ve::query()->delete();
            SuatChieu::query()->delete();
            Ghe::query()->delete();
            PhongChieu::query()->delete();

            return [
                'so_phong_chieu' => $soPhongChieu,
                'so_ghe' => $soGhe,
                'so_suat_chieu' => $soSuatChieu,
                'so_ve' => $soVe,
            ];
        });

        return response()->json([
            'status' => true,
            'message' => 'XĂ³a toĂ n bá»™ phĂ²ng chiáº¿u thĂ nh cĂ´ng',
            'data' => $result,
        ]);
    }

    /**
     * @OA\Post(
     *     path="/admin/phong-chieu/add-data",
     *     tags={"Phòng chiếu"},
     *     summary="Thêm phòng chiếu mới",
     *     description="Tạo phòng chiếu mới trong hệ thống",
     *     security={{"adminBearerAuth": {}}},
     *
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"ten_phong","hang_ngang","hang_doc","tinh_trang"},
     *             @OA\Property(property="ten_phong", type="string", example="Phòng 1"),
     *             @OA\Property(property="hang_ngang", type="integer", example=10),
     *             @OA\Property(property="hang_doc", type="integer", example=8),
     *             @OA\Property(property="tinh_trang", type="integer", example=1)
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Thành công",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Thêm phòng chiếu Phòng 1 thành công"),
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
        $this->validateRoom($request);
        $user = Auth::guard('sanctum')->user();
        // Nếu là master admin thì bỏ qua kiểm tra quyền
        if ($user->is_master != 1) {
            $id_chuc_nang = 8;
            $id_chuc_vu   = $user->id_chuc_vu;
            $check        = PhanQuyen::where('id_chuc_vu', $id_chuc_vu)->where('id_chuc_nang', $id_chuc_nang)->first();
            if (!$check) {
                return response()->json([
                    'status'    =>  0,
                    'message'   =>  'Bạn không có quyền thực hiện chức năng này!'
                ]);
            }
        }

        $data = PhongChieu::create([
            'ten_phong'     => $request->ten_phong,
            'hang_ngang'    => $request->hang_ngang,
            'hang_doc'      => $request->hang_doc,
            'tinh_trang'    => $request->tinh_trang
        ]);
        return response()->json([
            'status'    => true,
            'message'   => 'Thêm phòng chiếu ' . $request->ten_phong . ' thành công',
            'data'      => $data
        ]);
    }

    /**
     * @OA\Post(
     *     path="/admin/phong-chieu/update",
     *     tags={"Phòng chiếu"},
     *     summary="Cập nhật phòng chiếu",
     *     description="Cập nhật thông tin phòng chiếu trong hệ thống",
     *     security={{"adminBearerAuth": {}}},
     *
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"id","ten_phong","hang_ngang","hang_doc","tinh_trang"},
     *             @OA\Property(property="id", type="integer", example=1),
     *             @OA\Property(property="ten_phong", type="string", example="Phòng 1"),
     *             @OA\Property(property="hang_ngang", type="integer", example=10),
     *             @OA\Property(property="hang_doc", type="integer", example=8),
     *             @OA\Property(property="tinh_trang", type="integer", example=1)
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Thành công",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Cập nhật phòng chiếu Phòng 1 thành công")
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
        $this->validateRoom($request);
        $user = Auth::guard('sanctum')->user();
        // Nếu là master admin thì bỏ qua kiểm tra quyền
        if ($user->is_master != 1) {
            $id_chuc_nang = 8;
            $id_chuc_vu   = $user->id_chuc_vu;
            $check        = PhanQuyen::where('id_chuc_vu', $id_chuc_vu)->where('id_chuc_nang', $id_chuc_nang)->first();
            if (!$check) {
                return response()->json([
                    'status'    =>  0,
                    'message'   =>  'Bạn không có quyền thực hiện chức năng này!'
                ]);
            }
        }

        PhongChieu::where('id', $request->id)->update([
            'ten_phong'     => $request->ten_phong,
            'hang_ngang'    => $request->hang_ngang,
            'hang_doc'      => $request->hang_doc,
            'tinh_trang'    => $request->tinh_trang
        ]);
        return response()->json([
            'status'    => true,
            'message'   => 'Cập nhật phòng chiếu ' . $request->ten_phong . ' thành công',
        ]);
    }

    /**
     * @OA\Post(
     *     path="/admin/phong-chieu/delete",
     *     tags={"Phòng chiếu"},
     *     summary="Xóa phòng chiếu",
     *     description="Xóa phòng chiếu khỏi hệ thống",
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
     *             @OA\Property(property="message", type="string", example="Xóa phòng chiếu thành công")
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
            $id_chuc_nang = 8;
            $id_chuc_vu   = $user->id_chuc_vu;
            $check        = PhanQuyen::where('id_chuc_vu', $id_chuc_vu)->where('id_chuc_nang', $id_chuc_nang)->first();
            if (!$check) {
                return response()->json([
                    'status'    =>  0,
                    'message'   =>  'Bạn không có quyền thực hiện chức năng này!'
                ]);
            }
        }

        if (
            SuatChieu::where('id_phong_chieu', $request->id)->exists()
            || Ghe::where('id_phong_chieu', $request->id)->exists()
        ) {
            PhongChieu::where('id', $request->id)->update(['tinh_trang' => 0]);

            return response()->json([
                'status' => true,
                'message' => 'Phong chieu da co ghe hoac suat chieu nen da chuyen sang trang thai ngung hoat dong thay vi xoa.',
            ]);
        }

        PhongChieu::where('id', $request->id)->delete();

        return response()->json([
            'status' => true,
            'message' => 'Xóa phòng chiếu thành công',
        ]);
    }

    /**
     * @OA\Post(
     *     path="/admin/phong-chieu/change-status",
     *     tags={"Phòng chiếu"},
     *     summary="Thay đổi trạng thái phòng chiếu",
     *     description="Thay đổi trạng thái hoạt động của phòng chiếu trong hệ thống",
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
     *             @OA\Property(property="message", type="string", example="Thay đổi trạng thái phòng chiếu thành công")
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
            $id_chuc_nang = 8;
            $id_chuc_vu   = $user->id_chuc_vu;
            $check        = PhanQuyen::where('id_chuc_vu', $id_chuc_vu)->where('id_chuc_nang', $id_chuc_nang)->first();
            if (!$check) {
                return response()->json([
                    'status'    =>  0,
                    'message'   =>  'Bạn không có quyền thực hiện chức năng này!'
                ]);
            }
        }

        $phong_chieu = PhongChieu::where('id', $request->id)->first();
        $phong_chieu->tinh_trang = !$phong_chieu->tinh_trang;
        $phong_chieu->save();

        return response()->json([
            'status' => true,
            'message' => 'Thay đổi trạng thái phòng chiếu thành công',
        ]);
    }

    /**
     * @OA\Post(
     *     path="/admin/phong-chieu/tao-ghe-auto",
     *     tags={"Phòng chiếu"},
     *     summary="Tạo ghế tự động cho phòng chiếu",
     *     description="Tự động sinh ghế theo ma trận hàng dọc x hàng ngang với giá ngẫu nhiên. Ghế cũ sẽ bị xóa và thay thế.",
     *     security={{"adminBearerAuth": {}}},
     *
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"id", "hang_doc", "hang_ngang"},
     *             @OA\Property(property="id", type="integer", example=1, description="ID của phòng chiếu"),
     *             @OA\Property(property="hang_doc", type="integer", example=10, description="Số hàng dọc (A-J = 10 hàng)"),
     *             @OA\Property(property="hang_ngang", type="integer", example=12, description="Số ghế mỗi hàng")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Tạo ghế thành công",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Tạo ghế tự động cho phòng chiếu thành công")
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Chưa đăng nhập",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Bạn cần đăng nhập để thực hiện chức năng này")
     *         )
     *     ),
     *     @OA\Response(
     *         response=403,
     *         description="Không có quyền",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="integer", example=0),
     *             @OA\Property(property="message", type="string", example="Bạn không có quyền thực hiện chức năng này!")
     *         )
     *     )
     * )
     */
    public function taoGheAuto(Request $request)
    {
        $user = Auth::guard('sanctum')->user();
        // Nếu là master admin thì bỏ qua kiểm tra quyền
        if ($user->is_master != 1) {
            $id_chuc_nang = 8;
            $id_chuc_vu   = $user->id_chuc_vu;
            $check        = PhanQuyen::where('id_chuc_vu', $id_chuc_vu)->where('id_chuc_nang', $id_chuc_nang)->first();
            if (!$check) {
                return response()->json([
                    'status'    =>  0,
                    'message'   =>  'Bạn không có quyền thực hiện chức năng này!'
                ]);
            }
        }
        $hangDoc = (int) $request->hang_doc;
        $hangNgang = (int) $request->hang_ngang;
        $soHangGheDoi = $this->laySoHangGheDoi($request, $hangDoc);

        $seatTypePrices = $this->cauHinhGiaTheoLoai($request);

        $hasIssuedTicket = Ve::join('suat_chieus', 'suat_chieus.id', '=', 'ves.id_suat_chieu')
            ->where('suat_chieus.id_phong_chieu', $request->id)
            ->where(function ($query) {
                $query->where('ves.id_don_hang', '>', 0)
                    ->orWhere('ves.tinh_trang', Ve::DA_THANH_TOAN)
                    ->orWhere('ves.is_check_in', 1);
            })
            ->exists();

        if ($hasIssuedTicket) {
            return response()->json([
                'status' => false,
                'message' => 'Phong chieu da co ve phat sinh, khong the tao lai so do ghe.',
            ], 409);
        }

        Ghe::where('id_phong_chieu', $request->id)->delete();
        for ($i = 0; $i < $hangDoc; $i++) {
            $laHangGheDoi = $this->laHangGheDoi($i, $hangDoc, $soHangGheDoi);
            $soGheTrongHang = $laHangGheDoi ? max(1, intdiv($hangNgang, 2)) : $hangNgang;

            for ($j = 0; $j < $soGheTrongHang; $j++) {
                $ten_ghe = chr($i + 65) . ($j + 1);
                $ma_loai_ghe = $this->maLoaiGheTheoViTri($i, $j, $laHangGheDoi);
                $gia_ghe = $seatTypePrices[$ma_loai_ghe];

                Ghe::create([
                    'ten_ghe'       => $ten_ghe,
                    'gia_ghe'       => $gia_ghe,
                    'ma_loai_ghe'   => $ma_loai_ghe,
                    'tinh_trang'    => 1,
                    'id_phong_chieu' => $request->id,
                ]);
            }
        }

        $suatChieuIds = SuatChieu::where('id_phong_chieu', $request->id)->pluck('id');
        if ($suatChieuIds->isNotEmpty()) {
            Ve::whereIn('id_suat_chieu', $suatChieuIds)
                ->where('id_don_hang', 0)
                ->delete();

            SuatChieu::whereIn('id', $suatChieuIds)->get()
                ->each(fn($suatChieu) => VeGenerationService::ensureForSuatChieu($suatChieu));
        }

        return response()->json([
            'status' => true,
            'message' => 'Tạo ghế tự động cho phòng chiếu thành công',
        ]);
    }

    private function validateRoom(Request $request): void
    {
        $request->validate([
            'ten_phong' => ['required', 'string', 'max:255'],
            'hang_ngang' => ['required', 'integer', 'min:1'],
            'hang_doc' => ['required', 'integer', 'min:1'],
            'tinh_trang' => ['required', 'integer', 'in:0,1'],
        ], [
            'ten_phong.required' => 'Vui lòng nhập tên phòng chiếu.',
            'hang_ngang.required' => 'Vui lòng nhập số ghế mỗi hàng.',
            'hang_ngang.integer' => 'Số ghế mỗi hàng phải là số nguyên.',
            'hang_ngang.min' => 'Số ghế mỗi hàng phải lớn hơn 0.',
            'hang_doc.required' => 'Vui lòng nhập số hàng ghế.',
            'hang_doc.integer' => 'Số hàng ghế phải là số nguyên.',
            'hang_doc.min' => 'Số hàng ghế phải lớn hơn 0.',
            'tinh_trang.required' => 'Vui lòng chọn trạng thái phòng.',
            'tinh_trang.in' => 'Trạng thái phòng không hợp lệ.',
        ]);
    }

    private function laySoHangGheDoi(Request $request, int $totalRows): int
    {
        if (!$request->filled('so_hang_ghe_doi')) {
            return $totalRows >= 2 ? 1 : 0;
        }

        return min($totalRows, max(0, (int) $request->input('so_hang_ghe_doi')));
    }

    private function laHangGheDoi(int $rowIndex, int $totalRows, int $soHangGheDoi): bool
    {
        return $soHangGheDoi > 0 && $rowIndex >= $totalRows - $soHangGheDoi;
    }

    private function maLoaiGheTheoViTri(int $rowIndex, int $columnIndex, bool $laHangGheDoi): string
    {
        if ($laHangGheDoi) {
            return 'ghe_doi';
        }

        $rowLabel = chr($rowIndex + 65);
        $columnNumber = $columnIndex + 1;

        if (in_array($rowLabel, ['F', 'G', 'H'], true) && $columnNumber >= 3 && $columnNumber <= 7) {
            return 'ghe_vip';
        }

        return 'ghe_thuong';
    }

    private function cauHinhGiaTheoLoai(Request $request): array
    {
        return [
            'ghe_thuong' => $this->layGiaGhe($request, 'gia_ghe_thuong', $this->giaGheTheoLoai('ghe_thuong')),
            'ghe_vip' => $this->layGiaGhe($request, 'gia_ghe_vip', $this->giaGheTheoLoai('ghe_vip')),
            'ghe_doi' => $this->layGiaGhe($request, 'gia_ghe_doi', $this->giaGheTheoLoai('ghe_doi')),
        ];
    }

    private function layGiaGhe(Request $request, string $key, int $default): int
    {
        if (!$request->filled($key)) {
            return $default;
        }

        $price = (int) $request->input($key);

        return $price > 0 ? $price : $default;
    }

    private function giaGheTheoLoai(string $maLoaiGhe): int
    {
        return match ($maLoaiGhe) {
            'ghe_doi' => 85000,
            'ghe_vip' => 75000,
            default => 65000,
        };
    }
}
