<?php

namespace App\Http\Controllers;

use App\Models\BinhLuan;
use App\Models\PhanQuyen;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class BinhLuanController extends BaseController
{
    /**
     * @OA\Get(
     *     path="/client/chi-tiet-phim/binh-luan/get-data/{phim_id}",
     *     tags={"Bình luận"},
     *     summary="Lấy danh sách bình luận hiển thị của phim (client)",
     *     description="Trả về các bình luận đã được duyệt của một phim cụ thể, bao gồm thông tin khách hàng đã bình luận",
     *     security={{"clientBearerAuth": {}}},
     *
     *     @OA\Parameter(
     *         name="phim_id",
     *         in="path",
     *         description="ID phim cần lấy bình luận",
     *         required=true,
     *         @OA\Schema(type="integer", example=12)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Lấy dữ liệu bình luận thành công",
     *         @OA\JsonContent(
     *             @OA\Property(
     *                 property="data",
     *                 type="array",
     *                 @OA\Items(
     *                     type="object",
     *                     @OA\Property(property="id", type="integer", example=5),
     *                     @OA\Property(property="id_khach_hang", type="integer", example=18),
     *                     @OA\Property(property="id_phim", type="integer", example=12),
     *                     @OA\Property(property="noi_dung", type="string", example="Phim rất hay và cảm động"),
     *                     @OA\Property(property="is_hien_thi", type="integer", example=1),
     *                     @OA\Property(property="ho_va_ten", type="string", example="Nguyễn Văn A"),
     *                     @OA\Property(property="avatar", type="string", nullable=true, example="https://example.com/avatar.jpg"),
     *                     @OA\Property(property="created_at", type="string", format="date-time", example="2025-11-20T10:15:30Z")
     *                 )
     *             )
     *         )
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
    public function getDataClientBinhLuan($phim_id = null)
    {
        $phim_id = request()->route('phim_id') ?? $phim_id;
        $id = (int)$phim_id;

        $data = DB::table('binh_luans')
            ->where('binh_luans.id_phim', $id)
            ->where('binh_luans.is_hien_thi', 1)
            ->join('khach_hangs', 'khach_hangs.id', '=', 'binh_luans.id_khach_hang')
            ->select('binh_luans.*', 'khach_hangs.ho_va_ten', 'khach_hangs.avatar')
            ->orderBy('binh_luans.created_at', 'desc')
            ->get();

        return response()->json([
            'data' => $data
        ]);
    }

    /**
     * @OA\Post(
     *     path="/client/chi-tiet-phim/binh-luan",
     *     tags={"Bình luận"},
     *     summary="Thêm bình luận mới cho phim (client)",
     *     description="Khách hàng gửi bình luận cho một phim. Bình luận mới tạo sẽ ở trạng thái chờ duyệt (is_hien_thi = 0).",
     *     security={{"clientBearerAuth": {}}},
     *
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"id_phim","noi_dung_binh_luan"},
     *             @OA\Property(property="id_phim", type="integer", example=12, description="ID phim cần bình luận"),
     *             @OA\Property(property="noi_dung_binh_luan", type="string", example="Nội dung bình luận của khách hàng")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Thêm bình luận thành công",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="integer", example=1),
     *             @OA\Property(property="message", type="string", example="Bạn vừa thêm mới 1 bình luận cho phim.")
     *         )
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
    public function binhLuanPhim(Request $request)
    {
        $request->validate([
            'id_phim' => 'required|integer|exists:phims,id',
            'noi_dung_binh_luan' => 'required|string|max:1000',
        ]);

        $user = Auth::guard('sanctum')->user();
        if (!$user) {
            return response()->json([
                'status' => false,
                'message' => 'Ban can dang nhap de binh luan phim.'
            ], 401);
        }

        BinhLuan::create([
            'id_khach_hang'     => $user->id,
            'id_phim'           => $request->id_phim,
            'noi_dung'          => trim($request->noi_dung_binh_luan),
            'is_hien_thi'       => 0,
        ]);
        return response()->json([
            'status'    =>  1,
            'message'   =>  'Bình luận đã được gửi và đang chờ duyệt trước khi hiển thị.',
            'pending_moderation' => true,
        ]);
    }

    /**
     * @OA\Get(
     *     path="/admin/binh-luan/get-data",
     *     tags={"Bình luận"},
     *     summary="Lấy danh sách bình luận (admin)",
     *     description="Danh sách toàn bộ bình luận cùng thông tin khách hàng và phim",
     *     security={{"adminBearerAuth": {}}},
     *
     *     @OA\Response(
     *         response=200,
     *         description="Lấy dữ liệu thành công",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="integer", example=1),
     *             @OA\Property(property="message", type="string", example="Lấy dữ liệu bình luận thành công!"),
     *             @OA\Property(
     *                 property="data",
     *                 type="array",
     *                 @OA\Items(
     *                     type="object",
     *                     @OA\Property(property="id", type="integer", example=10),
     *                     @OA\Property(property="id_khach_hang", type="integer", example=3),
     *                     @OA\Property(property="id_phim", type="integer", example=7),
     *                     @OA\Property(property="noi_dung", type="string", example="Phim có nội dung hấp dẫn"),
     *                     @OA\Property(property="is_hien_thi", type="integer", example=1),
     *                     @OA\Property(property="ho_va_ten", type="string", example="Trần Thị B"),
     *                     @OA\Property(property="ten_phim", type="string", example="Điệp vụ bất khả thi"),
     *                     @OA\Property(property="created_at", type="string", format="date-time", nullable=true),
     *                     @OA\Property(property="updated_at", type="string", format="date-time", nullable=true)
     *                 )
     *             )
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
     *     )
     * )
     */
    public function getData()
    {
        $id_chuc_nang = 14; // Quản lý bình luận
        $id_chuc_vu   = Auth::guard('sanctum')->user()->id_chuc_vu;
        $check        = PhanQuyen::where('id_chuc_vu', $id_chuc_vu)->where('id_chuc_nang', $id_chuc_nang)->first();
        if (!$check) {
            return response()->json([
                'status' => 0,
                'message' => 'Bạn không có quyền thực hiện chức năng này!'
            ]);
        } else {

            $data = BinhLuan::join('khach_hangs', 'khach_hangs.id', 'binh_luans.id_khach_hang')
                ->join('phims', 'binh_luans.id_phim', 'phims.id')
                ->select('binh_luans.*', 'khach_hangs.ho_va_ten', 'phims.ten_phim')
                ->orderBy('binh_luans.id', 'desc')
                ->get();
            return response()->json([
                'status' => 1,
                'message' => 'Lấy dữ liệu bình luận thành công!',
                'data' => $data
            ]);
        }
    }
    /**
     * @OA\Post(
     *     path="/admin/binh-luan/doi-trang-thai",
     *     tags={"Bình luận"},
     *     summary="Duyệt hoặc ẩn bình luận",
     *     description="Chuyển đổi trạng thái hiển thị của bình luận giữa ẩn và hiển thị",
     *     security={{"adminBearerAuth": {}}},
     *
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"id"},
     *             @OA\Property(property="id", type="integer", example=10, description="ID bình luận cần đổi trạng thái")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Đổi trạng thái thành công",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="integer", example=1),
     *             @OA\Property(property="message", type="string", example="Đổi trạng thái thành công!")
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
     *     )
     * )
     */
    public function doiTrangThai(Request $request)
    {
        $id_chuc_nang = 14; // Quản lý bình luận
        $id_chuc_vu   = Auth::guard('sanctum')->user()->id_chuc_vu;
        $check        = PhanQuyen::where('id_chuc_vu', $id_chuc_vu)->where('id_chuc_nang', $id_chuc_nang)->first();
        if (!$check) {
            return response()->json([
                'status' => 0,
                'message' => 'Bạn không có quyền thực hiện chức năng này!'
            ]);
        } else {
            $binhluan = BinhLuan::where('id', $request->id)->first();
            if (!$binhluan) {
                return response()->json([
                    'status' => 0,
                    'message' => 'Bình luận chưa tồn tại!'
                ]);
            } else {
                $binhluan = BinhLuan::where('id', $request->id)->first();
                if ($binhluan) {
                    if ($binhluan->is_hien_thi == 0) {
                        $binhluan->is_hien_thi = 1;
                    } else {
                        $binhluan->is_hien_thi = 0;
                    }
                    $binhluan->save();
                    return response()->json([
                        'status' => 1,
                        'message' => 'Đổi trạng thái thành công!'

                    ]);
                } else {
                    return response()->json([
                        'status' => 0,
                        'message' => 'Bình luận chưa tồn tại!'
                    ]);
                }
            }
        }
    }
    /**
     * @OA\Post(
     *     path="/admin/binh-luan/delete",
     *     tags={"Bình luận"},
     *     summary="Xóa bình luận",
     *     description="Xóa hoàn toàn một bình luận khỏi hệ thống",
     *     security={{"adminBearerAuth": {}}},
     *
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"id"},
     *             @OA\Property(property="id", type="integer", example=10, description="ID bình luận cần xóa")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Xóa bình luận thành công",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="integer", example=1),
     *             @OA\Property(property="message", type="string", example="Xóa bình luận thành công!")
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
     *     )
     * )
     */
    public function destroy(Request $request)
    {
        $id_chuc_nang = 14; // Quản lý bình luận
        $id_chuc_vu   = Auth::guard('sanctum')->user()->id_chuc_vu;
        $check        = PhanQuyen::where('id_chuc_vu', $id_chuc_vu)->where('id_chuc_nang', $id_chuc_nang)->first();
        if (!$check) {
            return response()->json([
                'status' => 0,
                'message' => 'Bạn không có quyền thực hiện chức năng này!'
            ]);
        } else {
            $binhluan = BinhLuan::where('id', $request->id)->first();
            if (!$binhluan) {
                return response()->json([
                    'status' => 0,
                    'message' => 'Bình luận chưa tồn tại!'
                ]);
            } else {
                $binhluan->delete();
                return response()->json([
                    'status' => 1,
                    'message' => 'Xóa bình luận thành công!'
                ]);
            }
        }
    }
}
