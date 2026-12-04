<?php

namespace App\Http\Controllers;

use App\Models\Ghe;
use App\Models\PhanQuyen;
use App\Models\SuatChieu;
use App\Models\Ve;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class GheController extends BaseController
{
    /**
     * @OA\Get(
     *     path="/admin/ghe/get-data",
     *     tags={"Ghế"},
     *     summary="Lấy danh sách ghế",
     *     description="Lấy tất cả ghế trong hệ thống với thông tin phòng chiếu",
     *     security={{"adminBearerAuth": {}}},
     *
     *     @OA\Response(
     *         response=200,
     *         description="Thành công",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Lấy dữ liệu ghế thành công"),
     *             @OA\Property(
     *                 property="data",
     *                 type="array",
     *                 @OA\Items(
     *                     @OA\Property(property="id", type="integer", example=1),
     *                     @OA\Property(property="ten_ghe", type="string", example="A01"),
     *                     @OA\Property(property="gia_ghe", type="number", example=100000),
     *                     @OA\Property(property="tinh_trang", type="integer", example=1),
     *                     @OA\Property(property="id_phong_chieu", type="integer", example=1),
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
    public function getData(Request $request)
    {
        $user = Auth::guard('sanctum')->user();
        // Nếu là master admin thì bỏ qua kiểm tra quyền
        if ($user->is_master != 1) {
            $id_chuc_nang = 10;
            $id_chuc_vu   = $user->id_chuc_vu;
            $check        = PhanQuyen::where('id_chuc_vu', $id_chuc_vu)->where('id_chuc_nang', $id_chuc_nang)->first();
            if (!$check) {
                return response()->json([
                    'status'    =>  0,
                    'message'   =>  'Bạn không có quyền thực hiện chức năng này!'
                ]);
            }
        }

        $query = Ghe::join('phong_chieus', 'phong_chieus.id', 'ghes.id_phong_chieu')
            ->select('ghes.*', 'phong_chieus.ten_phong');

        $search = trim((string) $request->input('search', ''));
        if ($search !== '') {
            if (preg_match('/^[A-Za-z]+\d+$/', $search)) {
                $query->where('ghes.ten_ghe', strtoupper($search));
            } elseif (ctype_digit($search)) {
                $query->where('ghes.gia_ghe', (int) $search);
            } else {
            $like = '%' . $search . '%';
            $query->where(function ($query) use ($like) {
                $query->where('ghes.ten_ghe', 'like', $like)
                    ->orWhere('ghes.gia_ghe', 'like', $like)
                    ->orWhere('ghes.ma_loai_ghe', 'like', $like)
                    ->orWhere('phong_chieus.ten_phong', 'like', $like);
            });
            }
        }

        $query->orderBy('phong_chieus.ten_phong')
            ->orderBy('ghes.ten_ghe');

        if ($request->has('per_page') || $request->has('page') || $search !== '') {
            $perPage = max(1, min((int) $request->input('per_page', 50), 100));
            $page = max(1, (int) $request->input('page', 1));
            $ghe = $query->paginate($perPage, ['*'], 'page', $page);

            return response()->json([
                'status'  => true,
                'message' => 'Lay du lieu ghe thanh cong',
                'data'    => $ghe->items(),
                'total'   => $ghe->total(),
                'current_page' => $ghe->currentPage(),
                'per_page' => $ghe->perPage(),
                'last_page' => $ghe->lastPage(),
            ]);
        }

        $ghe = $query->get();
        return response()->json([
            'status'  => true,
            'message' => 'Lấy dữ liệu ghế thành công',
            'data'    => $ghe,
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
                'message' => 'Khong the xoa toan bo ghe khi da co ve thanh toan.'
            ], 409);
        }

        $user = Auth::guard('sanctum')->user();
        if ($user->is_master != 1) {
            $id_chuc_nang = 10;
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
            $soGhe = Ghe::count();
            $soVe = Ve::count();

            Ve::query()->delete();
            Ghe::query()->delete();

            return [
                'so_ghe' => $soGhe,
                'so_ve' => $soVe,
            ];
        });

        return response()->json([
            'status' => true,
            'message' => 'XĂ³a toĂ n bá»™ gháº¿ thĂ nh cĂ´ng',
            'data' => $result,
        ]);
    }

    /**
     * @OA\Post(
     *     path="/admin/ghe/add-data",
     *     tags={"Ghế"},
     *     summary="Thêm ghế mới",
     *     description="Tạo ghế mới trong hệ thống",
     *     security={{"adminBearerAuth": {}}},
     *
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"ten_ghe","gia_ghe","tinh_trang","id_phong_chieu"},
     *             @OA\Property(property="ten_ghe", type="string", example="A01"),
     *             @OA\Property(property="gia_ghe", type="number", example=100000),
     *             @OA\Property(property="tinh_trang", type="integer", example=1),
     *             @OA\Property(property="id_phong_chieu", type="integer", example=1)
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Thành công",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Thêm ghế thành công")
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
        $this->validateSeat($request);
        $user = Auth::guard('sanctum')->user();
        // Nếu là master admin thì bỏ qua kiểm tra quyền
        if ($user->is_master != 1) {
            $id_chuc_nang = 10;
            $id_chuc_vu   = $user->id_chuc_vu;
            $check        = PhanQuyen::where('id_chuc_vu', $id_chuc_vu)->where('id_chuc_nang', $id_chuc_nang)->first();
            if (!$check) {
                return response()->json([
                    'status'    =>  0,
                    'message'   =>  'Bạn không có quyền thực hiện chức năng này!'
                ]);
            }
        }

        Ghe::create([
            'ten_ghe'           => $request->ten_ghe,
            'gia_ghe'           => $request->gia_ghe,
            'ma_loai_ghe'       => $request->ma_loai_ghe ?? $this->maLoaiGheTheoGia($request->gia_ghe),
            'tinh_trang'        => $request->tinh_trang,
            'id_phong_chieu'    => $request->id_phong_chieu
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Thêm ghế thành công',
        ]);
    }

    /**
     * @OA\Post(
     *     path="/admin/ghe/update",
     *     tags={"Ghế"},
     *     summary="Cập nhật ghế",
     *     description="Cập nhật thông tin ghế trong hệ thống",
     *     security={{"adminBearerAuth": {}}},
     *
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"id","ten_ghe","gia_ghe","tinh_trang","id_phong_chieu"},
     *             @OA\Property(property="id", type="integer", example=1),
     *             @OA\Property(property="ten_ghe", type="string", example="A01"),
     *             @OA\Property(property="gia_ghe", type="number", example=100000),
     *             @OA\Property(property="tinh_trang", type="integer", example=1),
     *             @OA\Property(property="id_phong_chieu", type="integer", example=1)
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Thành công",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Cập nhật ghế thành công")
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
        $this->validateSeat($request);
        $user = Auth::guard('sanctum')->user();
        // Nếu là master admin thì bỏ qua kiểm tra quyền
        if ($user->is_master != 1) {
            $id_chuc_nang = 10;
            $id_chuc_vu   = $user->id_chuc_vu;
            $check        = PhanQuyen::where('id_chuc_vu', $id_chuc_vu)->where('id_chuc_nang', $id_chuc_nang)->first();
            if (!$check) {
                return response()->json([
                    'status'    =>  0,
                    'message'   =>  'Bạn không có quyền thực hiện chức năng này!'
                ]);
            }
        }

        Ghe::where('id', $request->id)->update([
            'ten_ghe'           => $request->ten_ghe,
            'gia_ghe'           => $request->gia_ghe,
            'ma_loai_ghe'       => $request->ma_loai_ghe ?? $this->maLoaiGheTheoGia($request->gia_ghe),
            'tinh_trang'        => $request->tinh_trang,
            'id_phong_chieu'    => $request->id_phong_chieu
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Cập nhật ghế thành công',
        ]);
    }

    /**
     * @OA\Post(
     *     path="/admin/ghe/delete",
     *     tags={"Ghế"},
     *     summary="Xóa ghế",
     *     description="Xóa ghế khỏi hệ thống",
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
     *             @OA\Property(property="message", type="string", example="Xóa ghế thành công")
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
            $id_chuc_nang = 10;
            $id_chuc_vu   = $user->id_chuc_vu;
            $check        = PhanQuyen::where('id_chuc_vu', $id_chuc_vu)->where('id_chuc_nang', $id_chuc_nang)->first();
            if (!$check) {
                return response()->json([
                    'status'    =>  0,
                    'message'   =>  'Bạn không có quyền thực hiện chức năng này!'
                ]);
            }
        }

        $ghe = Ghe::find($request->id);
        if (!$ghe) {
            return response()->json([
                'status' => false,
                'message' => 'Khong tim thay ghe can xoa.',
            ], 404);
        }

        $hasShowtime = SuatChieu::where('id_phong_chieu', $ghe->id_phong_chieu)->exists();
        $hasIssuedTicket = Ve::join('suat_chieus', 'suat_chieus.id', '=', 'ves.id_suat_chieu')
            ->where('suat_chieus.id_phong_chieu', $ghe->id_phong_chieu)
            ->where('ves.ten_ghe', $ghe->ten_ghe)
            ->where(function ($query) {
                $query->where('ves.id_don_hang', '>', 0)
                    ->orWhere('ves.tinh_trang', Ve::DA_THANH_TOAN)
                    ->orWhere('ves.is_check_in', 1);
            })
            ->exists();

        if ($hasShowtime || $hasIssuedTicket) {
            $ghe->update(['tinh_trang' => 0]);

            return response()->json([
                'status' => true,
                'message' => 'Ghe da co lien ket suat chieu/ve nen da chuyen sang trang thai ngung su dung thay vi xoa.',
            ]);
        }

        $ghe->delete();
        return response()->json([
            'status' => true,
            'message' => 'Xóa ghế thành công',
        ]);
    }

    /**
     * @OA\Post(
     *     path="/admin/ghe/change-status",
     *     tags={"Ghế"},
     *     summary="Thay đổi trạng thái ghế",
     *     description="Thay đổi trạng thái hoạt động của ghế trong hệ thống",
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
     *             @OA\Property(property="message", type="string", example="Thay đổi trạng thái ghế thành công")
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
            $id_chuc_nang = 10;
            $id_chuc_vu   = $user->id_chuc_vu;
            $check        = PhanQuyen::where('id_chuc_vu', $id_chuc_vu)->where('id_chuc_nang', $id_chuc_nang)->first();
            if (!$check) {
                return response()->json([
                    'status'    =>  0,
                    'message'   =>  'Bạn không có quyền thực hiện chức năng này!'
                ]);
            }
        }

        $ghe = Ghe::where('id', $request->id)->first();
        $ghe->tinh_trang = !$ghe->tinh_trang;
        $ghe->save();

        return response()->json([
            'status' => true,
            'message' => 'Thay đổi trạng thái ghế thành công',
        ]);
    }

    private function validateSeat(Request $request): void
    {
        $request->validate([
            'ten_ghe' => ['required', 'string', 'max:30'],
            'gia_ghe' => ['required', 'integer', 'min:0'],
            'id_phong_chieu' => ['required', 'integer', 'exists:phong_chieus,id'],
            'tinh_trang' => ['required', 'integer', 'in:0,1'],
        ], ['gia_ghe.min' => 'Giá ghế không được âm.']);
    }

    private function maLoaiGheTheoGia($giaGhe): string
    {
        $giaGhe = (int) $giaGhe;

        if ($giaGhe >= 85000) {
            return 'ghe_doi';
        }

        if ($giaGhe > 65000) {
            return 'ghe_vip';
        }

        return 'ghe_thuong';
    }
}
