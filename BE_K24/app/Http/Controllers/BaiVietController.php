<?php

namespace App\Http\Controllers;

use App\Models\BaiViet;
use App\Models\PhanQuyen;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Auth;

class BaiVietController extends BaseController
{
    /**
     * @OA\Get(
     *     path="/admin/bai-viet/get-data",
     *     tags={"Bài viết"},
     *     summary="Lấy danh sách bài viết",
     *     description="Lấy tất cả bài viết trong hệ thống",
     *     security={{"adminBearerAuth": {}}},
     *
     *     @OA\Response(
     *         response=200,
     *         description="Thành công",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Lấy dữ liệu bài viết thành công"),
     *             @OA\Property(
     *                 property="data",
     *                 type="array",
     *                 @OA\Items(
     *                     @OA\Property(property="id", type="integer", example=1),
     *                     @OA\Property(property="tieu_de", type="string", example="Tiêu đề bài viết"),
     *                     @OA\Property(property="mo_ta_ngan", type="string", example="Mô tả ngắn gọn"),
     *                     @OA\Property(property="noi_dung", type="string", example="Nội dung chi tiết"),
     *                     @OA\Property(property="hinh_anh", type="string", example="image.jpg"),
     *                     @OA\Property(property="tag", type="string", example="tag1,tag2"),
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
            $id_chuc_nang = 13;
            $id_chuc_vu   = $user->id_chuc_vu;
            $check        = PhanQuyen::where('id_chuc_vu', $id_chuc_vu)->where('id_chuc_nang', $id_chuc_nang)->first();
            if (!$check) {
                return response()->json([
                    'status'    =>  0,
                    'message'   =>  'Bạn không có quyền thực hiện chức năng này!'
                ]);
            }
        }

        $data = BaiViet::all();
        return response()->json([
            'status'  => true,
            'message' => 'Lấy dữ liệu bài viết thành công',
            'data'    => $data,
        ]);
    }

    /**
     * @OA\Post(
     *     path="/admin/bai-viet/add-data",
     *     tags={"Bài viết"},
     *     summary="Thêm bài viết mới",
     *     description="Tạo bài viết mới trong hệ thống",
     *     security={{"adminBearerAuth": {}}},
     *
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"tieu_de","mo_ta_ngan","noi_dung","hinh_anh","tag","tinh_trang"},
     *             @OA\Property(property="tieu_de", type="string", example="Tiêu đề bài viết"),
     *             @OA\Property(property="mo_ta_ngan", type="string", example="Mô tả ngắn gọn"),
     *             @OA\Property(property="noi_dung", type="string", example="Nội dung chi tiết"),
     *             @OA\Property(property="hinh_anh", type="string", example="image.jpg"),
     *             @OA\Property(property="tag", type="string", example="tag1,tag2"),
     *             @OA\Property(property="tinh_trang", type="integer", example=1)
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Thành công",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Thêm bài viết thành công")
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
            $id_chuc_nang = 13;
            $id_chuc_vu   = $user->id_chuc_vu;
            $check        = PhanQuyen::where('id_chuc_vu', $id_chuc_vu)->where('id_chuc_nang', $id_chuc_nang)->first();
            if (!$check) {
                return response()->json([
                    'status'    =>  0,
                    'message'   =>  'Bạn không có quyền thực hiện chức năng này!'
                ]);
            }
        }

        BaiViet::create($this->validatedArticle($request));

        return response()->json([
            'status' => true,
            'message' => 'Thêm bài viết thành công',
        ]);
    }

    /**
     * @OA\Post(
     *     path="/admin/bai-viet/update",
     *     tags={"Bài viết"},
     *     summary="Cập nhật bài viết",
     *     description="Cập nhật thông tin bài viết trong hệ thống",
     *     security={{"adminBearerAuth": {}}},
     *
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"id","tieu_de","mo_ta_ngan","noi_dung","hinh_anh","tag","tinh_trang"},
     *             @OA\Property(property="id", type="integer", example=1),
     *             @OA\Property(property="tieu_de", type="string", example="Tiêu đề bài viết"),
     *             @OA\Property(property="mo_ta_ngan", type="string", example="Mô tả ngắn gọn"),
     *             @OA\Property(property="noi_dung", type="string", example="Nội dung chi tiết"),
     *             @OA\Property(property="hinh_anh", type="string", example="image.jpg"),
     *             @OA\Property(property="tag", type="string", example="tag1,tag2"),
     *             @OA\Property(property="tinh_trang", type="integer", example=1)
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Thành công",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Cập nhật bài viết thành công")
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
            $id_chuc_nang = 13;
            $id_chuc_vu   = $user->id_chuc_vu;
            $check        = PhanQuyen::where('id_chuc_vu', $id_chuc_vu)->where('id_chuc_nang', $id_chuc_nang)->first();
            if (!$check) {
                return response()->json([
                    'status'    =>  0,
                    'message'   =>  'Bạn không có quyền thực hiện chức năng này!'
                ]);
            }
        }

        $request->validate(['id' => ['required', 'integer', 'exists:bai_viets,id']]);
        BaiViet::where('id', $request->id)->update($this->validatedArticle($request, (int) $request->id));

        return response()->json([
            'status' => true,
            'message' => 'Cập nhật bài viết thành công',
        ]);
    }

    /**
     * @OA\Post(
     *     path="/admin/bai-viet/delete",
     *     tags={"Bài viết"},
     *     summary="Xóa bài viết",
     *     description="Xóa bài viết khỏi hệ thống",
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
     *             @OA\Property(property="message", type="string", example="Xóa bài viết thành công")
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
            $id_chuc_nang = 13;
            $id_chuc_vu   = $user->id_chuc_vu;
            $check        = PhanQuyen::where('id_chuc_vu', $id_chuc_vu)->where('id_chuc_nang', $id_chuc_nang)->first();
            if (!$check) {
                return response()->json([
                    'status'    =>  0,
                    'message'   =>  'Bạn không có quyền thực hiện chức năng này!'
                ]);
            }
        }

        BaiViet::where('id', $request->id)->delete();
        return response()->json([
            'status' => true,
            'message' => 'Xóa bài viết thành công',
        ]);
    }

    /**
     * @OA\Post(
     *     path="/admin/bai-viet/change-status",
     *     tags={"Bài viết"},
     *     summary="Thay đổi trạng thái bài viết",
     *     description="Thay đổi trạng thái hiển thị của bài viết trong hệ thống",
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
     *             @OA\Property(property="message", type="string", example="Thay đổi trạng thái bài viết thành công")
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
            $id_chuc_nang = 13;
            $id_chuc_vu   = $user->id_chuc_vu;
            $check        = PhanQuyen::where('id_chuc_vu', $id_chuc_vu)->where('id_chuc_nang', $id_chuc_nang)->first();
            if (!$check) {
                return response()->json([
                    'status'    =>  0,
                    'message'   =>  'Bạn không có quyền thực hiện chức năng này!'
                ]);
            }
        }

        BaiViet::where('id', $request->id)->update(['tinh_trang' => $request->tinh_trang]);
        return response()->json(['status' => true, 'message' => 'Thay đổi trạng thái bài viết thành công']);
    }

    private function validatedArticle(Request $request, ?int $id = null): array
    {
        if (is_string($request->tieu_de)) $request->merge(['tieu_de' => trim($request->tieu_de)]);
        $hasFile = $request->hasFile('hinh_anh_file');
        $data = $request->validate([
            'tieu_de' => ['required', 'string', 'max:255', Rule::unique('bai_viets', 'tieu_de')->ignore($id)],
            'noi_dung' => ['required', 'string', function ($attribute, $value, $fail) {
                if (is_string($value) && trim(strip_tags($value)) === '') $fail('Vui lòng nhập nội dung bài viết.');
            }],
            'mo_ta_ngan' => ['nullable', 'string', 'max:255'],
            'tag' => ['nullable', 'string', 'max:255'],
            'tinh_trang' => ['required', 'integer', Rule::in([0, 1])],
            'hinh_anh_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
            'hinh_anh' => [$hasFile ? 'nullable' : 'required', 'string', 'max:2048', function ($attribute, $value, $fail) use ($hasFile) {
                if ($hasFile || !is_string($value) || !$value) return;
                $path = parse_url($value, PHP_URL_PATH);
                $extension = strtolower(pathinfo((string) $path, PATHINFO_EXTENSION));
                $isLocal = str_starts_with($value, '/uploads/articles/');
                $isUrl = filter_var($value, FILTER_VALIDATE_URL) && in_array(strtolower((string) parse_url($value, PHP_URL_SCHEME)), ['http', 'https'], true);
                if ((!$isLocal && !$isUrl) || ($extension !== '' && !in_array($extension, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true))) {
                    $fail('Vui lòng chọn ảnh JPG/PNG hoặc đường dẫn ảnh hợp lệ.');
                }
            }],
        ], [
            'tieu_de.required' => 'Vui lòng nhập tiêu đề bài viết.',
            'tieu_de.unique' => 'Tiêu đề bài viết đã tồn tại.',
            'noi_dung.required' => 'Vui lòng nhập nội dung bài viết.',
            'hinh_anh.required' => 'Vui lòng chọn ảnh bài viết.',
            'hinh_anh_file.image' => 'Tệp tải lên phải là ảnh hợp lệ.',
            'hinh_anh_file.mimes' => 'Chỉ nhận ảnh JPG hoặc PNG.',
            'hinh_anh_file.max' => 'Ảnh không được vượt quá 2 MB.',
        ]);
        if ($hasFile) {
            $path = $request->file('hinh_anh_file')->store('articles', 'public_uploads');
            $data['hinh_anh'] = $request->getSchemeAndHttpHost().'/uploads/'.$path;
        }
        unset($data['hinh_anh_file']);
        $data['mo_ta_ngan'] = $data['mo_ta_ngan'] ?? '';
        $data['tag'] = $data['tag'] ?? '';
        return $data;
    }

    public function getDataClient()
    {
        $data = BaiViet::where('tinh_trang', 1)
            ->latest('created_at')
            ->latest('id')
            ->get();

        return response()->json([
            'status'  => true,
            'message' => 'Lay du lieu bai viet thanh cong',
            'data'    => $data,
        ]);
    }
}
