<?php

namespace App\Http\Controllers;

use App\Models\ChiTietDichVu;
use App\Models\DichVu;
use App\Models\DonHang;
use App\Models\Ghe;
use App\Models\KhachHang;
use App\Models\PhanQuyen;
use App\Models\PhongChieu;
use App\Models\SuatChieu;
use App\Models\Ve;
use App\Models\Voucher;
use App\Services\MailDatVeService;
use App\Services\SepayPaymentConfig;
use App\Services\SuatChieuCleanupService;
use App\Services\VeGenerationService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class VeController extends BaseController
{
    /**
     * @OA\Get(
     *     path="/admin/ve/get-data",
     *     tags={"Vé"},
     *     summary="Lấy danh sách vé",
     *     description="Lấy tất cả vé trong hệ thống",
     *     security={{"adminBearerAuth": {}}},
     *
     *     @OA\Response(
     *         response=200,
     *         description="Thành công",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Lấy dữ liệu vé thành công"),
     *             @OA\Property(
     *                 property="data",
     *                 type="array",
     *                 @OA\Items(
     *                     @OA\Property(property="id", type="integer", example=1),
     *                     @OA\Property(property="ma_ve", type="string", example="VE001"),
     *                     @OA\Property(property="gia_ve", type="number", example=100000),
     *                     @OA\Property(property="id_don_hang", type="integer", example=1),
     *                     @OA\Property(property="id_suat_chieu", type="integer", example=1),
     *                     @OA\Property(property="ten_ghe", type="string", example="A01"),
     *                     @OA\Property(property="tinh_trang", type="integer", example=1),
     *                     @OA\Property(property="ten_phim", type="string", example="Avengers: Endgame"),
     *                     @OA\Property(property="ten_phong", type="string", example="Phòng 1"),
     *                     @OA\Property(property="thoi_gian_bat_dau", type="string", format="time", example="14:00:00"),
     *                     @OA\Property(property="ngay_chieu", type="string", format="date", example="2025-01-15"),
     *                     @OA\Property(property="ho_va_ten", type="string", example="Nguyễn Văn A"),
     *                     @OA\Property(property="ma_don_hang", type="string", example="DH001"),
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
    public function getData(Request $request)
    {
        $user = Auth::guard('sanctum')->user();
        if ($user->is_master != 1) {
            $id_chuc_nang = 11;
            $id_chuc_vu   = $user->id_chuc_vu;
            $check        = PhanQuyen::where('id_chuc_vu', $id_chuc_vu)->where('id_chuc_nang', $id_chuc_nang)->first();
            if (!$check) {
                return response()->json([
                    'status'    =>  0,
                    'message'   =>  'Bạn không có quyền thực hiện chức năng này!'
                ]);
            }
        }

        try {
        $perPage = (int) $request->input('per_page', 50);
        $perPage = max(1, min($perPage, 100));
        $page = max(1, (int) $request->input('page', 1));
        $search = trim((string) $request->input('search', ''));
        $hasMaLoaiGhe = Schema::hasColumn('ves', 'ma_loai_ghe');

        $query = Ve::query()
            ->join('suat_chieus', 'suat_chieus.id', '=', 'ves.id_suat_chieu')
            ->join('phims', 'phims.id', '=', 'suat_chieus.id_phim')
            ->join('phong_chieus', 'phong_chieus.id', '=', 'suat_chieus.id_phong_chieu')
            ->leftJoin('don_hangs', 'don_hangs.id', '=', 'ves.id_don_hang')
            ->leftJoin('khach_hangs', 'khach_hangs.id', '=', 'don_hangs.id_khach_hang')
            ->select(
                'ves.id',
                'ves.ma_ve',
                'ves.gia_ve',
                'ves.id_don_hang',
                'ves.id_suat_chieu',
                'ves.ten_ghe',
                'ves.tinh_trang',
                'ves.is_check_in',
                'ves.created_at',
                'ves.updated_at',
                'phims.ten_phim',
                'phong_chieus.ten_phong',
                'suat_chieus.thoi_gian_bat_dau',
                'suat_chieus.ngay_chieu',
                'khach_hangs.ho_va_ten',
                'don_hangs.ma_don_hang',
                'don_hangs.is_thanh_toan'
            )
            ->addSelect($hasMaLoaiGhe ? 'ves.ma_loai_ghe' : DB::raw("'ghe_thuong' as ma_loai_ghe"));

        if ($search !== '') {
            $like = '%' . $search . '%';
            $query->where(function ($q) use ($like, $search, $hasMaLoaiGhe) {
                $q->where('ves.ma_ve', 'like', $like)
                    ->orWhere('ves.ten_ghe', 'like', $like)
                    ->orWhere('phims.ten_phim', 'like', $like)
                    ->orWhere('phong_chieus.ten_phong', 'like', $like)
                    ->orWhere('suat_chieus.ngay_chieu', 'like', $like)
                    ->orWhere('suat_chieus.thoi_gian_bat_dau', 'like', $like)
                    ->orWhere('khach_hangs.ho_va_ten', 'like', $like)
                    ->orWhere('don_hangs.ma_don_hang', 'like', $like)
                    ->orWhere('ves.gia_ve', 'like', $like);

                if ($hasMaLoaiGhe) {
                    $q->orWhere('ves.ma_loai_ghe', 'like', $like);

                    $normalized = Str::lower($search);
                    if (Str::contains($normalized, ['vip'])) {
                        $q->orWhere('ves.ma_loai_ghe', 'ghe_vip');
                    } elseif (Str::contains($normalized, ['doi', 'ghe doi', 'đôi', 'ghế đôi'])) {
                        $q->orWhere('ves.ma_loai_ghe', 'ghe_doi');
                    } elseif (Str::contains($normalized, ['thuong', 'ghe thuong', 'thường', 'ghế thường'])) {
                        $q->orWhere('ves.ma_loai_ghe', 'ghe_thuong');
                    }
                }
            });
        }

        $ve = $query
            ->orderByDesc('ves.created_at')
            ->paginate($perPage, ['*'], 'page', $page);
        return response()->json([
            'status'  => true,
            'message' => 'Lấy dữ liệu vé thành công',
            'data'    => $ve->items(),
            'total'   => $ve->total(),
            'current_page' => $ve->currentPage(),
            'per_page' => $ve->perPage(),
            'last_page' => $ve->lastPage(),
        ]);
        } catch (\Throwable $e) {
            Log::error('Loi getData Ve: ' . $e->getMessage());

            return response()->json([
                'status' => false,
                'message' => 'Khong the lay danh sach ve luc nay. Vui long kiem tra migration va du lieu ve.',
            ], 500);
        }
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
                'message' => 'Khong the xoa toan bo ve khi da co ve thanh toan.'
            ], 409);
        }

        $user = Auth::guard('sanctum')->user();
        if ($user->is_master != 1) {
            $id_chuc_nang = 11;
            $id_chuc_vu   = $user->id_chuc_vu;
            $check        = PhanQuyen::where('id_chuc_vu', $id_chuc_vu)->where('id_chuc_nang', $id_chuc_nang)->first();
            if (!$check) {
                return response()->json([
                    'status'    =>  0,
                    'message'   =>  'Báº¡n khĂ´ng cĂ³ quyá»n thá»±c hiá»‡n chá»©c nÄƒng nĂ y!'
                ]);
            }
        }

        $soVe = Ve::count();
        Ve::query()->delete();

        return response()->json([
            'status' => true,
            'message' => 'XĂ³a toĂ n bá»™ vĂ© thĂ nh cĂ´ng',
            'data' => [
                'so_ve' => $soVe,
            ],
        ]);
    }

    /**
     * @OA\Post(
     *     path="/admin/ve/add-data",
     *     tags={"Vé"},
     *     summary="Thêm vé mới",
     *     description="Tạo vé mới trong hệ thống",
     *     security={{"adminBearerAuth": {}}},
     *
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"ma_ve","gia_ve","id_don_hang","id_suat_chieu","ten_ghe","tinh_trang"},
     *             @OA\Property(property="ma_ve", type="string", example="VE001"),
     *             @OA\Property(property="gia_ve", type="number", example=100000),
     *             @OA\Property(property="id_don_hang", type="integer", example=1),
     *             @OA\Property(property="id_suat_chieu", type="integer", example=1),
     *             @OA\Property(property="ten_ghe", type="string", example="A01"),
     *             @OA\Property(property="tinh_trang", type="integer", example=1)
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Thành công",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Thêm vé thành công")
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
        $request->validate([
            'ma_ve' => ['required', 'string', 'max:255'],
            'gia_ve' => ['required', 'integer', 'min:0'],
            'id_suat_chieu' => ['required', 'integer', 'exists:suat_chieus,id'],
            'ten_ghe' => ['required', 'string', 'max:30'],
        ], ['gia_ve.min' => 'Giá vé không được âm.']);
        $user = Auth::guard('sanctum')->user();
        // Nếu là master admin thì bỏ qua kiểm tra quyền
        if ($user->is_master != 1) {
            $id_chuc_nang = 11;
            $id_chuc_vu   = $user->id_chuc_vu;
            $check        = PhanQuyen::where('id_chuc_vu', $id_chuc_vu)->where('id_chuc_nang', $id_chuc_nang)->first();
            if (!$check) {
                return response()->json([
                    'status'    =>  0,
                    'message'   =>  'Bạn không có quyền thực hiện chức năng này!'
                ]);
            }
        }

        $trungMaVe = Ve::where('ma_ve', $request->ma_ve)->exists();
        if ($trungMaVe) {
            return response()->json([
                'status' => 0,
                'message' => 'Ma ve da ton tai!',
            ]);
        }

        $trungGheTrongSuat = Ve::where('id_suat_chieu', $request->id_suat_chieu)
            ->where('ten_ghe', $request->ten_ghe)
            ->exists();
        if ($trungGheTrongSuat) {
            return response()->json([
                'status' => 0,
                'message' => 'Ghe nay da co ve trong suat chieu, khong tao trung!',
            ]);
        }

        Ve::create([
            'ma_ve'             => $request->ma_ve,
            'gia_ve'            => $request->gia_ve,
            'id_don_hang'       => $request->id_don_hang ?? 0,
            'id_suat_chieu'     => $request->id_suat_chieu,
            'ten_ghe'           => $request->ten_ghe,
            'ma_loai_ghe'       => $request->ma_loai_ghe ?? $this->maLoaiGheTheoGia($request->gia_ve),
            'tinh_trang'        => $request->tinh_trang
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Thêm vé thành công',
        ]);
    }

    /**
     * @OA\Post(
     *     path="/admin/ve/update",
     *     tags={"Vé"},
     *     summary="Cập nhật vé",
     *     description="Cập nhật thông tin vé trong hệ thống",
     *     security={{"adminBearerAuth": {}}},
     *
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"id","ma_ve","gia_ve","id_don_hang","id_suat_chieu","ten_ghe","tinh_trang"},
     *             @OA\Property(property="id", type="integer", example=1),
     *             @OA\Property(property="ma_ve", type="string", example="VE001"),
     *             @OA\Property(property="gia_ve", type="number", example=100000),
     *             @OA\Property(property="id_don_hang", type="integer", example=1),
     *             @OA\Property(property="id_suat_chieu", type="integer", example=1),
     *             @OA\Property(property="ten_ghe", type="string", example="A01"),
     *             @OA\Property(property="tinh_trang", type="integer", example=1)
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Thành công",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Cập nhật vé thành công")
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
        $request->validate([
            'ma_ve' => ['required', 'string', 'max:255'],
            'gia_ve' => ['required', 'integer', 'min:0'],
            'id_suat_chieu' => ['required', 'integer', 'exists:suat_chieus,id'],
            'ten_ghe' => ['required', 'string', 'max:30'],
        ], ['gia_ve.min' => 'Giá vé không được âm.']);
        $user = Auth::guard('sanctum')->user();
        // Nếu là master admin thì bỏ qua kiểm tra quyền
        if ($user->is_master != 1) {
            $id_chuc_nang = 11;
            $id_chuc_vu   = $user->id_chuc_vu;
            $check        = PhanQuyen::where('id_chuc_vu', $id_chuc_vu)->where('id_chuc_nang', $id_chuc_nang)->first();
            if (!$check) {
                return response()->json([
                    'status'    =>  0,
                    'message'   =>  'Bạn không có quyền thực hiện chức năng này!'
                ]);
            }
        }

        $trungMaVe = Ve::where('ma_ve', $request->ma_ve)
            ->where('id', '<>', $request->id)
            ->exists();
        if ($trungMaVe) {
            return response()->json([
                'status' => 0,
                'message' => 'Ma ve da ton tai!',
            ]);
        }

        $trungGheTrongSuat = Ve::where('id_suat_chieu', $request->id_suat_chieu)
            ->where('ten_ghe', $request->ten_ghe)
            ->where('id', '<>', $request->id)
            ->exists();
        if ($trungGheTrongSuat) {
            return response()->json([
                'status' => 0,
                'message' => 'Ghe nay da co ve trong suat chieu, khong cap nhat trung!',
            ]);
        }

        Ve::where('id', $request->id)->update([
            'ma_ve'             => $request->ma_ve,
            'gia_ve'            => $request->gia_ve,
            'id_don_hang'       => $request->id_don_hang ?? 0,
            'id_suat_chieu'     => $request->id_suat_chieu,
            'ten_ghe'           => $request->ten_ghe,
            'ma_loai_ghe'       => $request->ma_loai_ghe ?? $this->maLoaiGheTheoGia($request->gia_ve),
            'tinh_trang'        => $request->tinh_trang
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Cập nhật vé thành công',
        ]);
    }

    /**
     * @OA\Post(
     *     path="/admin/ve/delete",
     *     tags={"Vé"},
     *     summary="Xóa vé",
     *     description="Xóa vé khỏi hệ thống",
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
     *             @OA\Property(property="message", type="string", example="Xóa vé thành công")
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
            $id_chuc_nang = 11;
            $id_chuc_vu   = $user->id_chuc_vu;
            $check        = PhanQuyen::where('id_chuc_vu', $id_chuc_vu)->where('id_chuc_nang', $id_chuc_nang)->first();
            if (!$check) {
                return response()->json([
                    'status'    =>  0,
                    'message'   =>  'Bạn không có quyền thực hiện chức năng này!'
                ]);
            }
        }

        $ve = Ve::find($request->id);
        if (!$ve) {
            return response()->json([
                'status' => false,
                'message' => 'Khong tim thay ve can xoa.',
            ], 404);
        }

        if ((int) $ve->id_don_hang > 0 || (int) $ve->tinh_trang === Ve::DA_THANH_TOAN || (int) ($ve->is_check_in ?? 0) === 1) {
            return response()->json([
                'status' => false,
                'message' => 'Ve da phat sinh don hang/thanh toan/check-in nen khong the xoa.',
            ], 409);
        }

        $ve->delete();

        return response()->json([
            'status' => true,
            'message' => 'Xóa vé thành công',
        ]);
    }

    /**
     * @OA\Post(
     *     path="/admin/ve/change-status",
     *     tags={"Vé"},
     *     summary="Thay đổi trạng thái vé",
     *     description="Thay đổi trạng thái của vé trong hệ thống",
     *     security={{"adminBearerAuth": {}}},
     *
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"id","tinh_trang"},
     *             @OA\Property(property="id", type="integer", example=1),
     *             @OA\Property(property="tinh_trang", type="integer", example=1)
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Thành công",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Thay đổi trạng thái vé thành công")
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
            $id_chuc_nang = 11;
            $id_chuc_vu   = $user->id_chuc_vu;
            $check        = PhanQuyen::where('id_chuc_vu', $id_chuc_vu)->where('id_chuc_nang', $id_chuc_nang)->first();
            if (!$check) {
                return response()->json([
                    'status'    =>  0,
                    'message'   =>  'Bạn không có quyền thực hiện chức năng này!'
                ]);
            }
        }

        Ve::where('id', $request->id)->update(['tinh_trang' => $request->tinh_trang]);
        return response()->json(['status' => true, 'message' => 'Thay đổi trạng thái vé thành công']);
    }


    private function thanhToanAnToan(Request $request, \App\Models\KhachHang $user)
    {
        $data = collect($request->list_ben_phai ?? []);

        $listVe = $data->where('type', 1)->pluck('id')
            ->map(fn($id) => (int) $id)
            ->filter()
            ->unique()
            ->values()
            ->all();
        $dichVuDaChon = $data->where('type', 2)->map(fn ($item) => [
            'id' => (int) ($item['id'] ?? 0),
            'so_luong' => filter_var($item['so_luong'] ?? 1, FILTER_VALIDATE_INT, [
                'options' => ['min_range' => 0],
            ]),
        ]);
        if ($dichVuDaChon->contains(fn ($item) => $item['so_luong'] === false)) {
            return response()->json([
                'status' => false,
                'message' => 'Số lượng dịch vụ phải là số nguyên không âm.',
            ]);
        }

        $dichVuSoLuong = $dichVuDaChon
            ->filter(fn ($item) => $item['id'] > 0 && $item['so_luong'] > 0)
            ->groupBy('id')
            ->map(fn ($items) => $items->sum('so_luong'));
        $listDichVu = $dichVuSoLuong->keys()->values()->all();

        if (count($listVe) === 0) {
            return response()->json([
                'status' => false,
                'message' => 'Vui long chon it nhat 1 ghe truoc khi dat ve!'
            ]);
        }

        try {
            $result = DB::transaction(function () use ($request, $user, $listVe, $listDichVu, $dichVuSoLuong) {
                $dsVe = Ve::whereIn('id', $listVe)
                    ->lockForUpdate()
                    ->get();

                if ($dsVe->count() !== count($listVe) || $dsVe->contains(fn($ve) => (int) $ve->id_don_hang !== 0 || (int) $ve->tinh_trang !== Ve::CHUA_THANH_TOAN)) {
                    throw new \RuntimeException('Ve cua ban da co nguoi khac mua roi!');
                }

                if ($dsVe->pluck('id_suat_chieu')->unique()->count() !== 1) {
                    throw new \RuntimeException('Vui long chon ghe trong cung mot suat chieu!');
                }

                $idSuatChieu = (int) $dsVe->first()->id_suat_chieu;
                $suatChieu = DB::table('suat_chieus')
                    ->join('phims', 'phims.id', 'suat_chieus.id_phim')
                    ->where('suat_chieus.id', $idSuatChieu)
                    ->select(
                        'suat_chieus.ngay_chieu',
                        'suat_chieus.thoi_gian_bat_dau',
                        'suat_chieus.tinh_trang as tinh_trang_suat',
                        'phims.ten_phim',
                        'phims.tinh_trang as tinh_trang_phim'
                    )
                    ->first();

                if (!$suatChieu) {
                    throw new \RuntimeException('Suat chieu khong ton tai!');
                }

                if ((int) $suatChieu->tinh_trang_phim !== 2) {
                    throw new \RuntimeException('Phim sap chieu hoac ngung chieu chua the dat ve!');
                }

                if ((int) $suatChieu->tinh_trang_suat !== 1 || SuatChieuCleanupService::hasStarted($suatChieu->ngay_chieu, $suatChieu->thoi_gian_bat_dau)) {
                    throw new \RuntimeException('Suat chieu da qua thoi gian dat ve!');
                }

                $dichVuTheoId = DichVu::whereIn('id', array_values(array_unique($listDichVu)))
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');
                $tienDichVu = 0;

                foreach ($dichVuSoLuong as $idDichVu => $soLuong) {
                    $dichVu = $dichVuTheoId->get($idDichVu);
                    if (!$dichVu || (int) $dichVu->tinh_trang !== 1) {
                        throw new \RuntimeException('Dich vu khong ton tai hoac da bi xoa!');
                    }

                    if ((bool) ($dichVu->can_quan_ly_ton_kho ?? true) && (int) $dichVu->so_luong_ton < (int) $soLuong) {
                        throw new \RuntimeException('Dich vu ' . $dichVu->ten_dich_vu . ' khong du ton kho!');
                    }

                    $tienDichVu += $dichVu->gia * (int) $soLuong;
                }

                $tienVe = $dsVe->sum('gia_ve');
                $tongTien = $tienVe + $tienDichVu;
                $tienGiamGia = 0;
                $now = Carbon::now('Asia/Ho_Chi_Minh');

                $maVoucher = trim((string) $request->ma_code);
                $voucher = $this->timVoucherHopLe($maVoucher, $user, $now, lockForUpdate: true);
                if ($maVoucher !== '' && !$voucher) {
                    throw new \RuntimeException('Voucher không còn khả dụng. Vui lòng chọn lại hoặc bỏ mã để tiếp tục.');
                }
                $voucherApDung = null;

                if ($voucher && $tongTien >= $voucher->so_tien_toi_da) {
                    $tienGiamGia = $tongTien * $voucher->so_giam_gia / 100;
                    if ($tienGiamGia > $voucher->so_tien_giam_gia) {
                        $tienGiamGia = $voucher->so_tien_giam_gia;
                    }
                    $voucherApDung = $voucher;
                }

                if ($tongTien - $tienGiamGia <= 0) {
                    throw new \RuntimeException('Đơn chuyển khoản cần có số tiền lớn hơn 0. Vui lòng chọn lại voucher.');
                }

                $donHang = DonHang::create([
                    'payment_mode' => SepayPaymentConfig::mode(),
                    'id_khach_hang' => $user->id,
                    'ngay_dat' => $now,
                    'ma_don_hang' => 'DH' . substr(Str::uuid()->toString(), 0, 8),
                    'tien_thuc_nhan' => $tongTien - $tienGiamGia,
                    'tong_tien' => $tongTien,
                    'giam_gia' => $tienGiamGia,
                    'is_thanh_toan' => 0,
                    'trang_thai' => DonHang::TRANG_THAI_CHO_THANH_TOAN,
                    'id_voucher' => $voucherApDung ? $voucherApDung->id : 0
                ]);

                if ($voucherApDung) {
                    $voucherApDung->increment('so_lan_da_dung');
                }

                $updatedTickets = Ve::where('id_don_hang', 0)
                    ->whereIn('id', $listVe)
                    ->update([
                        'id_don_hang' => $donHang->id,
                        'updated_at' => $now,
                    ]);

                if ($updatedTickets !== count($listVe)) {
                    throw new \RuntimeException('Ve cua ban da co nguoi khac mua roi!');
                }

                foreach ($dichVuSoLuong as $idDichVu => $soLuong) {
                    $dichVu = $dichVuTheoId->get($idDichVu);
                    $soLuong = (int) $soLuong;
                    $soLuongGiuKho = ($dichVu->can_quan_ly_ton_kho ?? true) ? $soLuong : 0;

                    if ($soLuongGiuKho > 0) {
                        $dichVu->decrement('so_luong_ton', $soLuongGiuKho);
                    }

                    ChiTietDichVu::create([
                        'id_don_hang' => $donHang->id,
                        'id_dich_vu' => $idDichVu,
                        'so_luong' => $soLuong,
                        'so_luong_giu_kho' => $soLuongGiuKho,
                        'don_gia' => $dichVu->gia,
                        'thanh_tien' => $dichVu->gia * $soLuong,
                        'trang_thai_chuan_bi' => ChiTietDichVu::CHO_CHUAN_BI,
                        'ghi_chu' => ''
                    ]);
                }

                return [
                    '_id_don_hang_gui_mail' => $donHang->id,
                    'ma_don_hang' => $donHang->ma_don_hang,
                    'payment_mode' => $donHang->payment_mode,
                    'tong_tien' => $tongTien,
                    'giam_gia' => $tienGiamGia,
                    'tien_thuc_nhan' => $tongTien - $tienGiamGia,
                    'han_thanh_toan' => $donHang->hanThanhToan()->toIso8601String(),
                    'remaining_seconds' => $donHang->soGiayConLaiThanhToan(),
                    'ten_phim' => $suatChieu->ten_phim,
                    'ngay_chieu' => $suatChieu->ngay_chieu,
                    'gio_chieu' => $suatChieu->thoi_gian_bat_dau,
                    'danh_sach_ghe' => $dsVe->pluck('ten_ghe')->values(),
                ];
            });

            $idDonHangGuiMail = $result['_id_don_hang_gui_mail'] ?? null;
            unset($result['_id_don_hang_gui_mail']);

            if ($idDonHangGuiMail) {
                $donHangGuiMail = DonHang::find($idDonHangGuiMail);
                if ($donHangGuiMail) {
                    MailDatVeService::dispatch($donHangGuiMail);
                }
            }

            return response()->json([
                'status' => true,
                'message' => 'Da tao don hang thanh cong!',
                'data' => $result,
            ]);
        } catch (\RuntimeException $e) {
            return response()->json([
                'status' => 0,
                'message' => $e->getMessage(),
            ]);
        } catch (\Throwable $e) {
            Log::error('Loi thanhToan: ' . $e->getMessage());

            return response()->json([
                'status' => false,
                'message' => 'Chua the tao don dat ve luc nay. Vui long thu lai sau.',
            ], 500);
        }
    }

    /**
     * @OA\Get(
     *     path="/client/dat-ve/{id_suat_chieu}",
     *     tags={"Đặt vé - Khách hàng"},
     *     summary="Lấy danh sách vé/ghế theo suất chiếu",
     *     description="Lấy tất cả ghế và trạng thái của suất chiếu để hiển thị sơ đồ ghế",
     *     security={{"clientBearerAuth": {}}},
     *
     *     @OA\Parameter(
     *         name="id_suat_chieu",
     *         in="path",
     *         required=true,
     *         description="ID của suất chiếu",
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Lấy dữ liệu thành công",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="boolean", example=true),
     *             @OA\Property(
     *                 property="data",
     *                 type="array",
     *                 description="Danh sách vé/ghế",
     *                 @OA\Items(
     *                     @OA\Property(property="id", type="integer", example=1),
     *                     @OA\Property(property="ma_ve", type="string", example="VE12345678"),
     *                     @OA\Property(property="ten_ghe", type="string", example="H8"),
     *                     @OA\Property(property="gia_ve", type="number", example=20000),
     *                     @OA\Property(property="id_don_hang", type="integer", example=0, description="0: Chưa đặt, >0: Đã đặt"),
     *                     @OA\Property(property="id_suat_chieu", type="integer", example=1),
     *                     @OA\Property(property="tinh_trang", type="integer", example=1, description="1: Có thể đặt, 2: Đã thanh toán")
     *                 )
     *             ),
     *             @OA\Property(
     *                 property="thong_tin_phim",
     *                 type="object",
     *                 @OA\Property(property="ten_phim", type="string", example="Avengers: Endgame"),
     *                 @OA\Property(property="ngon_ngu", type="string", example="Tiếng Anh - Phụ đề Việt"),
     *                 @OA\Property(property="hinh_anh", type="string", example="avengers.jpg"),
     *                 @OA\Property(property="ngay_chieu", type="string", format="date", example="2025-11-28"),
     *                 @OA\Property(property="thoi_gian_bat_dau", type="string", format="time", example="19:30:00"),
     *                 @OA\Property(property="thoi_gian_ket_thuc", type="string", format="time", example="22:30:00")
     *             ),
     *             @OA\Property(property="hang_ngang", type="integer", example=8, description="Số ghế mỗi hàng")
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Suất chiếu không tồn tại hoặc phòng chưa có ghế",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Suất chiếu không tồn tại!")
     *         )
     *     )
     * )
     */
    public function getAllVeBySuatChieu($id_suat_chieu)
    {
        SuatChieuCleanupService::cleanupExpired();
        app(DonHangController::class)->capNhatDonQuaHanThanhToan();

        $id_suat_chieu = (int) (request()->route('id_suat_chieu') ?? $id_suat_chieu);
        $suatChieuData = DB::table('suat_chieus')
            ->where('id', $id_suat_chieu)
            ->first();
        if (!$suatChieuData) {
            return response()->json([
                'status' => false,
                'message' => 'Suất chiếu không tồn tại!'
            ]);
        }

        if ((int) $suatChieuData->tinh_trang !== 1) {
            return response()->json([
                'status' => false,
                'message' => 'Suat chieu da huy hoac khong con hoat dong, khong the dat ve!',
            ], 409);
        }

        if (SuatChieuCleanupService::hasStarted($suatChieuData->ngay_chieu, $suatChieuData->thoi_gian_bat_dau)) {
            return response()->json([
                'status' => false,
                'message' => 'Suất chiếu đã quá thời gian đặt vé!'
            ]);
        }

        $tinhTrangPhim = DB::table('phims')
            ->where('id', $suatChieuData->id_phim)
            ->value('tinh_trang');

        if ((int) $tinhTrangPhim !== 2) {
            return response()->json([
                'status' => false,
                'message' => 'Phim sap chieu hoac ngung chieu chua the dat ve!'
            ]);
        }

        $suatChieu = new SuatChieu();
        $suatChieu->id = $suatChieuData->id;
        $suatChieu->id_phim = $suatChieuData->id_phim;
        $suatChieu->id_phong_chieu = $suatChieuData->id_phong_chieu;
        $suatChieu->ngay_chieu = $suatChieuData->ngay_chieu;
        $suatChieu->thoi_gian_bat_dau = $suatChieuData->thoi_gian_bat_dau;
        $suatChieu->thoi_gian_ket_thuc = $suatChieuData->thoi_gian_ket_thuc;
        $suatChieu->tinh_trang = $suatChieuData->tinh_trang;
        $ketQuaTaoVe = VeGenerationService::ensureForSuatChieu($suatChieu);
        if (!$ketQuaTaoVe['status']) {
            return response()->json([
                'status' => false,
                'message' => 'Khong the tao ve. Phong chieu chua co ghe!',
            ]);
        }
        $data = $this->layVeHopLeTheoSuatChieu($id_suat_chieu, $suatChieu->id_phong_chieu);
        if ($data->isEmpty()) {
            return response()->json([
                'status' => false,
                'message' => 'Khong the tao ve. Phong chieu chua co ghe hop le!',
            ]);
        }
        if ($data->isEmpty()) {
            $ketQuaTaoVe = VeGenerationService::ensureForSuatChieu($suatChieu);
            if ($ketQuaTaoVe['status']) {
                $data = $this->sapXepVeTheoTenGhe(Ve::where('id_suat_chieu', $id_suat_chieu)->get());
            } else {
                return response()->json([
                    'status' => false,
                    'message' => 'Không thể tạo vé. Phòng chiếu chưa có ghế!',
                ]);
            }
        }

        // Lấy thông tin phòng chiếu và phim
        $data = $this->ganThongTinGiuGhe($data);

        $phong_chieu = PhongChieu::find($suatChieu->id_phong_chieu);
        $phim = SuatChieu::where('suat_chieus.id', $id_suat_chieu)
            ->join('phims', 'phims.id', 'suat_chieus.id_phim')
            ->select('suat_chieus.*', 'phims.ten_phim', 'phims.ngon_ngu', 'phims.hinh_anh')
            ->first();

        return response()->json([
            'status'        => true,
            'data'          => $data,
            'thong_tin_phim'      => $phim,
            'hang_ngang' => $phong_chieu ? $phong_chieu->hang_ngang : null,
            'server_time' => Carbon::now(DonHang::APP_TIMEZONE)->toIso8601String(),
            'polling_interval_seconds' => 5,
        ]);
    }

    private function layVeHopLeTheoSuatChieu(int $idSuatChieu, int $idPhongChieu)
    {
        $validSeatNames = Ghe::where('id_phong_chieu', $idPhongChieu)
            ->pluck('ten_ghe')
            ->map(fn($tenGhe) => (string) $tenGhe)
            ->all();

        if (empty($validSeatNames)) {
            return collect();
        }

        return $this->sapXepVeTheoTenGhe(
            Ve::where('id_suat_chieu', $idSuatChieu)
                ->whereIn('ten_ghe', $validSeatNames)
                ->get()
        );
    }

    private function ganThongTinGiuGhe($tickets)
    {
        $user = Auth::guard('sanctum')->user();
        $orderIds = $tickets
            ->pluck('id_don_hang')
            ->map(fn($id) => (int) $id)
            ->filter(fn($id) => $id > 0)
            ->unique()
            ->values();

        $orders = DonHang::whereIn('id', $orderIds)->get()->keyBy('id');

        return $tickets->map(function ($ticket) use ($orders, $user) {
            $ticket->hold_status = 'available';
            $ticket->hold_expires_at = null;
            $ticket->hold_remaining_seconds = 0;
            $ticket->is_hold_by_me = false;

            if ((int) $ticket->tinh_trang === Ve::DA_HUY) {
                $ticket->hold_status = 'cancelled';
                return $ticket;
            }

            if ((int) $ticket->tinh_trang === Ve::DA_THANH_TOAN) {
                $ticket->hold_status = 'paid';
                return $ticket;
            }

            $order = $orders->get((int) $ticket->id_don_hang);
            if ($order && !$order->daHuy() && !$order->daThanhToan()) {
                $ticket->hold_status = 'held';
                $ticket->hold_expires_at = $order->hanThanhToan()->toIso8601String();
                $ticket->hold_remaining_seconds = $order->soGiayConLaiThanhToan();
                $ticket->is_hold_by_me = $user && (int) $order->id_khach_hang === (int) $user->id;
                return $ticket;
            }

            if ($order && $order->daThanhToan()) {
                $ticket->hold_status = 'paid';
            }

            return $ticket;
        });
    }

    private function sapXepVeTheoTenGhe($tickets)
    {
        return $tickets
            ->sortBy(function ($ticket) {
                preg_match('/^([A-Za-z]+)(\d+)$/', (string) $ticket->ten_ghe, $matches);

                if (!$matches) {
                    return (string) $ticket->ten_ghe;
                }

                return sprintf('%s%04d', strtoupper($matches[1]), (int) $matches[2]);
            })
            ->values();
    }

    private function maLoaiGheTheoGia($giaVe): string
    {
        $giaVe = (int) $giaVe;

        if ($giaVe >= 85000) {
            return 'ghe_doi';
        }

        if ($giaVe > 65000) {
            return 'ghe_vip';
        }

        return 'ghe_thuong';
    }

    private function khoiTaoVeChoSuatChieu(SuatChieu $suatChieu): bool
    {
        return VeGenerationService::ensureForSuatChieu($suatChieu)['status'];

        // Lấy danh sách ghế của phòng chiếu
        $danhSachGhe = Ghe::where('id_phong_chieu', $suatChieu->id_phong_chieu)->get();

        if ($danhSachGhe->isEmpty()) {
            return false;
        }

        // Tạo vé cho từng ghế
        $now = Carbon::now();
        $insert = $danhSachGhe->map(function ($ghe) use ($suatChieu, $now) {
            return [
                'ma_ve' => 'VE' . strtoupper(Str::random(8)),
                'gia_ve' => $this->tinhGiaVeTheoKhungGio($suatChieu->thoi_gian_bat_dau, $ghe->gia_ghe),
                'id_don_hang' => 0,
                'id_suat_chieu' => $suatChieu->id,
                'ten_ghe' => $ghe->ten_ghe,
                'ma_loai_ghe' => $ghe->ma_loai_ghe ?? $this->maLoaiGheTheoGia($ghe->gia_ghe),
                'tinh_trang' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        })->toArray();

        Ve::insert($insert);

        return true;
    }

    private function tinhGiaVeTheoKhungGio($thoiGianBatDau, $giaGhe)
    {
        $giaCoBan = (int)$giaGhe;
        $gio = (int)substr($thoiGianBatDau, 0, 2);

        // Tăng giá theo khung giờ
        if ($gio >= 19) { // Suất tối
            $giaCoBan += 10000;
        } elseif ($gio >= 14) { // Suất chiều
            $giaCoBan += 5000;
        }

        return $giaCoBan;
    }
    /**
     * @OA\Post(
     *     path="/client/dat-ve/thanh-toan",
     *     tags={"Đặt vé - Khách hàng"},
     *     summary="Thanh toán và tạo đơn hàng",
     *     description="Tạo đơn hàng mới từ danh sách vé và dịch vụ đã chọn, áp dụng voucher nếu có",
     *     security={{"clientBearerAuth": {}}},
     *
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"list_ben_phai"},
     *             @OA\Property(
     *                 property="list_ben_phai",
     *                 type="array",
     *                 description="Danh sách vé và dịch vụ đã chọn",
     *                 @OA\Items(
     *                     @OA\Property(property="id", type="integer", example=1, description="ID của vé hoặc dịch vụ"),
     *                     @OA\Property(property="type", type="integer", example=1, description="1: Vé, 2: Dịch vụ")
     *                 )
     *             ),
     *             @OA\Property(property="ma_code", type="string", example="SALE40OFF", description="Mã voucher (optional)")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Tạo đơn hàng thành công",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Đã tạo đơn hàng thành công!"),
     *             @OA\Property(
     *                 property="data",
     *                 type="object",
     *                 @OA\Property(property="ma_don_hang", type="string", example="DHdd2d8eac"),
     *                 @OA\Property(property="tong_tien", type="number", example=65000),
     *                 @OA\Property(property="giam_gia", type="number", example=26000),
     *                 @OA\Property(property="tien_thuc_nhan", type="number", example=39000)
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Vé đã được người khác mua",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="integer", example=0),
     *             @OA\Property(property="message", type="string", example="Vé của bạn đã có người khác mua rồi!")
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Chưa đăng nhập",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Bạn chưa đăng nhập")
     *         )
     *     )
     * )
     */
    public function thanhToan(Request $request)
    {
        $user = Auth::guard('sanctum')->user();
        if (!$user || !($user instanceof \App\Models\KhachHang)) {
            return response()->json([
                'status'    => false,
                'message'   => 'Bạn chưa đăng nhập'
            ]);
        }
        if (!SepayPaymentConfig::enabled()) {
            return response()->json([
                'status' => false,
                'message' => 'Thanh toán trực tuyến chưa được bật.',
            ], 503);
        }

        return $this->thanhToanAnToan($request, $user);
    }
    /**
     * @OA\Get(
     *     path="/client/dich-vu/get-data",
     *     tags={"Đặt vé - Khách hàng"},
     *     summary="Lấy danh sách dịch vụ",
     *     description="Lấy tất cả dịch vụ (bắp rang, nước ngọt, combo...) có sẵn",
     *     security={{"clientBearerAuth": {}}},
     *
     *     @OA\Response(
     *         response=200,
     *         description="Lấy dữ liệu thành công",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Lấy dữ liệu dịch vụ thành công"),
     *             @OA\Property(
     *                 property="data",
     *                 type="array",
     *                 @OA\Items(
     *                     @OA\Property(property="id", type="integer", example=1),
     *                     @OA\Property(property="ten_dich_vu", type="string", example="Bắp Rang Bơ"),
     *                     @OA\Property(property="gia", type="number", example=45000),
     *                     @OA\Property(property="hinh_anh", type="string", example="popcorn.jpg"),
     *                     @OA\Property(property="mo_ta", type="string", example="Bắp rang bơ thơm ngon")
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Chưa đăng nhập",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Bạn chưa đăng nhập")
     *         )
     *     )
     * )
     */
    public function getAllDichVu()
    {
        $user = Auth::guard('sanctum')->user();
        if (!$user || !($user instanceof \App\Models\KhachHang)) {
            return response()->json([
                'status'    => false,
                'message'   => 'Bạn chưa đăng nhập'
            ]);
        }
        $data = DichVu::where('tinh_trang', 1)
            ->where(function ($query) {
                $query->where('can_quan_ly_ton_kho', false)
                    ->orWhere('so_luong_ton', '>', 0);
            })
            ->orderBy('ten_dich_vu')
            ->get()
            ->map(function ($dichVu) {
                $soLuongTon = (int) ($dichVu->so_luong_ton ?? 0);
                $nguongCanhBao = (int) ($dichVu->nguong_canh_bao_ton ?? 0);
                $canQuanLyTonKho = (bool) ($dichVu->can_quan_ly_ton_kho ?? true);

                return array_merge($dichVu->toArray(), [
                    'so_luong_ton' => $soLuongTon,
                    'can_quan_ly_ton_kho' => $canQuanLyTonKho,
                    'het_hang' => $canQuanLyTonKho && $soLuongTon <= 0,
                    'sap_het_hang' => $canQuanLyTonKho && $soLuongTon > 0 && $soLuongTon <= $nguongCanhBao,
                ]);
            });
        return response()->json([
            'status' => true,
            'message' => 'Lấy dữ liệu dịch vụ thành công',
            'data' => $data
        ]);
    }
    /**
     * @OA\Post(
     *     path="/client/ap-voucher",
     *     tags={"Đặt vé - Khách hàng"},
     *     summary="Kiểm tra và áp dụng voucher",
     *     description="Kiểm tra mã voucher có hợp lệ không (còn hạn, đang hoạt động)",
     *     security={{"clientBearerAuth": {}}},
     *
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"ma_code"},
     *             @OA\Property(property="ma_code", type="string", example="SALE40OFF", description="Mã voucher cần kiểm tra")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Voucher hợp lệ",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Đã áp mã voucher thành công!"),
     *             @OA\Property(
     *                 property="data",
     *                 type="object",
     *                 @OA\Property(property="id", type="integer", example=1),
     *                 @OA\Property(property="ma_code", type="string", example="SALE40OFF"),
     *                 @OA\Property(property="so_giam_gia", type="number", example=40, description="Phần trăm giảm giá"),
     *                 @OA\Property(property="so_tien_toi_da", type="number", example=0, description="Số tiền đơn hàng tối thiểu"),
     *                 @OA\Property(property="so_tien_giam_gia", type="number", example=50000, description="Số tiền giảm tối đa"),
     *                 @OA\Property(property="thoi_gian_bat_dau", type="string", format="date-time"),
     *                 @OA\Property(property="thoi_gian_ket_thuc", type="string", format="date-time")
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Voucher không hợp lệ",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Voucher đã hết hạn hoặc không đúng")
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Chưa đăng nhập",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Bạn chưa đăng nhập")
     *         )
     *     )
     * )
     */
    public function apVoucher(Request $request)
    {
        $user = Auth::guard('sanctum')->user();
        if (!$user || !($user instanceof \App\Models\KhachHang)) {
            return response()->json([
                'status'    => false,
                'message'   => 'Bạn chưa đăng nhập'
            ]);
        } else {
            $now  = Carbon::now('Asia/Ho_Chi_Minh');
            $data = $this->timVoucherHopLe($request->ma_code, $user, $now);
            if ($data) {
                return response()->json([
                    'status'    => true,
                    'message'   => 'Đã áp mã voucher thành công!',
                    'data'      => $data
                ]);
            } else {
                return response()->json([
                    'status'    => false,
                    'message'   => 'Voucher đã hết hạn hoặc không đúng',
                ]);
            }
        }
    }

    private function timVoucherHopLe(?string $maCode, KhachHang $user, Carbon $now, bool $lockForUpdate = false): ?Voucher
    {
        if ($maCode === null || $maCode === '') {
            return null;
        }

        $query = Voucher::where('ma_code', $maCode)
            ->whereDate('thoi_gian_bat_dau', '<=', $now)
            ->whereDate('thoi_gian_ket_thuc', '>=', $now)
            ->where('tinh_trang', 1);

        if (Schema::hasColumn('vouchers', 'id_khach_hang')) {
            $query->where(function ($query) use ($user) {
                $query->whereNull('id_khach_hang')
                    ->orWhere('id_khach_hang', $user->id);
            });
        }

        if (Schema::hasColumn('vouchers', 'so_lan_su_dung') && Schema::hasColumn('vouchers', 'so_lan_da_dung')) {
            $query->where(function ($query) {
                $query->where('so_lan_su_dung', '<=', 0)
                    ->orWhereColumn('so_lan_da_dung', '<', 'so_lan_su_dung');
            });
        }

        return ($lockForUpdate ? $query->lockForUpdate() : $query)->first();
    }

    /**
     * @OA\Post(
     *     path="/admin/ve/in-ve",
     *     tags={"Vé"},
     *     summary="Quét mã vé (Scanner)",
     *     description="Quét mã vạch vé để lấy thông tin chi tiết vé, khách hàng, phim, suất chiếu",
     *     security={{"adminBearerAuth": {}}},
     *
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"noi_dung"},
     *             @OA\Property(property="noi_dung", type="string", example="VE2024120001", description="Mã vé cần quét")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Tìm thấy vé",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="integer", example=1),
     *             @OA\Property(
     *                 property="message",
     *                 type="string",
     *                 example="Đã tìm thấy vé",
     *                 description="Có thể là: 'Đã tìm thấy vé', 'Vé chưa thanh toán', hoặc 'Vé đã check-in trước đó'"
     *             ),
     *             @OA\Property(
     *                 property="data",
     *                 type="object",
     *                 @OA\Property(property="ma_ve", type="string", example="VE2024120001"),
     *                 @OA\Property(property="ten_phim", type="string", example="Avengers: Endgame"),
     *                 @OA\Property(property="hinh_anh", type="string", example="avengers.jpg"),
     *                 @OA\Property(property="ten_khach_hang", type="string", example="Nguyễn Văn A"),
     *                 @OA\Property(property="so_dien_thoai", type="string", example="0901234567"),
     *                 @OA\Property(property="ngay_chieu", type="string", format="date", example="2024-12-25"),
     *                 @OA\Property(property="gio_chieu", type="string", example="18:30 - 21:15", description="Đã format sẵn từ backend"),
     *                 @OA\Property(property="ten_phong", type="string", example="Phòng 1"),
     *                 @OA\Property(property="ten_ghe", type="string", example="J5"),
     *                 @OA\Property(property="gia_ve", type="number", example=800000),
     *                 @OA\Property(property="is_thanh_toan", type="integer", example=1, description="1: Đã thanh toán, 0: Chưa"),
     *                 @OA\Property(property="is_check_in", type="integer", example=0, description="1: Đã check-in, 0: Chưa")
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Vé không tồn tại",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="integer", example=0),
     *             @OA\Property(property="message", type="string", example="Vé không tồn tại hoặc chưa thanh toán.")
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
    public function inVe(Request $request)
    {
        $user = Auth::guard('sanctum')->user();
        if ($user->is_master != 1) {
            $id_chuc_nang = 11;
            $id_chuc_vu   = $user->id_chuc_vu;
            $check        = PhanQuyen::where('id_chuc_vu', $id_chuc_vu)->where('id_chuc_nang', $id_chuc_nang)->first();
            if (!$check) {
                return response()->json([
                    'status'    =>  0,
                    'message'   =>  'Bạn không có quyền thực hiện chức năng này!'
                ]);
            }
        }
        $ve = Ve::where('ves.ma_ve', $request->noi_dung)
            ->join('don_hangs', 'don_hangs.id', 'ves.id_don_hang')
            ->join('khach_hangs', 'khach_hangs.id', 'don_hangs.id_khach_hang')
            ->join('suat_chieus', 'suat_chieus.id', 'ves.id_suat_chieu')
            ->join('phong_chieus', 'phong_chieus.id', 'suat_chieus.id_phong_chieu')
            ->join('phims', 'phims.id', 'suat_chieus.id_phim')
            // ->where('don_hangs.is_thanh_toan', 1)
            ->select(
                'ves.ma_ve',
                'ves.ten_ghe',
                'ves.gia_ve',
                'ves.is_check_in',
                'phims.ten_phim',
                'phims.hinh_anh',

                'khach_hangs.ho_va_ten as ten_khach_hang',
                'khach_hangs.so_dien_thoai',
                'suat_chieus.ngay_chieu',
                'suat_chieus.thoi_gian_bat_dau as gio_chieu',
                'suat_chieus.thoi_gian_ket_thuc',
                'phong_chieus.ten_phong',
                'don_hangs.is_thanh_toan',
                'don_hangs.payment_mode'
            )
            ->first();
        if ($ve) {
            if ($ve->payment_mode === SepayPaymentConfig::SANDBOX) {
                return response()->json(['status' => false, 'message' => 'Vé thử nghiệm không có giá trị sử dụng.'], 403);
            }
            $ve->gio_chieu = substr($ve->gio_chieu, 0, 5) . ' - ' . substr($ve->thoi_gian_ket_thuc, 0, 5);
            unset($ve->thoi_gian_ket_thuc);
            $message = 'Đã tìm thấy vé';
            if ($ve->is_thanh_toan == 0) {
                $message = 'Vé chưa thanh toán';
            } else if ($ve->is_check_in == 1) {
                $message = 'Vé đã check-in trước đó';
            }
            return response()->json([
                'status'  => 1,
                'message' => $message,
                'data'    => $ve
            ]);
        } else {
            return response()->json([
                'status'  => 0,
                'message' => 'Vé không tồn tại hoặc chưa thanh toán.'
            ]);
        }
    }

    /**
     * @OA\Post(
     *     path="/admin/ve/check-in",
     *     tags={"Vé"},
     *     summary="Check-in vé (Scanner)",
     *     description="Xác nhận check-in vé khi khách hàng vào phòng chiếu. Chỉ cho phép check-in vé đã thanh toán.",
     *     security={{"adminBearerAuth": {}}},
     *
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"ma_ve"},
     *             @OA\Property(property="ma_ve", type="string", example="VE2024120001", description="Mã vé cần check-in")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Check-in thành công",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Check-in thành công!")
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Lỗi validation",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="boolean", example=false),
     *             @OA\Property(
     *                 property="message",
     *                 type="string",
     *                 example="Vé không tồn tại!",
     *                 description="Có thể là: 'Vé không tồn tại!', 'Vé chưa thanh toán, không thể check-in!', hoặc 'Vé này đã được check-in trước đó!'"
     *             )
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
    public function checkInVe(Request $request)
    {
        $user = Auth::guard('sanctum')->user();
        if ($user->is_master != 1) {
            $id_chuc_nang = 11;
            $id_chuc_vu   = $user->id_chuc_vu;
            $check        = PhanQuyen::where('id_chuc_vu', $id_chuc_vu)->where('id_chuc_nang', $id_chuc_nang)->first();
            if (!$check) {
                return response()->json([
                    'status'    =>  0,
                    'message'   =>  'Bạn không có quyền thực hiện chức năng này!'
                ]);
            }
        }
        $ve = Ve::where('ves.ma_ve', $request->ma_ve)
            ->join('don_hangs', 'don_hangs.id', 'ves.id_don_hang')
            ->select('ves.*', 'don_hangs.is_thanh_toan', 'don_hangs.payment_mode')
            ->first();
        if (!$ve) {
            return response()->json([
                'status'    =>  false,
                'message'   =>  'Vé không tồn tại!'
            ]);
        }
        if ($ve->payment_mode === SepayPaymentConfig::SANDBOX) {
            return response()->json(['status' => false, 'message' => 'Vé thử nghiệm không thể check-in.'], 403);
        }
        if ($ve->is_thanh_toan == 0) {
            return response()->json([
                'status'    =>  false,
                'message'   =>  'Vé chưa thanh toán, không thể check-in!'
            ]);
        }
        if ($ve->is_check_in == 1) {
            return response()->json([
                'status'    =>  false,
                'message'   =>  'Vé này đã được check-in trước đó!'
            ]);
        }
        $ve->is_check_in = 1;
        $ve->save();
        return response()->json([
            'status'    =>  true,
            'message'   =>  'Check-in thành công!'
        ]);
    }
}
