<?php

namespace App\Http\Controllers;

use App\Models\Phim;
use App\Models\PhanQuyen;
use App\Models\SuatChieu;
use App\Services\SuatChieuCleanupService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class PhimController extends BaseController
{
    /**
     * @OA\Get(
     *     path="/admin/phim/get-data",
     *     tags={"Phim"},
     *     summary="Lấy danh sách phim",
     *     description="Lấy tất cả phim trong hệ thống",
     *     security={{"adminBearerAuth": {}}},
     *
     *     @OA\Response(
     *         response=200,
     *         description="Thành công",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="boolean", example=true),
     *             @OA\Property(
     *                 property="data",
     *                 type="array",
     *                 @OA\Items(
     *                     @OA\Property(property="id", type="integer", example=1),
     *                     @OA\Property(property="ten_phim", type="string", example="Avengers: Endgame"),
     *                     @OA\Property(property="mo_ta", type="string", example="Phim siêu anh hùng"),
     *                     @OA\Property(property="thoi_luong", type="integer", example=180),
     *                     @OA\Property(property="ngay_khoi_chieu", type="string", format="date", example="2023-01-01"),
     *                     @OA\Property(property="tinh_trang", type="integer", example=1)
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
     *     )
     * )
     */
    public function getData()
    {
        $user = Auth::guard('sanctum')->user();
        // Nếu là master admin thì bỏ qua kiểm tra quyền
        if ($user->is_master != 1) {
            $id_chuc_nang = 1;
            $id_chuc_vu   = $user->id_chuc_vu;
            $check        = PhanQuyen::where('id_chuc_vu', $id_chuc_vu)->where('id_chuc_nang', $id_chuc_nang)->first();
            if (!$check) {
                return response()->json([
                    'status'    =>  0,
                    'message'   =>  'Bạn không có quyền thực hiện chức năng này!'
                ]);
            }
        }

        $data = Phim::all();
        return response()->json([
            'status'  => true,
            'message' => 'Lấy dữ liệu phim thành công',
            'data'    => $data,
        ]);
    }

    /**
     * @OA\Post(
     *     path="/admin/phim/add-data",
     *     tags={"Phim"},
     *     summary="Thêm phim mới",
     *     description="Tạo phim mới trong hệ thống",
     *     security={{"adminBearerAuth": {}}},
     *
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"ten_phim","dao_dien","dien_vien","hinh_anh","quoc_gia","nha_san_xuat","trailer","ngay_phat_hanh","ngon_ngu","the_loai","thoi_luong","noi_dung","tinh_trang"},
     *             @OA\Property(property="ten_phim", type="string", example="Avengers: Endgame"),
     *             @OA\Property(property="dao_dien", type="string", example="Anthony và Joe Russo"),
     *             @OA\Property(property="dien_vien", type="string", example="Robert Downey Jr., Chris Evans"),
     *             @OA\Property(property="hinh_anh", type="string", example="avengers.jpg"),
     *             @OA\Property(property="quoc_gia", type="string", example="Mỹ"),
     *             @OA\Property(property="nha_san_xuat", type="string", example="Marvel Studios"),
     *             @OA\Property(property="trailer", type="string", example="https://youtube.com/..."),
     *             @OA\Property(property="ngay_phat_hanh", type="string", format="date", example="2019-04-26"),
     *             @OA\Property(property="ngon_ngu", type="string", example="Tiếng Anh"),
     *             @OA\Property(property="the_loai", type="string", example="Hành động, Phiêu lưu"),
     *             @OA\Property(property="thoi_luong", type="integer", example=181),
     *             @OA\Property(property="noi_dung", type="string", example="Nội dung phim..."),
     *             @OA\Property(property="tinh_trang", type="integer", example=1)
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Thành công",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Thêm phim thành công")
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
            $id_chuc_nang = 1;
            $id_chuc_vu   = $user->id_chuc_vu;
            $check        = PhanQuyen::where('id_chuc_vu', $id_chuc_vu)->where('id_chuc_nang', $id_chuc_nang)->first();
            if (!$check) {
                return response()->json([
                    'status'    =>  0,
                    'message'   =>  'Bạn không có quyền thực hiện chức năng này!'
                ]);
            }
        }

        $this->validateMovie($request);
        Phim::create([
            'ten_phim'          => $request->ten_phim,
            'dao_dien'          => $request->dao_dien,
            'dien_vien'         => $request->dien_vien,
            'hinh_anh'          => $request->hinh_anh,
            'quoc_gia'          => $request->quoc_gia,
            'nha_san_xuat'      => $request->nha_san_xuat,
            'trailer'           => $request->trailer,
            'ngay_phat_hanh'    => $request->ngay_phat_hanh,
            'ngon_ngu'          => $request->ngon_ngu,
            'the_loai'          => $request->the_loai,
            'thoi_luong'        => $request->thoi_luong,
            'noi_dung'          => $request->noi_dung,
            'tinh_trang'        => $request->tinh_trang,
        ]);
        return response()->json([
            'status' => true,
            'message' => 'Thêm phim thành công'
        ]);
    }

    /**
     * @OA\Post(
     *     path="/admin/phim/update",
     *     tags={"Phim"},
     *     summary="Cập nhật phim",
     *     description="Cập nhật thông tin phim trong hệ thống",
     *     security={{"adminBearerAuth": {}}},
     *
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"id","ten_phim","dao_dien","dien_vien","hinh_anh","quoc_gia","nha_san_xuat","trailer","ngay_phat_hanh","ngon_ngu","the_loai","thoi_luong","noi_dung","tinh_trang"},
     *             @OA\Property(property="id", type="integer", example=1),
     *             @OA\Property(property="ten_phim", type="string", example="Avengers: Endgame"),
     *             @OA\Property(property="dao_dien", type="string", example="Anthony và Joe Russo"),
     *             @OA\Property(property="dien_vien", type="string", example="Robert Downey Jr., Chris Evans"),
     *             @OA\Property(property="hinh_anh", type="string", example="avengers.jpg"),
     *             @OA\Property(property="quoc_gia", type="string", example="Mỹ"),
     *             @OA\Property(property="nha_san_xuat", type="string", example="Marvel Studios"),
     *             @OA\Property(property="trailer", type="string", example="https://youtube.com/..."),
     *             @OA\Property(property="ngay_phat_hanh", type="string", format="date", example="2019-04-26"),
     *             @OA\Property(property="ngon_ngu", type="string", example="Tiếng Anh"),
     *             @OA\Property(property="the_loai", type="string", example="Hành động, Phiêu lưu"),
     *             @OA\Property(property="thoi_luong", type="integer", example=181),
     *             @OA\Property(property="noi_dung", type="string", example="Nội dung phim..."),
     *             @OA\Property(property="tinh_trang", type="integer", example=1)
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Thành công",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Cập nhật phim Avengers: Endgame thành công")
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
            $id_chuc_nang = 1;
            $id_chuc_vu   = $user->id_chuc_vu;
            $check        = PhanQuyen::where('id_chuc_vu', $id_chuc_vu)->where('id_chuc_nang', $id_chuc_nang)->first();
            if (!$check) {
                return response()->json([
                    'status'    =>  0,
                    'message'   =>  'Bạn không có quyền thực hiện chức năng này!'
                ]);
            }
        }

        $this->validateMovie($request, (int) $request->id);
        Phim::where('id', $request->id)->update([
            'ten_phim'          => $request->ten_phim,
            'dao_dien'          => $request->dao_dien,
            'dien_vien'         => $request->dien_vien,
            'hinh_anh'          => $request->hinh_anh,
            'quoc_gia'          => $request->quoc_gia,
            'nha_san_xuat'      => $request->nha_san_xuat,
            'trailer'           => $request->trailer,
            'ngay_phat_hanh'    => $request->ngay_phat_hanh,
            'ngon_ngu'          => $request->ngon_ngu,
            'the_loai'          => $request->the_loai,
            'thoi_luong'        => $request->thoi_luong,
            'noi_dung'          => $request->noi_dung,
            'tinh_trang'        => $request->tinh_trang,
        ]);

        return response()->json([
            'status'    => true,
            'message'   => 'Cập nhật phim ' . $request->ten_phim . ' thành công',
        ]);
    }

    /**
     * @OA\Post(
     *     path="/admin/phim/delete",
     *     tags={"Phim"},
     *     summary="Xóa phim",
     *     description="Xóa phim khỏi hệ thống",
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
     *             @OA\Property(property="message", type="string", example="Xóa phim thành công")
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
            $id_chuc_nang = 1;
            $id_chuc_vu   = $user->id_chuc_vu;
            $check        = PhanQuyen::where('id_chuc_vu', $id_chuc_vu)->where('id_chuc_nang', $id_chuc_nang)->first();
            if (!$check) {
                return response()->json([
                    'status'    =>  0,
                    'message'   =>  'Bạn không có quyền thực hiện chức năng này!'
                ]);
            }
        }

        if (SuatChieu::where('id_phim', $request->id)->exists()) {
            Phim::where('id', $request->id)->update(['tinh_trang' => 0]);

            return response()->json([
                'status' => true,
                'message' => 'Phim da co suat chieu nen da chuyen sang trang thai ngung hoat dong thay vi xoa.'
            ]);
        }

        Phim::where('id', $request->id)->delete();
        return response()->json([
            'status' => true,
            'message' => 'Xóa phim thành công'
        ]);
    }

    /**
     * @OA\Post(
     *     path="/admin/phim/change-status",
     *     tags={"Phim"},
     *     summary="Thay đổi trạng thái phim",
     *     description="Thay đổi trạng thái hiển thị của phim trong hệ thống",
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
     *             @OA\Property(property="message", type="string", example="Thay đổi trạng thái phim thành công")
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
            $id_chuc_nang = 1;
            $id_chuc_vu   = $user->id_chuc_vu;
            $check        = PhanQuyen::where('id_chuc_vu', $id_chuc_vu)->where('id_chuc_nang', $id_chuc_nang)->first();
            if (!$check) {
                return response()->json([
                    'status'    =>  0,
                    'message'   =>  'Bạn không có quyền thực hiện chức năng này!'
                ]);
            }
        }

        $request->validate(['id' => ['required', 'integer', 'exists:phims,id'], 'tinh_trang' => ['required', 'integer', 'in:0,1,2']]);
        $movie = Phim::findOrFail($request->id);
        if ((int) $request->tinh_trang === Phim::DANG_CHIEU && $movie->ngay_phat_hanh
            && substr($movie->ngay_phat_hanh, 0, 10) > Carbon::now('Asia/Ho_Chi_Minh')->toDateString()) {
            throw ValidationException::withMessages(['ngay_phat_hanh' => 'Phim có ngày phát hành tương lai chưa thể chuyển sang đang chiếu.']);
        }
        $movie->update(['tinh_trang' => $request->tinh_trang]);
        return response()->json(['status' => true, 'message' => 'Thay đổi trạng thái phim thành công']);
    }

    /**
     * @OA\Get(
     *     path="/client/phim-dang-chieu/get-data",
     *     tags={"Phim"},
     *     summary="Lấy danh sách phim đang chiếu (client)",
     *     description="Trả về danh sách phim có tình trạng đang chiếu (tinh_trang = 2)",
     *
     *     @OA\Response(
     *         response=200,
     *         description="Thành công",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="boolean", example=true),
     *             @OA\Property(
     *                 property="data",
     *                 type="array",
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
     *                     @OA\Property(property="the_loai", type="string", nullable=true, example="Hành động, Viễn tưởng"),
     *                     @OA\Property(property="thoi_luong", type="integer", nullable=true, example=162),
     *                     @OA\Property(property="noi_dung", type="string", nullable=true, example="Nội dung mô tả phim..."),
     *                     @OA\Property(property="tinh_trang", type="integer", example=2),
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
    public function getDataClientPhimDangChieu(Request $request)
    {
        $data = $this->queryClientPhimTheoNgay(Phim::DANG_CHIEU, $request->ngay_chieu)->get();
        return response()->json([
            'status'    => true,
            'data'      => $data,
        ]);
    }
    /**
     * @OA\Get(
     *     path="/client/phim-sap-chieu/get-data",
     *     tags={"Phim"},
     *     summary="Lấy danh sách phim sắp chiếu (client)",
     *     description="Trả về danh sách phim có tình trạng sắp chiếu (tinh_trang = 1)",
     *
     *     @OA\Response(
     *         response=200,
     *         description="Thành công",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="boolean", example=true),
     *             @OA\Property(
     *                 property="data",
     *                 type="array",
     *                 @OA\Items(
     *                     type="object",
     *                     @OA\Property(property="id", type="integer", example=2),
     *                     @OA\Property(property="ten_phim", type="string", example="Dune: Part Two"),
     *                     @OA\Property(property="dao_dien", type="string", nullable=true, example="Denis Villeneuve"),
     *                     @OA\Property(property="dien_vien", type="string", nullable=true, example="Timothée Chalamet"),
     *                     @OA\Property(property="hinh_anh", type="string", nullable=true, example="https://example.com/dune.jpg"),
     *                     @OA\Property(property="quoc_gia", type="string", nullable=true, example="Mỹ"),
     *                     @OA\Property(property="nha_san_xuat", type="string", nullable=true, example="Legendary Pictures"),
     *                     @OA\Property(property="trailer", type="string", nullable=true, example="https://youtube.com/watch?v=..."),
     *                     @OA\Property(property="ngay_phat_hanh", type="string", format="date", nullable=true, example="2025-01-10"),
     *                     @OA\Property(property="ngon_ngu", type="string", nullable=true, example="Tiếng Anh"),
     *                     @OA\Property(property="the_loai", type="string", nullable=true, example="Khoa học viễn tưởng"),
     *                     @OA\Property(property="thoi_luong", type="integer", nullable=true, example=155),
     *                     @OA\Property(property="noi_dung", type="string", nullable=true, example="Nội dung mô tả phim..."),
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
    public function getDataClientPhimSapChieu(Request $request)
    {
        $data = $this->queryClientPhimTheoNgay(Phim::SAP_CHIEU, $request->ngay_chieu)->get();
        return response()->json([
            'status'    => true,
            'data'      => $data,
        ]);
    }

    private function validateMovie(Request $request, ?int $ignoreId = null): void
    {
        $dateRules = ['required', 'date_format:Y-m-d'];
        if ((int) $request->tinh_trang === Phim::DANG_CHIEU) $dateRules[] = 'before_or_equal:'.Carbon::now('Asia/Ho_Chi_Minh')->toDateString();
        if (is_string($request->ten_phim)) $request->merge(['ten_phim' => trim($request->ten_phim)]);
        $request->validate([
            'ten_phim' => ['required', 'string', 'max:255', Rule::unique('phims', 'ten_phim')->ignore($ignoreId)],
            'the_loai' => ['required', 'string', 'max:255'],
            'thoi_luong' => ['required', 'integer', 'between:1,500'],
            'ngay_phat_hanh' => $dateRules,
            'tinh_trang' => ['required', 'integer', 'in:0,1,2'],
            'trailer' => ['nullable', 'url:http,https', 'max:1000'],
            'hinh_anh' => ['nullable', 'string', 'max:2000'],
            'hinh_anh_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'ten_phim.unique' => 'Tên phim đã tồn tại.',
            'the_loai.required' => 'Vui lòng nhập thể loại.',
            'thoi_luong.required' => 'Vui lòng nhập thời lượng.',
            'thoi_luong.integer' => 'Thời lượng phải là số nguyên.',
            'thoi_luong.between' => 'Thời lượng phải từ 1 đến 500 phút.',
            'ngay_phat_hanh.required' => 'Vui lòng nhập ngày phát hành.',
            'ngay_phat_hanh.before_or_equal' => 'Phim có ngày phát hành tương lai chưa thể ở trạng thái đang chiếu.',
        ]);
        if ($request->filled('trailer')) {
            $url = $request->trailer;
            $host = strtolower((string) parse_url($url, PHP_URL_HOST));
            parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
            $path = trim((string) parse_url($url, PHP_URL_PATH), '/');
            $video = $host === 'youtu.be' ? $path : ($query['v'] ?? (preg_match('~^(?:embed|shorts)/([A-Za-z0-9_-]{11})$~', $path, $match) ? $match[1] : ''));
            if (!in_array($host, ['youtu.be', 'youtube.com', 'www.youtube.com', 'm.youtube.com', 'youtube-nocookie.com', 'www.youtube-nocookie.com'], true)
                || !is_string($video) || !preg_match('/^[A-Za-z0-9_-]{11}$/', $video)) {
                throw ValidationException::withMessages(['trailer' => 'Vui lòng nhập đường dẫn video YouTube hợp lệ.']);
            }
            $request->merge(['trailer' => 'https://www.youtube-nocookie.com/embed/'.$video]);
        }
        if ($request->hasFile('hinh_anh_file')) {
            $path = $request->file('hinh_anh_file')->store('posters', 'public_uploads');
            $request->merge(['hinh_anh' => $request->getSchemeAndHttpHost().'/uploads/'.$path]);
        } elseif ($request->filled('hinh_anh') && !(filter_var($request->hinh_anh, FILTER_VALIDATE_URL)
            && in_array(strtolower((string) parse_url($request->hinh_anh, PHP_URL_SCHEME)), ['http', 'https'], true))
            && !preg_match('~^/uploads/posters/[A-Za-z0-9._-]+$~', $request->hinh_anh)) {
            throw ValidationException::withMessages(['hinh_anh' => 'Vui lòng nhập URL ảnh hợp lệ hoặc chọn tệp ảnh.']);
        }
    }

    private function queryClientPhimTheoNgay(int $tinhTrang, ?string $ngayChieu)
    {
        $query = Phim::where('tinh_trang', $tinhTrang);

        if ($ngayChieu) {
            $query->whereExists(function ($subQuery) use ($ngayChieu) {
                $subQuery->select(DB::raw(1))
                    ->from('suat_chieus')
                    ->whereColumn('suat_chieus.id_phim', 'phims.id')
                    ->where('suat_chieus.ngay_chieu', $ngayChieu)
                    ->where('suat_chieus.tinh_trang', 1)
                    ->whereRaw('TIMESTAMP(suat_chieus.ngay_chieu, suat_chieus.thoi_gian_bat_dau) > ?', [SuatChieuCleanupService::currentSql()]);
            });
        }

        return $query;
    }
}
