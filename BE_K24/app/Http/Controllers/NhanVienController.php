<?php

namespace App\Http\Controllers;

use App\Http\Requests\NhanVienDangnhapRequest;
use App\Models\NhanVien;
use App\Services\AdminPermissionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class NhanVienController extends BaseController
{
    private const ADMIN_ROLE_ID = 1;

    private function actingUserIsMaster(): bool
    {
        $user = Auth::guard('sanctum')->user();

        return $user && (int) $user->is_master === 1;
    }

    private function isAdminRole(int $roleId): bool
    {
        return $roleId === self::ADMIN_ROLE_ID;
    }

    private function isAdminAccount(NhanVien $nhanVien): bool
    {
        return (int) $nhanVien->is_master === 1 || $this->isAdminRole((int) $nhanVien->id_chuc_vu);
    }

    private function blockAdminAccountResponse()
    {
        return response()->json([
            'status' => false,
            'message' => 'Quản lý không được thao tác tài khoản admin!',
        ], 403);
    }

    private function blockAdminRoleResponse()
    {
        return response()->json([
            'status' => false,
            'message' => 'Quản lý không được tạo hoặc gán chức vụ Admin!',
        ], 403);
    }

    private function guardAdminRoleAssignment(int $roleId)
    {
        if (!$this->actingUserIsMaster() && $this->isAdminRole($roleId)) {
            return $this->blockAdminRoleResponse();
        }

        return true;
    }

    /**
     * @OA\Get(
     *     path="/admin/nhan-vien/get-data",
     *     tags={"Nhân viên"},
     *     summary="Lấy danh sách nhân viên",
     *     description="Lấy tất cả nhân viên trong hệ thống",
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
     *                     @OA\Property(property="email", type="string", example="admin@cinema.com"),
     *                     @OA\Property(property="ho_va_ten", type="string", example="Admin User"),
     *                     @OA\Property(property="so_dien_thoai", type="string", example="0901234567"),
     *                     @OA\Property(property="dia_chi", type="string", example="123 Nguyễn Huệ, Q.1, TP.HCM"),
     *                     @OA\Property(property="ngay_sinh", type="string", format="date", example="1990-01-15"),
     *                     @OA\Property(property="tinh_trang", type="integer", example=1),
     *                     @OA\Property(property="id_chuc_vu", type="integer", example=1),
     *                     @OA\Property(property="ten_chuc_vu", type="string", example="Quản lý")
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
        $permission = $this->checkPermission(3);
        if ($permission !== true) {
            return $permission;
        }

        $query = NhanVien::join('chuc_vus', 'nhan_viens.id_chuc_vu', '=', 'chuc_vus.id')
            ->select(
                'nhan_viens.id',
                'nhan_viens.email',
                'nhan_viens.ho_va_ten',
                'nhan_viens.so_dien_thoai',
                'nhan_viens.dia_chi',
                'nhan_viens.ngay_sinh',
                'nhan_viens.tinh_trang',
                'nhan_viens.id_chuc_vu',
                'nhan_viens.is_master',
                'chuc_vus.ten_chuc_vu',
                'chuc_vus.slug_chuc_vu'
            );

        if (!$this->actingUserIsMaster()) {
            $query->where('nhan_viens.is_master', '!=', 1)
                ->where('nhan_viens.id_chuc_vu', '!=', self::ADMIN_ROLE_ID);
        }

        $data = $query->get();

        return response()->json([
            'status'  => true,
            'message' => 'Lấy dữ liệu nhân viên thành công',
            'data'    => $data,
        ]);
    }
    /**
     * @OA\Post(
     *     path="/admin/nhan-vien/add-data",
     *     tags={"Nhân viên"},
     *     summary="Thêm nhân viên mới",
     *     description="Tạo nhân viên mới trong hệ thống",
     *     security={{"adminBearerAuth": {}}},
     *
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"email","ho_va_ten","password","so_dien_thoai","dia_chi","ngay_sinh","tinh_trang"},
     *             @OA\Property(property="email", type="string", example="nhanvien@example.com"),
     *             @OA\Property(property="ho_va_ten", type="string", example="Nguyễn Văn A"),
     *             @OA\Property(property="password", type="string", example="123456"),
     *             @OA\Property(property="so_dien_thoai", type="string", example="0987654321"),
     *             @OA\Property(property="dia_chi", type="string", example="Hà Nội"),
     *             @OA\Property(property="ngay_sinh", type="string", format="date", example="1990-01-01"),
     *             @OA\Property(property="tinh_trang", type="integer", example=1),
     *             @OA\Property(property="id_chuc_vu", type="integer", example=1)
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Thành công",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Thêm nhân viên thành công")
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
        $permission = $this->checkPermission(3);
        if ($permission !== true) {
            return $permission;
        }

        $data = $request->validate([
            'email' => 'required|email|max:255|unique:nhan_viens,email',
            'ho_va_ten' => ['required', 'string', 'max:255', 'regex:/^(?=.*\p{Lu})[\p{L}\p{M}]+(?: +[\p{L}\p{M}]+)*$/u'],
            'password' => 'required|string|min:6|max:255',
            'so_dien_thoai' => ['nullable', 'string', 'digits:10'],
            'dia_chi' => 'nullable|string|max:255',
            'ngay_sinh' => 'nullable|date',
            'tinh_trang' => 'required|integer|in:0,1',
            'id_chuc_vu' => 'required|integer|exists:chuc_vus,id',
        ], [
            'ho_va_ten.regex' => 'Họ và tên chỉ gồm chữ cái, khoảng trắng và có ít nhất một chữ viết hoa',
            'so_dien_thoai.required' => 'Vui lòng nhập số điện thoại',
            'so_dien_thoai.digits' => 'Số điện thoại phải có 10 chữ số',
        ]);

        $roleGuard = $this->guardAdminRoleAssignment((int) $data['id_chuc_vu']);
        if ($roleGuard !== true) {
            return $roleGuard;
        }

        NhanVien::create([
            'email'         => $data['email'],
            'ho_va_ten'     => $data['ho_va_ten'],
            'password'      => $data['password'],
            'so_dien_thoai' => $data['so_dien_thoai'] ?? null,
            'dia_chi'       => $data['dia_chi'] ?? null,
            'ngay_sinh'     => $data['ngay_sinh'] ?? null,
            'tinh_trang'    => $data['tinh_trang'],
            'id_chuc_vu'    => $data['id_chuc_vu'],
            'is_master'    => 0
        ]);
        return response()->json([
            'status' => true,
            'message' => 'Thêm nhân viên thành công'
        ]);
    }
    /**
     * @OA\Post(
     *     path="/admin/nhan-vien/update",
     *     tags={"Nhân viên"},
     *     summary="Cập nhật nhân viên",
     *     description="Cập nhật thông tin nhân viên trong hệ thống",
     *     security={{"adminBearerAuth": {}}},
     *
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"id","email","ho_va_ten","so_dien_thoai","dia_chi","ngay_sinh","tinh_trang"},
     *             @OA\Property(property="id", type="integer", example=1),
     *             @OA\Property(property="email", type="string", example="nhanvien@example.com"),
     *             @OA\Property(property="ho_va_ten", type="string", example="Nguyễn Văn A"),
     *             @OA\Property(property="so_dien_thoai", type="string", example="0987654321"),
     *             @OA\Property(property="dia_chi", type="string", example="Hà Nội"),
     *             @OA\Property(property="ngay_sinh", type="string", format="date", example="1990-01-01"),
     *             @OA\Property(property="tinh_trang", type="integer", example=1),
     *             @OA\Property(property="id_chuc_vu", type="integer", example=1)
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Thành công",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Cập nhật nhân viên Nguyễn Văn A thành công")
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
        $permission = $this->checkPermission(3);
        if ($permission !== true) {
            return $permission;
        }

        $data = $request->validate([
            'id' => 'required|integer|exists:nhan_viens,id',
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('nhan_viens', 'email')->ignore($request->id),
            ],
            'ho_va_ten' => ['required', 'string', 'max:255', 'regex:/^(?=.*\p{Lu})[\p{L}\p{M}]+(?: +[\p{L}\p{M}]+)*$/u'],
            'so_dien_thoai' => ['nullable', 'string', 'digits:10'],
            'dia_chi' => 'nullable|string|max:255',
            'ngay_sinh' => 'nullable|date',
            'tinh_trang' => 'required|integer|in:0,1',
            'id_chuc_vu' => 'required|integer|exists:chuc_vus,id',
        ], [
            'ho_va_ten.regex' => 'Họ và tên chỉ gồm chữ cái, khoảng trắng và có ít nhất một chữ viết hoa',
            'so_dien_thoai.required' => 'Vui lòng nhập số điện thoại',
            'so_dien_thoai.digits' => 'Số điện thoại phải có 10 chữ số',
        ]);

        $nhanVien = NhanVien::findOrFail($data['id']);
        if (!$this->actingUserIsMaster() && $this->isAdminAccount($nhanVien)) {
            return $this->blockAdminAccountResponse();
        }

        $roleGuard = $this->guardAdminRoleAssignment((int) $data['id_chuc_vu']);
        if ($roleGuard !== true) {
            return $roleGuard;
        }

        $nhanVien->update([
            'email'         => $data['email'],
            'ho_va_ten'     => $data['ho_va_ten'],
            'so_dien_thoai' => $data['so_dien_thoai'] ?? null,
            'dia_chi'       => $data['dia_chi'] ?? null,
            'ngay_sinh'     => $data['ngay_sinh'] ?? null,
            'tinh_trang'    => $data['tinh_trang'],
            'id_chuc_vu'    => $data['id_chuc_vu']
        ]);

        return response()->json([
            'status'    => true,
            'message'   => 'Cập nhật nhân viên ' . $request->ho_va_ten . ' thành công',
        ]);
    }
    /**
     * @OA\Post(
     *     path="/admin/nhan-vien/delete",
     *     tags={"Nhân viên"},
     *     summary="Xóa nhân viên",
     *     description="Xóa nhân viên khỏi hệ thống",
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
     *             @OA\Property(property="message", type="string", example="Xóa nhân viên thành công")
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
        $permission = $this->checkPermission(3);
        if ($permission !== true) {
            return $permission;
        }

        $data = $request->validate([
            'id' => 'required|integer|exists:nhan_viens,id',
        ]);

        $nhanVien = NhanVien::findOrFail($data['id']);
        if (!$this->actingUserIsMaster() && $this->isAdminAccount($nhanVien)) {
            return $this->blockAdminAccountResponse();
        }

        $nhanVien->delete();

        return response()->json([
            'status' => true,
            'message' => 'Xóa nhân viên thành công'
        ]);
    }

    /**
     * @OA\Post(
     *     path="/admin/nhan-vien/change-status",
     *     tags={"Nhân viên"},
     *     summary="Thay đổi trạng thái nhân viên",
     *     description="Thay đổi trạng thái hoạt động của nhân viên trong hệ thống",
     *     security={{"adminBearerAuth": {}}},
     *
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"id","tinh_trang"},
     *             @OA\Property(property="id", type="integer", example=1),
     *             @OA\Property(property="tinh_trang", type="integer", example=1, description="1: Hoạt động, 0: Không hoạt động")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Thành công",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Thay đổi trạng thái nhân viên thành công")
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
        $permission = $this->checkPermission(3);
        if ($permission !== true) {
            return $permission;
        }

        $data = $request->validate([
            'id' => 'required|integer|exists:nhan_viens,id',
            'tinh_trang' => 'required|integer|in:0,1',
        ]);

        $nhanVien = NhanVien::findOrFail($data['id']);
        if (!$this->actingUserIsMaster() && $this->isAdminAccount($nhanVien)) {
            return $this->blockAdminAccountResponse();
        }

        $nhanVien->update(['tinh_trang' => $data['tinh_trang']]);

        return response()->json(['status' => true, 'message' => 'Thay đổi trạng thái nhân viên thành công']);
    }

    /**
     * @OA\Post(
     *     path="/admin/doi-mat-khau",
     *     tags={"Nhân viên"},
     *     summary="Đổi mật khẩu nhân viên",
     *     description="Thay đổi mật khẩu cho nhân viên đang đăng nhập. Yêu cầu nhập mật khẩu mới và xác nhận mật khẩu mới",
     *     security={{"adminBearerAuth": {}}},
     *
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"new_password","confirm_password"},
     *             @OA\Property(property="new_password", type="string", format="password", example="newpassword123", description="Mật khẩu mới"),
     *             @OA\Property(property="confirm_password", type="string", format="password", example="newpassword123", description="Xác nhận mật khẩu mới (phải khớp với new_password)")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Kết quả đổi mật khẩu",
     *         @OA\JsonContent(
     *             oneOf={
     *                 @OA\Schema(
     *                     type="object",
     *                     @OA\Property(property="status", type="boolean", example=true),
     *                     @OA\Property(property="message", type="string", example="Đổi mật khẩu thành công")
     *                 ),
     *                 @OA\Schema(
     *                     type="object",
     *                     @OA\Property(property="status", type="boolean", example=false),
     *                     @OA\Property(property="message", type="string", example="Mật khẩu hiện mới và xác nhận không khớp. Vui lòng nhập lại.")
     *                 ),
     *                 @OA\Schema(
     *                     type="object",
     *                     @OA\Property(property="status", type="boolean", example=false),
     *                     @OA\Property(property="message", type="string", example="Bạn không có quyền thực hiện chức năng này!")
     *                 )
     *             }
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
    public function doiMatKhau(Request $request)
    {
        $user = Auth::guard('sanctum')->user();
        if ($user && $user instanceof \App\Models\NhanVien) {
            if (!$this->passwordMatches($user, $request->password)) {
                return response()->json([
                    'status' => false,
                    'message' => 'Máº­t kháº©u hiá»‡n táº¡i khĂ´ng Ä‘Ăºng. Vui lĂ²ng nháº­p láº¡i.',
                ]);
            }

            if ($request->new_password != $request->confirm_password) {
                return response()->json([
                    'status' => false,
                    'message' => 'Mật khẩu hiện mới và xác nhận không khớp. Vui lòng nhập lại.',
                ]);
            } else {
                $user->update(['password' => $request->new_password]);
                return response()->json([
                    'status' => true,
                    'message' => 'Đổi mật khẩu thành công',
                ]);
            }
        } else {
            return response()->json([
                'status' => false,
                'message' => 'Bạn không có quyền thực hiện chức năng này!',
            ]);
        }
    }

    /**
     * @OA\Post(
     *     path="/admin/dang-nhap",
     *     tags={"Nhân viên"},
     *     summary="Đăng nhập admin",
     *     description="Đăng nhập vào hệ thống quản trị bằng email và password của nhân viên",
     *
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"email","password"},
     *             @OA\Property(property="email", type="string", format="email", example="admin@cinema.com", description="Email đăng nhập"),
     *             @OA\Property(property="password", type="string", format="password", example="123456", description="Mật khẩu đăng nhập")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Kết quả đăng nhập",
     *         @OA\JsonContent(
     *             oneOf={
     *                 @OA\Schema(
     *                     type="object",
     *                     @OA\Property(property="status", type="boolean", example=true),
     *                     @OA\Property(property="message", type="string", example="Đăng nhập thành công"),
     *                     @OA\Property(property="token", type="string", example="1|abcdef1234567890...", description="Token xác thực để sử dụng cho các API tiếp theo")
     *                 ),
     *                 @OA\Schema(
     *                     type="object",
     *                     @OA\Property(property="status", type="boolean", example=false),
     *                     @OA\Property(property="message", type="string", example="Tài khoản sai email hoặc password")
     *                 )
     *             }
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Lỗi validation"
     *     )
     * )
     */
    public function dangNhap(Request $request)
    {
        $check = NhanVien::where('email', $request->email)->first();
        if ($check && (int) $check->tinh_trang === 1 && $this->passwordMatches($check, $request->password)) {
            return response()->json([
                'status' => true,
                'message' => 'Đăng nhập thành công',
                'token' => $check->createToken('key_admin')->plainTextToken
            ]);
        } else {
            return response()->json([
                'status' => false,
                'message' => 'Tài khoản sai email hoặc password',
            ]);
        }
    }
    /**
     * @OA\Get(
     *     path="/admin/check-token",
     *     tags={"Nhân viên"},
     *     summary="Kiểm tra token admin",
     *     description="Kiểm tra tính hợp lệ của token đăng nhập admin và trả về thông tin cơ bản",
     *     security={{"adminBearerAuth": {}}},
     *
     *     @OA\Response(
     *         response=200,
     *         description="Token hợp lệ",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="boolean", example=true),
     *             @OA\Property(property="ho_ten", type="string", example="Admin User")
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Token không hợp lệ hoặc thiếu",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Bạn không có quyền truy cập.")
     *         )
     *     )
     * )
     */
    public function checkToken(Request $request)
    {
        $user = Auth::guard('sanctum')->user();
        if ($user && $user instanceof \App\Models\NhanVien && (int) $user->tinh_trang === 1) {
            $permissionPayload = app(AdminPermissionService::class)->payloadFor($user);

            return response()->json([
                'status' => true,
                'ho_ten' => $user->ho_va_ten,
                'is_master' => $permissionPayload['is_master'],
                'role_id' => $permissionPayload['role_id'],
                'role_name' => $permissionPayload['role_name'],
                'is_manager' => $permissionPayload['is_manager'],
                'permission_ids' => $permissionPayload['permission_ids'],
                'permissions' => $permissionPayload['permissions'],
                'menu_keys' => $permissionPayload['menu_keys'],
            ]);
        } else {
            return response()->json([
                'status' => false,
                'message' => 'Bạn không có quyền truy cập.',
            ]);
        }
    }

    public function quyenCuaToi(Request $request)
    {
        $user = Auth::guard('sanctum')->user();
        if ($user && $user instanceof \App\Models\NhanVien && (int) $user->tinh_trang === 1) {
            return response()->json([
                'status' => true,
                'data' => app(AdminPermissionService::class)->payloadFor($user),
            ]);
        }

        return response()->json([
            'status' => false,
            'message' => 'Ban khong co quyen truy cap.',
        ], 401);
    }

    /**
     * @OA\Get(
     *     path="/admin/profile/get-data",
     *     tags={"Nhân viên"},
     *     summary="Lấy thông tin profile nhân viên (admin)",
     *     description="Trả về thông tin nhân viên đang đăng nhập",
     *     security={{"adminBearerAuth": {}}},
     *
     *     @OA\Response(
     *         response=200,
     *         description="Thành công",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="boolean", example=true),
     *             @OA\Property(
     *                 property="data",
     *                 type="object",
     *                 @OA\Property(property="id", type="integer", example=1),
     *                 @OA\Property(property="email", type="string", example="admin@cinema.com"),
     *                 @OA\Property(property="ho_va_ten", type="string", example="Admin User")
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Chưa đăng nhập hoặc token không hợp lệ",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Bạn không có quyền truy cập.")
     *         )
     *     )
     * )
     */
    public function getProfile(Request $request)
    {
        $user = Auth::guard('sanctum')->user();
        if ($user && $user instanceof \App\Models\NhanVien) {
            return response()->json([
                'status' => true,
                'data'   => $user,
            ]);
        } else {
            return response()->json([
                'status' => false,
                'message' => 'Bạn không có quyền truy cập.',
            ]);
        }
    }
    /**
     * @OA\Post(
     *     path="/admin/profile/update",
     *     tags={"Nhân viên"},
     *     summary="Cập nhật thông tin profile nhân viên",
     *     description="Cập nhật thông tin cá nhân của nhân viên đang đăng nhập",
     *     security={{"adminBearerAuth": {}}},
     *
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             @OA\Property(property="ho_va_ten", type="string", example="Nguyễn Văn A"),
     *             @OA\Property(property="so_dien_thoai", type="string", example="0987654321"),
     *             @OA\Property(property="dia_chi", type="string", example="123 Nguyễn Huệ, Q.1, TP.HCM"),
     *             @OA\Property(property="ngay_sinh", type="string", format="date", example="1990-01-01"),
     *             @OA\Property(property="avatar", type="string", example="https://example.com/avatar.jpg", description="URL hoặc path của avatar")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Thành công",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Cập nhật thông tin profile thành công")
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
     *             @OA\Property(property="message", type="string", example="Bạn không có quyền thực hiện chức năng này!")
     *         )
     *     )
     * )
     */
    public function updateProfile(Request $request)
    {
        $user = Auth::guard('sanctum')->user();
        if ($user && $user instanceof \App\Models\NhanVien) {
            $user->update([
                'ho_va_ten'     => $request->ho_va_ten,
                'so_dien_thoai' => $request->so_dien_thoai,
                'dia_chi'       => $request->dia_chi,
                'ngay_sinh'     => $request->ngay_sinh,
                'avatar'        => $request->avatar,
            ]);
            return response()->json([
                'status' => true,
                'message' => 'Cập nhật thông tin profile thành công',
            ]);
        } else {
            return response()->json([
                'status' => false,
                'message' => 'Bạn không có quyền thực hiện chức năng này!',
            ]);
        }
    }
    /**
     * @OA\Post(
     *     path="/admin/dang-xuat",
     *     tags={"Nhân viên"},
     *     summary="Đăng xuất nhân viên",
     *     description="Đăng xuất nhân viên khỏi thiết bị hiện tại (xóa token hiện tại)",
     *     security={{"adminBearerAuth": {}}},
     *
     *     @OA\Response(
     *         response=200,
     *         description="Kết quả đăng xuất",
     *         @OA\JsonContent(
     *             oneOf={
     *                 @OA\Schema(
     *                     type="object",
     *                     @OA\Property(property="status", type="integer", example=1),
     *                     @OA\Property(property="message", type="string", example="Đăng xuất thành công")
     *                 ),
     *                 @OA\Schema(
     *                     type="object",
     *                     @OA\Property(property="status", type="integer", example=0),
     *                     @OA\Property(property="message", type="string", example="Có lỗi xảy ra")
     *                 )
     *             }
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Chưa đăng nhập hoặc token không hợp lệ"
     *     )
     * )
     */
    public function dangXuat(Request $request)
    {
        $user = Auth::guard('sanctum')->user();
        if ($user && $user instanceof \App\Models\NhanVien) {
            DB::table('personal_access_tokens')
                ->where('id', $user->currentAccessToken()->id)
                ->delete();
            return response()->json([
                'status'  => 1,
                'message' => "Đăng xuất thành công",
            ]);
        } else {
            return response()->json([
                'status'  => 0,
                'message' => "Có lỗi xảy ra",
            ]);
        }
    }
    /**
     * @OA\Post(
     *     path="/admin/dang-xuat-all",
     *     tags={"Nhân viên"},
     *     summary="Đăng xuất tất cả thiết bị",
     *     description="Đăng xuất nhân viên khỏi tất cả các thiết bị (xóa tất cả token)",
     *     security={{"adminBearerAuth": {}}},
     *
     *     @OA\Response(
     *         response=200,
     *         description="Kết quả đăng xuất",
     *         @OA\JsonContent(
     *             oneOf={
     *                 @OA\Schema(
     *                     type="object",
     *                     @OA\Property(property="status", type="integer", example=1),
     *                     @OA\Property(property="message", type="string", example="Đăng xuất thành công")
     *                 ),
     *                 @OA\Schema(
     *                     type="object",
     *                     @OA\Property(property="status", type="integer", example=0),
     *                     @OA\Property(property="message", type="string", example="Có lỗi xảy ra")
     *                 ),
     *                 @OA\Schema(
     *                     type="object",
     *                     @OA\Property(property="status", type="integer", example=0),
     *                     @OA\Property(property="message", type="string", example="Bạn không có quyền thực hiện chức năng này!")
     *                 )
     *             }
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Chưa đăng nhập hoặc token không hợp lệ"
     *     )
     * )
     */
    public function dangXuatAll(Request $request)
    {
        $user = Auth::guard('sanctum')->user();
        if ($user && $user instanceof \App\Models\NhanVien) {
            if ($user) {
                $ds_token = $user->tokens;
                foreach ($ds_token as $key => $value) {
                    $value->delete();
                }
                return response()->json([
                    'status'  => 1,
                    'message' => "Đăng xuất thành công",
                ]);
            } else {
                return response()->json([
                    'status'  => 0,
                    'message' => "Có lỗi xảy ra",
                ]);
            }
        } else {
            return response()->json([
                'status'  => 0,
                'message' => "Bạn không có quyền thực hiện chức năng này!",
            ]);
        }
    }
}
