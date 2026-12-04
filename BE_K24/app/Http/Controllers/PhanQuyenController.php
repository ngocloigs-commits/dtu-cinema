<?php

namespace App\Http\Controllers;

use App\Models\PhanQuyen;
use App\Services\AdminPermissionService;
use Illuminate\Http\Request;

class PhanQuyenController extends BaseController
{
    /**
     * @OA\Post(
     *     path="/admin/phan-quyen/chi-tiet-phan-quyen/add-data",
     *     tags={"Phân quyền"},
     *     summary="Thêm phân quyền",
     *     description="Cấp quyền (chức năng) cho một chức vụ trong hệ thống",
     *     security={{"adminBearerAuth": {}}},
     *
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"id_chuc_vu","id_chuc_nang"},
     *             @OA\Property(property="id_chuc_vu", type="integer", example=1, description="ID của chức vụ"),
     *             @OA\Property(property="id_chuc_nang", type="integer", example=1, description="ID của chức năng")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Thành công",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Đã cấp quyền thành công!"),
     *             @OA\Property(
     *                 property="data",
     *                 type="object",
     *                 @OA\Property(property="id", type="integer", example=1),
     *                 @OA\Property(property="id_chuc_vu", type="integer", example=1),
     *                 @OA\Property(property="id_chuc_nang", type="integer", example=1),
     *                 @OA\Property(property="created_at", type="string", format="date-time", nullable=true),
     *                 @OA\Property(property="updated_at", type="string", format="date-time", nullable=true)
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
     *         response=500,
     *         description="Lỗi server",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Có lỗi xảy ra: ...")
     *         )
     *     )
     * )
     */
    public function themPhanQuyen(Request $request)
    {
        try {
            $permission = $this->requireMasterAdmin();
            if ($permission !== true) {
                return $permission;
            }

            $data = $request->validate([
                'id_chuc_vu' => 'required|integer|exists:chuc_vus,id',
                'id_chuc_nang' => 'required|integer|exists:chuc_nangs,id',
            ]);

            if (!in_array((int) $data['id_chuc_nang'], AdminPermissionService::grantablePermissionIds(), true)) {
                return response()->json([
                    'status' => false,
                    'message' => 'Quyền này là quyền nội bộ của Master, không thể cấp cho chức vụ.',
                ], 422);
            }

            $phanQuyen = PhanQuyen::firstOrCreate([
                'id_chuc_vu'   => $data['id_chuc_vu'],
                'id_chuc_nang' => $data['id_chuc_nang']
            ]);

            return response()->json([
                'status'  => true,
                'message' => 'Đã cấp quyền thành công!',
                'data'    => $phanQuyen
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;
        } catch (\Exception $e) {
            return response()->json([
                'status'  => false,
                'message' => 'Có lỗi xảy ra: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * @OA\Post(
     *     path="/admin/phan-quyen/chi-tiet-phan-quyen/delete",
     *     tags={"Phân quyền"},
     *     summary="Xóa phân quyền",
     *     description="Xóa quyền (chức năng) của một chức vụ trong hệ thống",
     *     security={{"adminBearerAuth": {}}},
     *
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"id_chuc_vu","id_chuc_nang"},
     *             @OA\Property(property="id_chuc_vu", type="integer", example=1, description="ID của chức vụ"),
     *             @OA\Property(property="id_chuc_nang", type="integer", example=1, description="ID của chức năng")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Thành công",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Đã xóa quyền thành công!")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Không tìm thấy phân quyền",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Không tìm thấy phân quyền để xóa!")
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
     *         response=500,
     *         description="Lỗi server",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Có lỗi xảy ra: ...")
     *         )
     *     )
     * )
     */
    public function xoaPhanQuyen(Request $request)
    {
        try {
            $permission = $this->requireMasterAdmin();
            if ($permission !== true) {
                return $permission;
            }

            $data = $request->validate([
                'id_chuc_vu' => 'required|integer|exists:chuc_vus,id',
                'id_chuc_nang' => 'required|integer|exists:chuc_nangs,id',
            ]);

            $deleted = PhanQuyen::where('id_chuc_vu', $data['id_chuc_vu'])
                ->where('id_chuc_nang', $data['id_chuc_nang'])
                ->delete();

            if ($deleted) {
                return response()->json([
                    'status'  => true,
                    'message' => 'Đã xóa quyền thành công!'
                ]);
            } else {
                return response()->json([
                    'status'  => false,
                    'message' => 'Không tìm thấy phân quyền để xóa!'
                ], 404);
            }
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;
        } catch (\Exception $e) {
            return response()->json([
                'status'  => false,
                'message' => 'Có lỗi xảy ra: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * @OA\Post(
     *     path="/admin/phan-quyen/chi-tiet-phan-quyen/data",
     *     tags={"Phân quyền"},
     *     summary="Lấy chi tiết phân quyền",
     *     description="Lấy danh sách tất cả phân quyền (chức năng) của một chức vụ trong hệ thống",
     *     security={{"adminBearerAuth": {}}},
     *
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"id"},
     *             @OA\Property(property="id", type="integer", example=1, description="ID của chức vụ cần lấy phân quyền")
     *         )
     *     ),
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
     *                     @OA\Property(property="id_chuc_vu", type="integer", example=1),
     *                     @OA\Property(property="id_chuc_nang", type="integer", example=1),
     *                     @OA\Property(property="ten_chuc_vu", type="string", example="Quản lý"),
     *                     @OA\Property(property="ten_chuc_nang", type="string", example="Quản lý phim"),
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
     *         response=500,
     *         description="Lỗi server",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Có lỗi xảy ra: ..."),
     *             @OA\Property(property="data", type="array", @OA\Items())
     *         )
     *     )
     * )
     */
    public function getChiTietPhanQuyen(Request $request)
    {
        try {
            $permission = $this->requireMasterAdmin();
            if ($permission !== true) {
                return $permission;
            }

            $validated = $request->validate([
                'id' => 'required|integer|exists:chuc_vus,id',
            ]);

            $data = PhanQuyen::where('phan_quyens.id_chuc_vu', $validated['id'])
                ->whereIn('phan_quyens.id_chuc_nang', AdminPermissionService::grantablePermissionIds())
                ->join('chuc_vus', 'chuc_vus.id', 'phan_quyens.id_chuc_vu')
                ->join('chuc_nangs', 'chuc_nangs.id', 'phan_quyens.id_chuc_nang')
                ->select(
                    'phan_quyens.*',
                    'chuc_nangs.ten_chuc_nang',
                    'chuc_vus.ten_chuc_vu',
                )
                ->get();

            return response()->json([
                'status' => true,
                'data'   => $data
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;
        } catch (\Exception $e) {
            return response()->json([
                'status'  => false,
                'message' => 'Có lỗi xảy ra: ' . $e->getMessage(),
                'data'    => []
            ], 500);
        }
    }
}
