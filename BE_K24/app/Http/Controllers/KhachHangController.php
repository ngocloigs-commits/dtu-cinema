<?php

namespace App\Http\Controllers;

use App\Http\Requests\KhachHangDangKyRequest;
use App\Jobs\JobGuiMail;
use App\Models\KhachHang;
use App\Models\PhanQuyen;
use App\Services\LoyaltyService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class KhachHangController extends BaseController
{
    /**
     * @OA\Get(
     *     path="/admin/khach-hang/get-data",
     *     tags={"Khách hàng"},
     *     summary="Lấy danh sách khách hàng",
     *     description="Lấy tất cả khách hàng trong hệ thống",
     *     security={{"adminBearerAuth": {}}},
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
     *                     @OA\Property(property="email", type="string", example="khachhang@example.com"),
     *                     @OA\Property(property="ho_va_ten", type="string", example="Nguyễn Văn A"),
     *                     @OA\Property(property="so_dien_thoai", type="string", example="0901234567"),
     *                     @OA\Property(property="cccd", type="string", example="001234567890"),
     *                     @OA\Property(property="ngay_sinh", type="string", format="date", example="1990-01-15"),
     *                     @OA\Property(property="avatar", type="string", nullable=true, example="https://example.com/avatar.jpg"),
     *                     @OA\Property(property="is_active", type="integer", example=1, description="0: chưa kích hoạt, 1: đã kích hoạt"),
     *                     @OA\Property(property="is_block", type="integer", example=0, description="0: chưa bị khóa, 1: đã bị khóa")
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
            $id_chuc_nang = 4;
            $id_chuc_vu   = $user->id_chuc_vu;
            $check        = PhanQuyen::where('id_chuc_vu', $id_chuc_vu)->where('id_chuc_nang', $id_chuc_nang)->first();
            if (!$check) {
                return response()->json([
                    'status'    =>  0,
                    'message'   =>  'Bạn không có quyền thực hiện chức năng này!'
                ]);
            }
        }

        $data = KhachHang::all();
        return response()->json([
            'status'  => true,
            'message' => 'Lấy dữ liệu khách hàng thành công',
            'data'    => $data,
        ]);
    }

    /**
     * @OA\Post(
     *     path="/admin/khach-hang/add-data",
     *     tags={"Khách hàng"},
     *     summary="Thêm khách hàng mới",
     *     description="Tạo khách hàng mới trong hệ thống",
     *     security={{"adminBearerAuth": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"ho_va_ten","email","so_dien_thoai","cccd","ngay_sinh"},
     *             @OA\Property(property="ho_va_ten", type="string", example="Nguyễn Văn A"),
     *             @OA\Property(property="email", type="string", example="khachhang@example.com"),
     *             @OA\Property(property="so_dien_thoai", type="string", example="0987654321"),
     *             @OA\Property(property="cccd", type="string", example="001234567890"),
     *             @OA\Property(property="ngay_sinh", type="string", format="date", example="1990-01-01")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Thành công",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Thêm khách hàng Nguyễn Văn A thành công")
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
            $id_chuc_nang = 4;
            $id_chuc_vu   = $user->id_chuc_vu;
            $check        = PhanQuyen::where('id_chuc_vu', $id_chuc_vu)->where('id_chuc_nang', $id_chuc_nang)->first();
            if (!$check) {
                return response()->json([
                    'status'    =>  0,
                    'message'   =>  'Bạn không có quyền thực hiện chức năng này!'
                ]);
            }
        }

        KhachHang::create([
            'ho_va_ten'     => $request->ho_va_ten,
            'email'         => $request->email,
            'so_dien_thoai' => $request->so_dien_thoai,
            'password'      => $request->filled('password') ? $request->password : '123456',
            'cccd'          => $request->cccd,
            'ngay_sinh'     => $request->ngay_sinh,
            'is_active'     => $request->has('is_active') ? (int) $request->is_active : 1,
            'is_block'      => $request->has('is_block') ? (int) $request->is_block : 0,
        ]);


        return response()->json([
            'status' => true,
            'message' => 'Thêm khách hàng ' . $request->ho_va_ten . ' thành công',
        ]);
    }
    public function quenmatkhau(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
        ]);

        $user = KhachHang::where('email', $request->email)->first();
        if ($user) {
            $ma_khoi_phuc = Str::random(64);
            $x['ho_va_ten'] = $user->ho_va_ten;
            $x['email'] = $user->email;
            $x['ma_khoi_phuc'] = $ma_khoi_phuc;

            $user->hash_reset = Hash::make($ma_khoi_phuc);
            $user->hash_reset_expires_at = now()->addMinutes(30);
            $user -> save();

            JobGuiMail::dispatch($request->email, 'Mail khôi phục mật khẩu khách hàng', $x, 'mail-2');
            return response()->json([
                'status' => 1,
                'message' => 'Mã khôi phục đã được gửi đến email của bạn, vui lòng kiểm tra hộp thư để lấy mã khôi phục mật khẩu'
            ]);
        } else {
            return response()->json([
                'status' => 0,
                'message' => 'Email không tồn tại trong hệ thống'
            ]);
        }
    }
    public function laylaimatkhau(Request $request){
        $request->validate([
            'hash_reset' => 'required|string',
            'password'   => 'required|string|min:6',
            're_pass'    => 'required|same:password',
        ]);

        $user = KhachHang::whereNotNull('hash_reset')
            ->where('hash_reset_expires_at', '>', now())
            ->get()
            ->first(function ($item) use ($request) {
                return Hash::check($request->hash_reset, $item->hash_reset);
            });
        if($user){
            $user->password=$request->password;
            $user->hash_reset=null;
            $user->hash_reset_expires_at=null;
            $user->save();
            return response()->json([
            'status'=>1,
            'message'=>'Lấy lại mật khẩu thành công, bạn có thể sử dụng mật khẩu mới để đăng nhập vào hệ thống'
            ]);
        }else{
            return response()->json([
            'status'=>0,
            'message'=>'Mã khôi phục không hợp lệ hoặc đã hết hạn, vui lòng thử lại'
            ]);
        }
    }
    /**
     * @OA\Post(
     *     path="/admin/khach-hang/update",
     *     tags={"Khách hàng"},
     *     summary="Cập nhật khách hàng",
     *     description="Cập nhật thông tin khách hàng trong hệ thống",
     *     security={{"adminBearerAuth": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"id","ho_va_ten","email","so_dien_thoai","password","cccd","ngay_sinh"},
     *             @OA\Property(property="id", type="integer", example=1),
     *             @OA\Property(property="ho_va_ten", type="string", example="Nguyễn Văn A"),
     *             @OA\Property(property="email", type="string", example="khachhang@example.com"),
     *             @OA\Property(property="so_dien_thoai", type="string", example="0987654321"),
     *             @OA\Property(property="password", type="string", example="123456"),
     *             @OA\Property(property="cccd", type="string", example="001234567890"),
     *             @OA\Property(property="ngay_sinh", type="string", format="date", example="1990-01-01")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Thành công",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Cập nhật khách hàng Nguyễn Văn A thành công")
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
            $id_chuc_nang = 4;
            $id_chuc_vu   = $user->id_chuc_vu;
            $check        = PhanQuyen::where('id_chuc_vu', $id_chuc_vu)->where('id_chuc_nang', $id_chuc_nang)->first();
            if (!$check) {
                return response()->json([
                    'status'    =>  0,
                    'message'   =>  'Bạn không có quyền thực hiện chức năng này!'
                ]);
            }
        }

        $payload = [
            'ho_va_ten'     => $request->ho_va_ten,
            'email'         => $request->email,
            'so_dien_thoai' => $request->so_dien_thoai,
            'cccd'          => $request->cccd,
            'ngay_sinh'     => $request->ngay_sinh,
        ];

        if ($request->has('is_active')) {
            $payload['is_active'] = (int) $request->is_active;
        }

        if ($request->has('is_block')) {
            $payload['is_block'] = (int) $request->is_block;
        }

        if ($request->filled('password')) {
            $payload['password'] = $request->password;
        }

        KhachHang::where('id', $request->id)->update($payload);
        return response()->json([
            'status' => true,
            'message' => 'Cập nhật khách hàng ' . $request->ho_va_ten . ' thành công',
        ]);
    }

    /**
     * @OA\Post(
     *     path="/admin/khach-hang/delete",
     *     tags={"Khách hàng"},
     *     summary="Xóa khách hàng",
     *     description="Xóa khách hàng khỏi hệ thống",
     *     security={{"adminBearerAuth": {}}},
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
     *             @OA\Property(property="message", type="string", example="Xóa khách hàng thành công")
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
            $id_chuc_nang = 4;
            $id_chuc_vu   = $user->id_chuc_vu;
            $check        = PhanQuyen::where('id_chuc_vu', $id_chuc_vu)->where('id_chuc_nang', $id_chuc_nang)->first();
            if (!$check) {
                return response()->json([
                    'status'    =>  0,
                    'message'   =>  'Bạn không có quyền thực hiện chức năng này!'
                ]);
            }
        }

        KhachHang::where('id', $request->id)->delete();
        return response()->json([
            'status' => true,
            'message' => 'Xóa khách hàng thành công',
        ]);
    }

    /**
     * @OA\Post(
     *     path="/admin/khach-hang/change-status",
     *     tags={"Khách hàng"},
     *     summary="Thay đổi trạng thái khách hàng",
     *     description="Thay đổi trạng thái chặn của khách hàng trong hệ thống",
     *     security={{"adminBearerAuth": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"id","is_block"},
     *             @OA\Property(property="id", type="integer", example=1),
     *             @OA\Property(property="is_block", type="integer", example=0, description="0: chưa bị khóa, 1: đã bị khóa")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Thành công",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Thay đổi trạng thái khách hàng thành công")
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
            $id_chuc_nang = 4;
            $id_chuc_vu   = $user->id_chuc_vu;
            $check        = PhanQuyen::where('id_chuc_vu', $id_chuc_vu)->where('id_chuc_nang', $id_chuc_nang)->first();
            if (!$check) {
                return response()->json([
                    'status'    =>  0,
                    'message'   =>  'Bạn không có quyền thực hiện chức năng này!'
                ]);
            }
        }

        $payload = [];

        if ($request->has('is_active')) {
            $payload['is_active'] = (int) $request->is_active;
        }

        if ($request->has('is_block')) {
            $payload['is_block'] = (int) $request->is_block;
        }

        if (empty($payload)) {
            return response()->json([
                'status' => false,
                'message' => 'Không có trạng thái khách hàng cần cập nhật',
            ]);
        }

        KhachHang::where('id', $request->id)->update($payload);
        return response()->json(['status' => true, 'message' => 'Thay đổi trạng thái khách hàng thành công']);
    }



    /**
     * @OA\Post(
     *     path="/client/doi-mat-khau",
     *     tags={"Khách hàng"},
     *     summary="Đổi mật khẩu khách hàng",
     *     description="Thay đổi mật khẩu cho khách hàng đang đăng nhập. Yêu cầu nhập mật khẩu hiện tại, mật khẩu mới và xác nhận mật khẩu mới",
     *     security={{"clientBearerAuth": {}}},
     *
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"password","new_password","confirm_password"},
     *             @OA\Property(property="password", type="string", format="password", example="123456", description="Mật khẩu hiện tại"),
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
     *                     @OA\Property(property="status", type="integer", example=1),
     *                     @OA\Property(property="message", type="string", example="Đổi mật khẩu thành công.")
     *                 ),
     *                 @OA\Schema(
     *                     type="object",
     *                     @OA\Property(property="status", type="integer", example=0),
     *                     @OA\Property(property="message", type="string", example="Mật khẩu hiện tại không đúng. Vui lòng nhập lại.")
     *                 ),
     *                 @OA\Schema(
     *                     type="object",
     *                     @OA\Property(property="status", type="integer", example=0),
     *                     @OA\Property(property="message", type="string", example="Mật khẩu hiện mới và xác nhận không khớp. Vui lòng nhập lại.")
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
        if ($user && $user instanceof \App\Models\KhachHang) {
            $request->validate([
                'password' => ['required', 'string'],
                'new_password' => ['required', 'string', 'min:6', 'regex:/^\S(?:[\s\S]*\S)?$/u'],
                'confirm_password' => ['required', 'same:new_password'],
            ], [
                'new_password.required' => 'Vui lòng nhập mật khẩu mới',
                'new_password.min' => 'Mật khẩu mới phải có ít nhất 6 ký tự',
                'new_password.regex' => 'Mật khẩu mới không được chứa khoảng trắng đầu hoặc cuối',
                'confirm_password.same' => 'Xác nhận mật khẩu không khớp',
                'confirm_password.required' => 'Vui lòng xác nhận mật khẩu mới',
                'password.required' => 'Vui lòng nhập mật khẩu hiện tại',
            ]);

            if (!$this->passwordMatches($user, $request->password)) {
                return response()->json([
                    'status'    =>  0,
                    'message'   =>  'Mật khẩu hiện tại không đúng. Vui lòng nhập lại.'
                ]);
            } else {
                if ($request->new_password != $request->confirm_password) {
                    return response()->json([
                        'status'    =>  0,
                        'message'   =>  'Mật khẩu hiện mới và xác nhận không khớp. Vui lòng nhập lại.'
                    ]);
                } else {
                    $user->password = $request->new_password;
                    $user->save();

                    return response()->json([
                        'status'    =>  1,
                        'message'   =>  'Đổi mật khẩu thành công.'
                    ]);
                }
            }
        }
    }

    /**
     * @OA\Post(
     *     path="/client/dang-nhap",
     *     tags={"Khách hàng"},
     *     summary="Đăng nhập khách hàng",
     *     description="Đăng nhập vào hệ thống bằng email và password của khách hàng",
     *
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"email","password"},
     *             @OA\Property(property="email", type="string", format="email", example="khachhang@example.com", description="Email đăng nhập"),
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
        $check = KhachHang::where('email', $request->email)->first();
        if ($check && (int) $check->is_active === 1 && (int) $check->is_block === 0 && $this->passwordMatches($check, $request->password)) {
            return response()->json([
                'status' => true,
                'message' => 'Đăng nhập thành công',
                'token' => $check->createToken('key_client')->plainTextToken,
            ]);
        } else {
            return response()->json([
                'status' => false,
                'message' => 'Tài khoản sai email hoặc password',
            ]);
        }
    }

    /**
     * @OA\Post(
     *     path="/client/dang-ky",
     *     tags={"Khách hàng"},
     *     summary="Đăng ký khách hàng",
     *     description="Đăng ký tài khoản khách hàng mới trong hệ thống",
     *
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"ho_va_ten","email","so_dien_thoai","password","re_password","cccd","ngay_sinh"},
     *             @OA\Property(property="ho_va_ten", type="string", example="Nguyễn Văn A", description="Họ và tên khách hàng (tối đa 255 ký tự)"),
     *             @OA\Property(property="email", type="string", format="email", example="khachhang@example.com", description="Email đăng ký (phải là email hợp lệ và chưa tồn tại)"),
     *             @OA\Property(property="so_dien_thoai", type="string", example="0987654321", description="Số điện thoại (phải có đúng 10 chữ số)"),
     *             @OA\Property(property="password", type="string", format="password", example="123456", description="Mật khẩu (tối thiểu 6 ký tự)"),
     *             @OA\Property(property="re_password", type="string", format="password", example="123456", description="Xác nhận mật khẩu (phải khớp với password)"),
     *             @OA\Property(property="cccd", type="string", example="001234567890", description="Căn cước công dân (phải có đúng 12 chữ số và chưa tồn tại)"),
     *             @OA\Property(property="ngay_sinh", type="string", format="date", example="1990-01-01", description="Ngày sinh (định dạng YYYY-MM-DD)")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Thành công",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Đăng ký thành công")
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Lỗi validation",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="The given data was invalid."),
     *             @OA\Property(
     *                 property="errors",
     *                 type="object",
     *                 description="Chi tiết lỗi validation",
     *                 @OA\Property(
     *                     property="email",
     *                     type="array",
     *                     @OA\Items(type="string", example="Email đã tồn tại")
     *                 ),
     *                 @OA\Property(
     *                     property="cccd",
     *                     type="array",
     *                     @OA\Items(type="string", example="CCCD đã tồn tại")
     *                 ),
     *                 @OA\Property(
     *                     property="re_password",
     *                     type="array",
     *                     @OA\Items(type="string", example="Xác nhận mật khẩu không khớp")
     *                 )
     *             )
     *         )
     *     )
     * )
     */
    public function dangKy(KhachHangDangKyRequest $request)
    {
        KhachHang::create([
            'ho_va_ten'     => $request->ho_va_ten,
            'email'         => $request->email,
            'so_dien_thoai' => $request->so_dien_thoai,
            'password'      => $request->password,
            'cccd'          => $request->cccd,
            'ngay_sinh'     => $request->ngay_sinh,
            'is_active'     => 1,
            'is_block'      => 0,
        ]);


        return response()->json([
            'status' => true,
            'message' => 'Đăng ký thành công',
        ]);
    }
    /**
     * @OA\Get(
     *     path="/client/check-token",
     *     tags={"Khách hàng"},
     *     summary="Kiểm tra token khách hàng",
     *     description="Kiểm tra tính hợp lệ của token đăng nhập khách hàng và trả về thông tin cơ bản",
     *     security={{"clientBearerAuth": {}}},
     *
     *     @OA\Response(
     *         response=200,
     *         description="Token hợp lệ",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="boolean", example=true),
     *             @OA\Property(property="ho_ten", type="string", example="Nguyễn Văn A"),
     *             @OA\Property(property="email", type="string", example="khachhang@example.com")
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
        if ($user && $user instanceof \App\Models\KhachHang && (int) $user->is_active === 1 && (int) $user->is_block === 0) {
            return response()->json([
                'status' => true,
                'ho_ten' => $user->ho_va_ten,
                'email'  => $user->email,
            ]);
        } else {
            return response()->json([
                'status' => false,
                'message' => 'Bạn không có quyền truy cập.',
            ]);
        }
    }
    /**
     * @OA\Get(
     *     path="/client/profile/get-data",
     *     tags={"Khách hàng"},
     *     summary="Lấy thông tin profile khách hàng",
     *     description="Trả về thông tin khách hàng đang đăng nhập",
     *     security={{"clientBearerAuth": {}}},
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
     *                 @OA\Property(property="email", type="string", example="khachhang@example.com"),
     *                 @OA\Property(property="ho_va_ten", type="string", example="Nguyễn Văn A"),
     *                 @OA\Property(property="so_dien_thoai", type="string", nullable=true, example="0901234567"),
     *                 @OA\Property(property="cccd", type="string", nullable=true, example="001234567890"),
     *                 @OA\Property(property="ngay_sinh", type="string", format="date", nullable=true, example="1990-01-15"),
     *                 @OA\Property(property="avatar", type="string", nullable=true, example="https://example.com/avatar.jpg"),
     *                 @OA\Property(property="is_active", type="integer", example=1),
     *                 @OA\Property(property="is_block", type="integer", example=0)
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
        if ($user && $user instanceof \App\Models\KhachHang) {
            LoyaltyService::ensureBirthdayVoucher($user);
            $user->refresh();

            return response()->json([
                'status' => true,
                'data'   => array_merge($user->toArray(), [
                    'loyalty' => LoyaltyService::summary($user),
                    'vouchers' => LoyaltyService::availableVouchers($user),
                ]),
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
     *     path="/client/profile/update",
     *     tags={"Khách hàng"},
     *     summary="Cập nhật thông tin profile khách hàng",
     *     description="Cập nhật thông tin cá nhân của khách hàng đang đăng nhập",
     *     security={{"clientBearerAuth": {}}},
     *
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             @OA\Property(property="ho_va_ten", type="string", example="Nguyễn Văn A"),
     *             @OA\Property(property="ngay_sinh", type="string", format="date", example="1990-01-01"),
     *             @OA\Property(property="so_dien_thoai", type="string", example="0987654321")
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
        if ($user && $user instanceof \App\Models\KhachHang) {
            $data = $request->validate([
                'ho_va_ten' => ['required', 'string', 'max:255', 'regex:/^[\p{L}\p{M}]+(?: +[\p{L}\p{M}]+)*$/u'],
                'ngay_sinh' => ['required', 'date', 'before_or_equal:'.now('Asia/Ho_Chi_Minh')->toDateString()],
                'so_dien_thoai' => ['required', 'string', 'digits:10', \Illuminate\Validation\Rule::unique('khach_hangs', 'so_dien_thoai')->ignore($user->id)],
            ], [
                'ho_va_ten.required' => 'Vui lòng nhập họ và tên',
                'ho_va_ten.regex' => 'Họ và tên chỉ được chứa chữ cái và khoảng trắng',
                'ngay_sinh.required' => 'Vui lòng nhập ngày sinh',
                'ngay_sinh.date' => 'Ngày sinh không hợp lệ',
                'ngay_sinh.before_or_equal' => 'Ngày sinh không được ở tương lai',
                'so_dien_thoai.required' => 'Vui lòng nhập số điện thoại',
                'so_dien_thoai.digits' => 'Số điện thoại phải có 10 chữ số',
                'so_dien_thoai.unique' => 'Số điện thoại đã được sử dụng',
            ]);
            $user->update($data);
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
     *     path="/client/dang-xuat",
     *     tags={"Khách hàng"},
     *     summary="Đăng xuất khách hàng",
     *     description="Đăng xuất khách hàng khỏi thiết bị hiện tại (xóa token hiện tại)",
     *     security={{"clientBearerAuth": {}}},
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
        if ($user && $user instanceof \App\Models\KhachHang) {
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
     *     path="/client/dang-xuat-all",
     *     tags={"Khách hàng"},
     *     summary="Đăng xuất tất cả thiết bị",
     *     description="Đăng xuất khách hàng khỏi tất cả các thiết bị (xóa tất cả token)",
     *     security={{"clientBearerAuth": {}}},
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
        if ($user && $user instanceof \App\Models\KhachHang) {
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
