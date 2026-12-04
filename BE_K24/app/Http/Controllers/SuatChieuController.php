<?php

namespace App\Http\Controllers;

use App\Models\PhanQuyen;
use App\Models\Phim;
use App\Models\SuatChieu;
use App\Models\Ve;
use App\Services\SuatChieuCleanupService;
use App\Services\VeGenerationService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class SuatChieuController extends BaseController
{
    private const APP_TIMEZONE = 'Asia/Ho_Chi_Minh';

    private function normalizeTime(?string $time): ?string
    {
        $time = trim((string) $time);

        if (preg_match('/^\d{2}:\d{2}$/', $time)) {
            return $time . ':00';
        }

        if (preg_match('/^\d{2}:\d{2}:\d{2}$/', $time)) {
            return $time;
        }

        return null;
    }

    private function roomScheduleQuery($idPhongChieu, string $ngayChieu, ?int $ignoreId = null)
    {
        $query = SuatChieu::where('id_phong_chieu', $idPhongChieu)
            ->where('ngay_chieu', $ngayChieu)
            ->where('tinh_trang', '!=', 0);

        if ($ignoreId) {
            $query->where('id', '<>', $ignoreId);
        }

        return $query;
    }

    private function prepareShowtimeData(Request $request, ?int $ignoreId = null): array
    {
        $request->validate(['tinh_trang' => ['required', 'integer', 'in:1,2,3']]);
        foreach (['id_phim', 'id_phong_chieu', 'ngay_chieu', 'thoi_gian_bat_dau', 'tinh_trang'] as $field) {
            if (!$request->filled($field)) {
                return [
                    'status' => false,
                    'message' => 'Vui lòng nhập đầy đủ thông tin suất chiếu.',
                ];
            }
        }

        $phim = Phim::find($request->id_phim);
        if (!$phim) {
            return [
                'status' => false,
                'message' => 'Không tìm thấy phim để tạo suất chiếu.',
            ];
        }

        $thoiLuong = (int) $phim->thoi_luong;
        if ($thoiLuong <= 0) {
            return [
                'status' => false,
                'message' => 'Phim chưa có thời lượng hợp lệ nên không thể tính giờ kết thúc.',
            ];
        }

        $ngayChieu = (string) $request->ngay_chieu;
        $gioBatDau = $this->normalizeTime($request->thoi_gian_bat_dau);
        if (!$gioBatDau) {
            return [
                'status' => false,
                'message' => 'Giờ bắt đầu không hợp lệ.',
            ];
        }

        $startText = $ngayChieu . ' ' . $gioBatDau;
        try {
            $batDau = Carbon::createFromFormat('Y-m-d H:i:s', $startText, self::APP_TIMEZONE);
            if ($batDau->format('Y-m-d H:i:s') !== $startText) {
                throw new \InvalidArgumentException();
            }
        } catch (\Throwable $e) {
            return [
                'status' => false,
                'message' => 'Ngày chiếu hoặc giờ bắt đầu không hợp lệ.',
            ];
        }

        $ketThuc = $batDau->copy()->addMinutes($thoiLuong);
        if ($ketThuc->toDateString() !== $ngayChieu) {
            return [
                'status' => false,
                'message' => 'Suất chiếu phải kết thúc trong cùng ngày chiếu.',
            ];
        }

        $gioKetThuc = $ketThuc->format('H:i:s');

        $duplicated = $this->roomScheduleQuery($request->id_phong_chieu, $ngayChieu, $ignoreId)
            ->where('thoi_gian_bat_dau', $gioBatDau)
            ->first();

        if ($duplicated) {
            return [
                'status' => false,
                'message' => 'Suất chiếu đã tồn tại trong phòng này vào ' . $this->formatTime($gioBatDau) . ' ngày ' . $this->formatDate($ngayChieu) . '.',
            ];
        }

        $conflict = $this->roomScheduleQuery($request->id_phong_chieu, $ngayChieu, $ignoreId)
            ->where('thoi_gian_bat_dau', '<', $gioKetThuc)
            ->where('thoi_gian_ket_thuc', '>', $gioBatDau)
            ->first();

        if ($conflict) {
            return [
                'status' => false,
                'message' => 'Phòng chiếu đã có suất từ ' . $this->formatTime($conflict->thoi_gian_bat_dau) . ' đến ' . $this->formatTime($conflict->thoi_gian_ket_thuc) . ' ngày ' . $this->formatDate($ngayChieu) . '.',
            ];
        }

        return [
            'status' => true,
            'data' => [
                'id_phim'            => $request->id_phim,
                'id_phong_chieu'     => $request->id_phong_chieu,
                'ngay_chieu'         => $ngayChieu,
                'thoi_gian_bat_dau'  => $gioBatDau,
                'thoi_gian_ket_thuc' => $gioKetThuc,
                'tinh_trang'         => $request->tinh_trang,
            ],
        ];
    }

    private function formatDate(?string $date): string
    {
        if (!$date) {
            return '';
        }

        $parts = explode('-', substr($date, 0, 10));
        return count($parts) === 3 ? $parts[2] . '/' . $parts[1] . '/' . $parts[0] : $date;
    }

    private function formatTime(?string $time): string
    {
        return $time ? substr($time, 0, 5) : '';
    }

    /**
     * @OA\Get(
     *     path="/admin/suat-chieu/get-data",
     *     tags={"Suất chiếu"},
     *     summary="Lấy danh sách suất chiếu",
     *     description="Lấy tất cả suất chiếu trong hệ thống với thông tin phim và phòng chiếu",
     *     security={{"adminBearerAuth": {}}},
     *
     *     @OA\Response(
     *         response=200,
     *         description="Thành công",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Lấy dữ liệu suất chiếu thành công"),
     *             @OA\Property(
     *                 property="data",
     *                 type="array",
     *                 @OA\Items(
     *                     @OA\Property(property="id", type="integer", example=1),
     *                     @OA\Property(property="id_phim", type="integer", example=1),
     *                     @OA\Property(property="id_phong_chieu", type="integer", example=1),
     *                     @OA\Property(property="ngay_chieu", type="string", format="date", example="2025-01-15"),
     *                     @OA\Property(property="thoi_gian_bat_dau", type="string", format="time", example="14:00:00"),
     *                     @OA\Property(property="thoi_gian_ket_thuc", type="string", format="time", example="16:30:00"),
     *                     @OA\Property(property="tinh_trang", type="integer", example=1),
     *                     @OA\Property(property="ten_phim", type="string", example="Avengers: Endgame"),
     *                     @OA\Property(property="ten_phong", type="string", example="Phòng 1"),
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
        SuatChieuCleanupService::cleanupExpired();
        SuatChieuCleanupService::cleanupCancelled();

        $user = Auth::guard('sanctum')->user();
        // Nếu là master admin thì bỏ qua kiểm tra quyền
        if ($user->is_master != 1) {
            $id_chuc_nang = 2;
            $id_chuc_vu   = $user->id_chuc_vu;
            $check        = PhanQuyen::where('id_chuc_vu', $id_chuc_vu)->where('id_chuc_nang', $id_chuc_nang)->first();
            if (!$check) {
                return response()->json([
                    'status'    =>  0,
                    'message'   =>  'Bạn không có quyền thực hiện chức năng này!'
                ]);
            }
        }

        $suatChieu = SuatChieu::join('phims', 'phims.id', 'suat_chieus.id_phim')
            ->join('phong_chieus', 'phong_chieus.id', 'suat_chieus.id_phong_chieu')
            ->select('suat_chieus.*', 'phims.ten_phim', 'phong_chieus.ten_phong')
            ->orderBy('suat_chieus.ngay_chieu')
            ->orderBy('suat_chieus.thoi_gian_bat_dau')
            ->orderBy('suat_chieus.id')
            ->get();
        return response()->json([
            'status'  => true,
            'message' => 'Lấy dữ liệu suất chiếu thành công',
            'data'    => $suatChieu,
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
                'message' => 'Khong the xoa toan bo suat chieu khi da co ve thanh toan.'
            ], 409);
        }

        $user = Auth::guard('sanctum')->user();
        if ($user->is_master != 1) {
            $id_chuc_nang = 2;
            $id_chuc_vu   = $user->id_chuc_vu;
            $check        = PhanQuyen::where('id_chuc_vu', $id_chuc_vu)->where('id_chuc_nang', $id_chuc_nang)->first();
            if (!$check) {
                return response()->json([
                    'status'    =>  0,
                    'message'   =>  'Bạn không có quyền thực hiện chức năng này!'
                ]);
            }
        }

        $result = DB::transaction(function () {
            $soSuatChieu = SuatChieu::count();
            $soVe = Ve::count();

            Ve::query()->delete();
            SuatChieu::query()->delete();

            return [
                'so_suat_chieu' => $soSuatChieu,
                'so_ve' => $soVe,
            ];
        });

        return response()->json([
            'status' => true,
            'message' => 'Xóa toàn bộ suất chiếu thành công',
            'data' => $result,
        ]);
    }

    /**
     * @OA\Post(
     *     path="/admin/suat-chieu/add-data",
     *     tags={"Suất chiếu"},
     *     summary="Thêm suất chiếu mới",
     *     description="Tạo suất chiếu mới trong hệ thống",
     *     security={{"adminBearerAuth": {}}},
     *
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"id_phim","id_phong_chieu","ngay_chieu","thoi_gian_bat_dau","thoi_gian_ket_thuc","tinh_trang"},
     *             @OA\Property(property="id_phim", type="integer", example=1),
     *             @OA\Property(property="id_phong_chieu", type="integer", example=1),
     *             @OA\Property(property="ngay_chieu", type="string", format="date", example="2025-01-15"),
     *             @OA\Property(property="thoi_gian_bat_dau", type="string", format="time", example="14:00:00"),
     *             @OA\Property(property="thoi_gian_ket_thuc", type="string", format="time", example="16:30:00"),
     *             @OA\Property(property="tinh_trang", type="integer", example=1)
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Thành công",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Thêm suất chiếu thành công")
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
            $id_chuc_nang = 2;
            $id_chuc_vu   = $user->id_chuc_vu;
            $check        = PhanQuyen::where('id_chuc_vu', $id_chuc_vu)->where('id_chuc_nang', $id_chuc_nang)->first();
            if (!$check) {
                return response()->json([
                    'status'    =>  0,
                    'message'   =>  'Bạn không có quyền thực hiện chức năng này!'
                ]);
            }
        }

        $showtime = $this->prepareShowtimeData($request);
        if (!$showtime['status']) {
            return response()->json([
                'status' => false,
                'message' => $showtime['message'],
            ]);
        }

        SuatChieu::create($showtime['data']);

        return response()->json([
            'status' => true,
            'message' => 'Thêm suất chiếu thành công',
        ]);
    }

    /**
     * @OA\Post(
     *     path="/admin/suat-chieu/update",
     *     tags={"Suất chiếu"},
     *     summary="Cập nhật suất chiếu",
     *     description="Cập nhật thông tin suất chiếu trong hệ thống",
     *     security={{"adminBearerAuth": {}}},
     *
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"id","id_phim","id_phong_chieu","ngay_chieu","thoi_gian_bat_dau","thoi_gian_ket_thuc","tinh_trang"},
     *             @OA\Property(property="id", type="integer", example=1),
     *             @OA\Property(property="id_phim", type="integer", example=1),
     *             @OA\Property(property="id_phong_chieu", type="integer", example=1),
     *             @OA\Property(property="ngay_chieu", type="string", format="date", example="2025-01-15"),
     *             @OA\Property(property="thoi_gian_bat_dau", type="string", format="time", example="14:00:00"),
     *             @OA\Property(property="thoi_gian_ket_thuc", type="string", format="time", example="16:30:00"),
     *             @OA\Property(property="tinh_trang", type="integer", example=1)
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Thành công",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Cập nhật suất chiếu thành công")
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
            $id_chuc_nang = 2;
            $id_chuc_vu   = $user->id_chuc_vu;
            $check        = PhanQuyen::where('id_chuc_vu', $id_chuc_vu)->where('id_chuc_nang', $id_chuc_nang)->first();
            if (!$check) {
                return response()->json([
                    'status'    =>  0,
                    'message'   =>  'Bạn không có quyền thực hiện chức năng này!'
                ]);
            }
        }

        $suatChieu = SuatChieu::find($request->id);
        if (!$suatChieu) {
            return response()->json([
                'status' => false,
                'message' => 'Không tìm thấy suất chiếu cần cập nhật.',
            ]);
        }

        $showtime = $this->prepareShowtimeData($request, (int) $request->id);
        if (!$showtime['status']) {
            return response()->json([
                'status' => false,
                'message' => $showtime['message'],
            ]);
        }

        $suatChieu->update($showtime['data']);

        return response()->json([
            'status' => true,
            'message' => 'Cập nhật suất chiếu thành công',
        ]);
    }

    /**
     * @OA\Post(
     *     path="/admin/suat-chieu/delete",
     *     tags={"Suất chiếu"},
     *     summary="Xóa suất chiếu",
     *     description="Xóa suất chiếu khỏi hệ thống",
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
     *             @OA\Property(property="message", type="string", example="Xóa suất chiếu thành công")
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
            $id_chuc_nang = 2;
            $id_chuc_vu   = $user->id_chuc_vu;
            $check        = PhanQuyen::where('id_chuc_vu', $id_chuc_vu)->where('id_chuc_nang', $id_chuc_nang)->first();
            if (!$check) {
                return response()->json([
                    'status'    =>  0,
                    'message'   =>  'Bạn không có quyền thực hiện chức năng này!'
                ]);
            }
        }

        $suatChieu = SuatChieu::find($request->id);
        if (!$suatChieu) {
            return response()->json([
                'status' => false,
                'message' => 'Không tìm thấy suất chiếu cần hủy.',
            ]);
        }

        if (SuatChieuCleanupService::hasProtectedBusiness([$suatChieu->id])) {
            return response()->json([
                'status' => false,
                'message' => 'Suat chieu da co ve thanh toan hoac check-in. Vui long xu ly hoan tien/huy ve truoc khi huy suat.',
            ], 409);
        }

        $suatChieu->update(['tinh_trang' => 0]);

        return response()->json([
            'status' => true,
            'message' => 'Hủy suất chiếu thành công. Suất chiếu sẽ tự động xóa sau 3 ngày.',
        ]);
    }

    /**
     * @OA\Post(
     *     path="/admin/suat-chieu/change-status",
     *     tags={"Suất chiếu"},
     *     summary="Thay đổi trạng thái suất chiếu",
     *     description="Thay đổi trạng thái hoạt động của suất chiếu trong hệ thống",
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
     *             @OA\Property(property="message", type="string", example="Thay đổi trạng thái suất chiếu thành công")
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
            $id_chuc_nang = 2;
            $id_chuc_vu   = $user->id_chuc_vu;
            $check        = PhanQuyen::where('id_chuc_vu', $id_chuc_vu)->where('id_chuc_nang', $id_chuc_nang)->first();
            if (!$check) {
                return response()->json([
                    'status'    =>  0,
                    'message'   =>  'Bạn không có quyền thực hiện chức năng này!'
                ]);
            }
        }

        $suat_chieu = SuatChieu::findOrFail($request->id);
        if (!in_array((int) $suat_chieu->tinh_trang, [1, 2], true)) {
            return response()->json(['status' => false, 'message' => 'Chỉ có thể tạm tắt hoặc mở lại suất đang hoạt động.'], 422);
        }
        $suat_chieu->tinh_trang = (int) $suat_chieu->tinh_trang === 1 ? 2 : 1;
        $suat_chieu->save();

        return response()->json([
            'status' => true,
            'message' => 'Thay đổi trạng thái suất chiếu thành công',
        ]);
    }
    /**
     * @OA\Post(
     *     path="/admin/suat-chieu/tao-ve-auto",
     *     tags={"Suất chiếu"},
     *     summary="Tạo vé tự động cho suất chiếu",
     *     description="Tự động sinh vé cho suất chiếu dựa trên danh sách ghế của phòng chiếu. Mỗi ghế sẽ tương ứng với một vé.",
     *     security={{"adminBearerAuth": {}}},
     *
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"id", "id_phong_chieu"},
     *             @OA\Property(property="id", type="integer", example=1, description="ID của suất chiếu"),
     *             @OA\Property(property="id_phong_chieu", type="integer", example=1, description="ID của phòng chiếu")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Tạo vé thành công",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Tạo vé tự động cho suất chiếu thành công"),
     *             @OA\Property(property="data", type="object", description="Thông tin request")
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Lỗi nghiệp vụ",
     *         @OA\JsonContent(
     *             oneOf={
     *                 @OA\Schema(
     *                     @OA\Property(property="status", type="integer", example=0),
     *                     @OA\Property(property="message", type="string", example="Đã tạo vé cho suất chiếu này")
     *                 ),
     *                 @OA\Schema(
     *                     @OA\Property(property="status", type="integer", example=0),
     *                     @OA\Property(property="message", type="string", example="Phòng chiếu này hiện chưa có ghế")
     *                 )
     *             }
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
    public function taoVeAuto(Request $request)
    {
        SuatChieuCleanupService::cleanupExpired();

        $user = Auth::guard('sanctum')->user();
        // Nếu là master admin thì bỏ qua kiểm tra quyền
        if ($user->is_master != 1) {
            $id_chuc_nang = 2;
            $id_chuc_vu   = $user->id_chuc_vu;
            $check        = PhanQuyen::where('id_chuc_vu', $id_chuc_vu)->where('id_chuc_nang', $id_chuc_nang)->first();
            if (!$check) {
                return response()->json([
                    'status'    =>  0,
                    'message'   =>  'Bạn không có quyền thực hiện chức năng này!'
                ]);
            }
        }

        $suatChieu = SuatChieu::find($request->id);
        if (!$suatChieu) {
            return response()->json([
                'status' => 0,
                'message' => 'Không tìm thấy suất chiếu!',
            ]);
        }

        $ketQuaTaoVe = VeGenerationService::ensureForSuatChieu($suatChieu);

        return response()->json([
            'status' => $ketQuaTaoVe['status'],
            'message' => $ketQuaTaoVe['message'],
            'data' => [
                'created' => $ketQuaTaoVe['created'],
                'total' => $ketQuaTaoVe['total'],
            ],
        ]);

        /*
        $check = Ve::where('id_suat_chieu', $request->id)->first();
        if ($check) {
            return response()->json([
                'status' => 0,
                'message' => 'Đã tạo vé cho suất chiếu này',
            ]);
        }

        $danhSachGhe = Ghe::where('id_phong_chieu', $request->id_phong_chieu)->get();
        $data = $request->all();


        if (count($danhSachGhe) > 0) {
            foreach ($danhSachGhe as $ghe) {
                do {
                    $ma_ve = 'VE' . strtoupper(substr(Str::uuid()->toString(), 0, 8));
                } while (Ve::where('ma_ve', $ma_ve)->exists());
                Ve::create([
                    'ma_ve'             => $ma_ve,
                    'gia_ve'            => $ghe->gia_ghe,
                    'id_don_hang'       => 0,
                    'id_suat_chieu'     => $request->id,
                    'ten_ghe'           => $ghe->ten_ghe,
                    'tinh_trang'        => $ghe->tinh_trang,
                ]);
            }
            return response()->json([
                'status' => true,
                'message' => 'Tạo vé tự động cho suất chiếu thành công',
                'data'  => $data
            ]);
        } else {
            return response()->json([
                'status' => 0,
                'message' => 'Phòng chiếu này hiện chưa có ghế',
            ]);
        }
        */
    }

    public function taoVeAutoTatCa(Request $request)
    {
        SuatChieuCleanupService::cleanupExpired();

        $user = Auth::guard('sanctum')->user();
        if ($user->is_master != 1) {
            $id_chuc_nang = 2;
            $id_chuc_vu   = $user->id_chuc_vu;
            $check        = PhanQuyen::where('id_chuc_vu', $id_chuc_vu)->where('id_chuc_nang', $id_chuc_nang)->first();
            if (!$check) {
                return response()->json([
                    'status'    =>  0,
                    'message'   =>  'Bạn không có quyền thực hiện chức năng này!'
                ]);
            }
        }

        $query = SuatChieu::where('tinh_trang', 1)
            ->orderBy('ngay_chieu')
            ->orderBy('thoi_gian_bat_dau')
            ->orderBy('id');

        if ($request->filled('ids') && is_array($request->ids)) {
            $ids = collect($request->ids)
                ->map(fn ($id) => (int) $id)
                ->filter()
                ->unique()
                ->values();

            if ($ids->isNotEmpty()) {
                $query->whereIn('id', $ids);
            }
        }

        $suatChieus = $query->get();

        if ($suatChieus->isEmpty()) {
            return response()->json([
                'status' => false,
                'message' => 'Không có suất chiếu đang hoạt động để tạo vé.',
                'data' => [
                    'showtimes' => 0,
                    'created' => 0,
                    'total' => 0,
                    'created_showtimes' => 0,
                    'unchanged_showtimes' => 0,
                    'failed_showtimes' => 0,
                    'details' => [],
                ],
            ]);
        }

        $summary = [
            'showtimes' => $suatChieus->count(),
            'created' => 0,
            'total' => 0,
            'created_showtimes' => 0,
            'unchanged_showtimes' => 0,
            'failed_showtimes' => 0,
            'details' => [],
        ];

        foreach ($suatChieus as $suatChieu) {
            $ketQuaTaoVe = VeGenerationService::ensureForSuatChieu($suatChieu);

            $created = (int) ($ketQuaTaoVe['created'] ?? 0);
            $total = (int) ($ketQuaTaoVe['total'] ?? 0);

            if ($ketQuaTaoVe['status']) {
                $summary['created'] += $created;
                $summary['total'] += $total;

                if ($created > 0) {
                    $summary['created_showtimes']++;
                } else {
                    $summary['unchanged_showtimes']++;
                }
            } else {
                $summary['failed_showtimes']++;
            }

            $summary['details'][] = [
                'id_suat_chieu' => $suatChieu->id,
                'created' => $created,
                'total' => $total,
                'status' => (bool) $ketQuaTaoVe['status'],
                'message' => $ketQuaTaoVe['message'],
            ];
        }

        $message = 'Đã xử lý ' . $summary['showtimes'] . ' suất chiếu, tạo mới ' . $summary['created'] . ' vé.';
        if ($summary['failed_showtimes'] > 0) {
            $message .= ' Có ' . $summary['failed_showtimes'] . ' suất chưa tạo được vé.';
        }
        if ($summary['unchanged_showtimes'] > 0) {
            $message .= ' ' . $summary['unchanged_showtimes'] . ' suất đã đủ vé.';
        }

        return response()->json([
            'status' => true,
            'message' => $message,
            'data' => $summary,
        ]);
    }
}
