<?php

namespace App\Http\Controllers;

use App\Models\ChiTietDichVu;
use App\Models\DonHang;
use App\Models\KhachHang;
use App\Models\LogGiaoDich;
use App\Models\PhanQuyen;
use App\Models\Ve;
use App\Models\Voucher;
use App\Services\OrderPaymentDetails;
use App\Services\OrderPaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class DonHangController extends BaseController
{
    private const APP_TIMEZONE = 'Asia/Ho_Chi_Minh';
    /**
     * @OA\Get(
     *     path="/admin/don-hang/get-data",
     *     tags={"Đơn hàng"},
     *     summary="Lấy danh sách đơn hàng",
     *     description="Lấy tất cả đơn hàng trong hệ thống với thông tin khách hàng",
     *     security={{"adminBearerAuth": {}}},
     *
     *     @OA\Response(
     *         response=200,
     *         description="Thành công",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Lấy dữ liệu đơn hàng thành công"),
     *             @OA\Property(
     *                 property="data",
     *                 type="array",
     *                 @OA\Items(
     *                     @OA\Property(property="id", type="integer", example=1),
     *                     @OA\Property(property="ma_don_hang", type="string", example="DH001"),
     *                     @OA\Property(property="id_khach_hang", type="integer", example=1),
     *                     @OA\Property(property="ten_khach_hang", type="string", example="Nguyễn Văn A"),
     *                     @OA\Property(property="tong_tien", type="number", example=200000),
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
            $id_chuc_nang = 12;
            $id_chuc_vu = $user->id_chuc_vu;
            $check = PhanQuyen::where('id_chuc_vu', $id_chuc_vu)->where('id_chuc_nang', $id_chuc_nang)->first();
            if (!$check) {
                return response()->json([
                    'status' => 0,
                    'message' => 'Bạn không có quyền thực hiện chức năng này!'
                ]);
            }
        }
        $expiredCancelledTickets = $this->capNhatDonQuaHanThanhToan();

        $query = DonHang::join('khach_hangs', 'don_hangs.id_khach_hang', 'khach_hangs.id')
            ->select('don_hangs.*', 'khach_hangs.ho_va_ten as ten_khach_hang');

        if (DonHang::hasColumn('trang_thai')) {
            $query->where('don_hangs.trang_thai', '!=', DonHang::TRANG_THAI_DA_HUY);
        }

        $this->apDungBoLocNgayDat($query, $request);

        $search = trim((string) $request->input('search', ''));
        if ($search !== '') {
            $like = '%' . $search . '%';
            $query->where(function ($query) use ($like) {
                $query->where('don_hangs.ma_don_hang', 'like', $like)
                    ->orWhere('khach_hangs.ho_va_ten', 'like', $like)
                    ->orWhere('don_hangs.tong_tien', 'like', $like)
                    ->orWhere('don_hangs.tien_thuc_nhan', 'like', $like);
            });
        }

        $query->orderByDesc('don_hangs.ngay_dat');

        $dataVeHuy = $this->layDanhSachVeHuy($request);

        if ($request->has('per_page') || $request->has('page') || $search !== '') {
            $perPage = max(1, min((int) $request->input('per_page', 50), 100));
            $page = max(1, (int) $request->input('page', 1));
            $data = $query->paginate($perPage, ['*'], 'page', $page);

            return response()->json([
                'status' => true,
                'message' => 'Lay du lieu don hang thanh cong',
                'data' => $data->items(),
                'total' => $data->total(),
                'current_page' => $data->currentPage(),
                'per_page' => $data->perPage(),
                'last_page' => $data->lastPage(),
                'data_ve_huy' => $dataVeHuy,
                'expired_cancelled_tickets' => $expiredCancelledTickets,
            ]);
        }

        $data = $query->get();
        return response()->json([
            'status' => true,
            'message' => 'Lấy dữ liệu đơn hàng thành công',
            'data' => $data,
            'data_ve_huy' => $dataVeHuy,
            'expired_cancelled_tickets' => $expiredCancelledTickets,
        ]);
    }

    /**
     * @OA\Get(
     *     path="/client/dat-ve/chi-tiet-thanh-toan-don-hang/{ma_don_hang}",
     *     tags={"Đặt vé - Khách hàng"},
     *     summary="Lấy chi tiết thanh toán đơn hàng",
     *     description="Lấy thông tin chi tiết đơn hàng để hiển thị trang thanh toán/xác nhận",
     *     security={{"clientBearerAuth": {}}},
     *
     *     @OA\Parameter(
     *         name="ma_don_hang",
     *         in="path",
     *         required=true,
     *         description="Mã đơn hàng",
     *         @OA\Schema(type="string", example="DHdd2d8eac")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Lấy chi tiết thành công",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Lấy chi tiết đơn hàng thành công"),
     *             @OA\Property(
     *                 property="data",
     *                 type="object",
     *                 @OA\Property(
     *                     property="don_hang",
     *                     type="object",
     *                     @OA\Property(property="ma_don_hang", type="string", example="DHdd2d8eac"),
     *                     @OA\Property(property="ngay_dat", type="string", format="date", example="2025-11-27"),
     *                     @OA\Property(property="tong_tien", type="number", example=65000),
     *                     @OA\Property(property="giam_gia", type="number", example=26000),
     *                     @OA\Property(property="tien_thuc_nhan", type="number", example=39000),
     *                     @OA\Property(property="is_thanh_toan", type="boolean", example=false)
     *                 ),
     *                 @OA\Property(
     *                     property="khach_hang",
     *                     type="object",
     *                     @OA\Property(property="ho_va_ten", type="string", example="Nguyễn Văn A"),
     *                     @OA\Property(property="email", type="string", example="nguyenvana@example.com"),
     *                     @OA\Property(property="so_dien_thoai", type="string", example="0987654321")
     *                 ),
     *                 @OA\Property(
     *                     property="phim",
     *                     type="object",
     *                     @OA\Property(property="ten_phim", type="string", example="Avengers: Endgame"),
     *                     @OA\Property(property="the_loai", type="string", example="Hành động, Khoa học viễn tưởng"),
     *                     @OA\Property(property="thoi_luong", type="integer", example=181),
     *                     @OA\Property(property="hinh_anh", type="string", example="avengers.jpg"),
     *                     @OA\Property(property="ten_phong", type="string", example="Phòng 1"),
     *                     @OA\Property(property="ngay_chieu", type="string", format="date", example="2025-11-28"),
     *                     @OA\Property(property="thoi_gian_bat_dau", type="string", format="time", example="19:30:00"),
     *                     @OA\Property(property="thoi_gian_ket_thuc", type="string", format="time", example="22:30:00")
     *                 ),
     *                 @OA\Property(
     *                     property="ve",
     *                     type="array",
     *                     @OA\Items(
     *                         @OA\Property(property="ma_ve", type="string", example="VE12345678"),
     *                         @OA\Property(property="ten_ghe", type="string", example="H8"),
     *                         @OA\Property(property="gia_ve", type="number", example=20000)
     *                     )
     *                 ),
     *                 @OA\Property(
     *                     property="dich_vu",
     *                     type="array",
     *                     @OA\Items(
     *                         @OA\Property(property="ten_dich_vu", type="string", example="Bắp Rang Bơ"),
     *                         @OA\Property(property="so_luong", type="integer", example=1),
     *                         @OA\Property(property="don_gia", type="number", example=45000),
     *                         @OA\Property(property="thanh_tien", type="number", example=45000)
     *                     )
     *                 ),
     *                 @OA\Property(
     *                     property="voucher",
     *                     type="object",
     *                     nullable=true,
     *                     @OA\Property(property="ma_code", type="string", example="SALE40OFF"),
     *                     @OA\Property(property="so_giam_gia", type="number", example=40),
     *                     @OA\Property(property="so_tien_toi_da", type="number", example=0),
     *                     @OA\Property(property="so_tien_giam_gia", type="number", example=50000)
     *                 ),
     *                 @OA\Property(
     *                     property="summary",
     *                     type="object",
     *                     @OA\Property(property="tong_tien_ve", type="number", example=20000),
     *                     @OA\Property(property="tong_tien_dich_vu", type="number", example=45000),
     *                     @OA\Property(property="giam_gia", type="number", example=26000),
     *                     @OA\Property(property="tong_thanh_toan", type="number", example=39000)
     *                 ),
     *                 @OA\Property(
     *                     property="thanh_toan",
     *                     type="object",
     *                     @OA\Property(property="link_qr_code", type="string", example="https://img.vietqr.io/image/MBBank-1910061030119-compact.png?amount=39000&addInfo=DHdd2d8eac"),
     *                     @OA\Property(property="ngan_hang", type="string", example="MB Bank"),
     *                     @OA\Property(property="so_tai_khoan", type="string", example="1910061030119"),
     *                     @OA\Property(property="chu_tai_khoan", type="string", example="RAP CHIEU PHIM K24"),
     *                     @OA\Property(property="noi_dung", type="string", example="DHdd2d8eac")
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Chưa đăng nhập",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Bạn cần đăng nhập để xem đơn hàng")
     *         )
     *     ),
     *     @OA\Response(
     *         response=403,
     *         description="Đơn hàng không thuộc về tài khoản hiện tại",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Đơn hàng không thuộc về tài khoản hiện tại")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Không tìm thấy đơn hàng",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Không tìm thấy đơn hàng với mã: DHdd2d8eac")
     *         )
     *     )
     * )
     */
    public function getChiTietThanhToanDonHang(Request $request)
    {
        $user = Auth::guard('sanctum')->user();
        if (!$user || !($user instanceof \App\Models\KhachHang)) {
            return response()->json([
                'status' => false,
                'message' => 'Bạn cần đăng nhập để xem đơn hàng'
            ], 401);
        }
        $ma_don_hang = $request->route('ma_don_hang');
        $donHang = DonHang::where('ma_don_hang', $ma_don_hang)->first();
        if (!$donHang) {
            return response()->json([
                'status' => false,
                'message' => 'Không tìm thấy đơn hàng với mã: ' . $ma_don_hang
            ], 404);
        }
        if ((int) $donHang->id_khach_hang !== (int) $user->id) {
            return response()->json([
                'status' => false,
                'message' => 'Đơn hàng không thuộc về tài khoản hiện tại'
            ], 403);
        }
        if ($this->donHangDaQuaHanThanhToan($donHang)) {
            $this->huyVeTheoDonHang($donHang->id);
        }

        $donHang->refresh();
        $donHangDaHuy = $donHang->daHuy();

        $allowCancelledDetail = $request->boolean('allow_cancelled_detail');

        if ($donHangDaHuy && !$allowCancelledDetail) {
            return response()->json([
                'status' => false,
                'code' => 'ORDER_CANCELLED',
                'message' => 'Đơn hàng đã bị hủy vì chưa thanh toán trong 30 phút.'
            ], 409);
        }

        $veDaDat = $this->layVeTheoDonHang($donHang);
        $thongTinPhim = $veDaDat->first();
        $dichVuDaDat = ChiTietDichVu::where('chi_tiet_dich_vus.id_don_hang', $donHang->id)
            ->join('dich_vus', 'dich_vus.id', 'chi_tiet_dich_vus.id_dich_vu')
            ->select(
                'dich_vus.ten_dich_vu',
                'chi_tiet_dich_vus.so_luong',
                'chi_tiet_dich_vus.don_gia',
                'chi_tiet_dich_vus.thanh_tien',
                'chi_tiet_dich_vus.trang_thai_chuan_bi'
            )
            ->get()
            ->map(function ($item) {
                $soLuong = (int) ($item->so_luong ?? 1);
                return [
                    'ten_dich_vu' => $item->ten_dich_vu,
                    'so_luong' => $soLuong,
                    'don_gia' => $item->don_gia,
                    'thanh_tien' => $item->thanh_tien ?? ($item->don_gia * $soLuong),
                    'trang_thai_chuan_bi' => (int) ($item->trang_thai_chuan_bi ?? ChiTietDichVu::CHO_CHUAN_BI),
                    'trang_thai_chuan_bi_label' => $this->labelTrangThaiDichVu($item->trang_thai_chuan_bi ?? ChiTietDichVu::CHO_CHUAN_BI),
                ];
            });

        $voucher = null;
        if (!empty($donHang->id_voucher)) {
            $voucher = Voucher::find($donHang->id_voucher);
        }
        $tongTienVe = $veDaDat->sum('gia_ve');
        $tongTienDichVu = $dichVuDaDat->sum('thanh_tien');
        return response()->json([
            'status' => true,
            'message' => 'Lấy chi tiết đơn hàng thành công',
            'data' => [
                'don_hang' => [
                    'ma_don_hang' => $donHang->ma_don_hang,
                    'ngay_dat' => $donHang->ngay_dat,
                    'tong_tien' => $donHang->tong_tien,
                    'giam_gia' => $donHang->giam_gia,
                    'tien_thuc_nhan' => $donHang->tien_thuc_nhan,
                    'is_thanh_toan' => $donHang->daThanhToan(),
                    'is_da_huy' => $donHangDaHuy,
                    'trang_thai' => (int) $donHang->trang_thai,
                    'ly_do_huy' => $donHangDaHuy ? $donHang->ly_do_huy : null,
                    'huy_luc' => $donHangDaHuy ? optional($donHang->huy_luc)->toIso8601String() : null,
                    'han_thanh_toan' => ($donHangDaHuy || $donHang->daThanhToan()) ? null : $donHang->hanThanhToan()->toIso8601String(),
                    'remaining_seconds' => ($donHangDaHuy || $donHang->daThanhToan()) ? 0 : $donHang->soGiayConLaiThanhToan(),
                ],
                'khach_hang' => [
                    'ho_va_ten' => $user->ho_va_ten,
                    'email' => $user->email,
                    'so_dien_thoai' => $user->so_dien_thoai,
                ],
                'phim' => $thongTinPhim ? [
                    'ten_phim' => $thongTinPhim->ten_phim,
                    'the_loai' => $thongTinPhim->the_loai,
                    'thoi_luong' => $thongTinPhim->thoi_luong,
                    'hinh_anh' => $thongTinPhim->hinh_anh,
                    'ten_phong' => $thongTinPhim->ten_phong,
                    'ngay_chieu' => $thongTinPhim->ngay_chieu,
                    'thoi_gian_bat_dau' => $thongTinPhim->thoi_gian_bat_dau,
                    'thoi_gian_ket_thuc' => $thongTinPhim->thoi_gian_ket_thuc,
                ] : null,
                've' => $veDaDat->map(function ($ve) {
                    return [
                        'ma_ve' => $ve->ma_ve,
                        'ten_ghe' => $ve->ten_ghe,
                        'gia_ve' => $ve->gia_ve,
                        'tinh_trang' => $ve->tinh_trang,
                    ];
                }),
                'dich_vu' => $dichVuDaDat,
                'voucher' => $voucher ? [
                    'ma_code' => $voucher->ma_code,
                    'so_giam_gia' => $voucher->so_giam_gia,
                    'so_tien_toi_da' => $voucher->so_tien_toi_da,
                    'so_tien_giam_gia' => $voucher->so_tien_giam_gia,
                ] : null,
                'summary' => [
                    'tong_tien_ve' => $tongTienVe,
                    'tong_tien_dich_vu' => $tongTienDichVu,
                    'giam_gia' => $donHang->giam_gia,
                    'tong_thanh_toan' => $donHang->tien_thuc_nhan,
                ],
                'thanh_toan' => ($donHangDaHuy || $donHang->daThanhToan()) ? null : OrderPaymentDetails::forOrder($donHang),
            ]
        ]);
    }

    /**
     * @OA\Get(
     *     path="/client/don-hang/danh-sach",
     *     tags={"Đặt vé - Khách hàng"},
     *     summary="Lấy danh sách đơn hàng của khách hàng",
     *     description="Lấy tất cả đơn hàng (lịch sử đặt vé) của khách hàng hiện tại",
     *     security={{"clientBearerAuth": {}}},
     *
     *     @OA\Response(
     *         response=200,
     *         description="Lấy danh sách thành công",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Lấy danh sách đơn hàng thành công"),
     *             @OA\Property(
     *                 property="data",
     *                 type="array",
     *                 @OA\Items(
     *                     @OA\Property(property="id", type="integer", example=1),
     *                     @OA\Property(property="ma_don_hang", type="string", example="DHdd2d8eac"),
     *                     @OA\Property(property="ngay_dat", type="string", format="date", example="2025-11-27"),
     *                     @OA\Property(property="tong_tien", type="number", example=65000),
     *                     @OA\Property(property="giam_gia", type="number", example=26000),
     *                     @OA\Property(property="tien_thuc_nhan", type="number", example=39000),
     *                     @OA\Property(property="is_thanh_toan", type="boolean", example=true),
     *                     @OA\Property(
     *                         property="phim",
     *                         type="object",
     *                         @OA\Property(property="ten_phim", type="string", example="Avengers: Endgame"),
     *                         @OA\Property(property="hinh_anh", type="string", example="avengers.jpg"),
     *                         @OA\Property(property="ngay_chieu", type="string", format="date", example="2025-11-28"),
     *                         @OA\Property(property="thoi_gian_bat_dau", type="string", format="time", example="19:30:00"),
     *                         @OA\Property(property="ten_phong", type="string", example="Phòng 1")
     *                     ),
     *                     @OA\Property(property="so_ve", type="integer", example=1),
     *                     @OA\Property(
     *                         property="danh_sach_ghe",
     *                         type="array",
     *                         @OA\Items(type="string", example="H8")
     *                     ),
     *                     @OA\Property(
     *                         property="dich_vu",
     *                         type="array",
     *                         @OA\Items(
     *                             @OA\Property(property="ten_dich_vu", type="string", example="Bắp Rang Bơ"),
     *                             @OA\Property(property="hinh_anh", type="string", example="popcorn.jpg"),
     *                             @OA\Property(property="so_luong", type="integer", example=1),
     *                             @OA\Property(property="don_gia", type="number", example=45000),
     *                             @OA\Property(property="thanh_tien", type="number", example=45000)
     *                         )
     *                     ),
     *                     @OA\Property(
     *                         property="voucher",
     *                         type="object",
     *                         nullable=true,
     *                         @OA\Property(property="ma_code", type="string", example="SALE40OFF")
     *                     ),
     *                     @OA\Property(property="created_at", type="string", format="date-time")
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Chưa đăng nhập",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Bạn cần đăng nhập để xem đơn hàng")
     *         )
     *     )
     * )
     */
    public function getDonHangCuaKhachHang(Request $request)
    {
        $user = Auth::guard('sanctum')->user();
        if (!$user || !($user instanceof \App\Models\KhachHang)) {
            return response()->json([
                'status' => false,
                'message' => 'Bạn cần đăng nhập để xem đơn hàng'
            ], 401);
        }

        // Lấy danh sách đơn hàng của khách hàng
        $this->capNhatDonQuaHanThanhToan();

        $donHangs = DonHang::where('id_khach_hang', $user->id)
            ->orderBy('created_at', 'desc')
            ->get();

        $result = $donHangs->map(function ($donHang) {
            // Lấy thông tin vé và phim
            $veDaDat = $this->layVeTheoDonHang($donHang);

            $thongTinPhim = $veDaDat->first();

            // Đếm số vé
            $soVe = $veDaDat->count();
            $daHuyViQuaHanThanhToan = $donHang->daHuy();
            $hanThanhToan = ($donHang->daThanhToan() || $daHuyViQuaHanThanhToan)
                ? null
                : $donHang->hanThanhToan()
                    ->toIso8601String();

            // Lấy voucher (nếu có)
            $voucher = null;
            if (!empty($donHang->id_voucher)) {
                $voucher = Voucher::find($donHang->id_voucher);
            }

            // Lấy dịch vụ đã đặt
            $dichVuDaDat = ChiTietDichVu::where('chi_tiet_dich_vus.id_don_hang', $donHang->id)
                ->join('dich_vus', 'dich_vus.id', 'chi_tiet_dich_vus.id_dich_vu')
                ->select(
                    'dich_vus.ten_dich_vu',
                    'dich_vus.hinh_anh',
                    'chi_tiet_dich_vus.so_luong',
                    'chi_tiet_dich_vus.don_gia',
                    'chi_tiet_dich_vus.thanh_tien',
                    'chi_tiet_dich_vus.trang_thai_chuan_bi'
                )
                ->get()
                ->map(function ($item) {
                    $soLuong = (int) ($item->so_luong ?? 1);
                    return [
                        'ten_dich_vu' => $item->ten_dich_vu,
                        'hinh_anh' => $item->hinh_anh,
                        'so_luong' => $soLuong,
                        'don_gia' => $item->don_gia,
                        'thanh_tien' => $item->thanh_tien ?? ($item->don_gia * $soLuong),
                        'trang_thai_chuan_bi' => (int) ($item->trang_thai_chuan_bi ?? ChiTietDichVu::CHO_CHUAN_BI),
                        'trang_thai_chuan_bi_label' => $this->labelTrangThaiDichVu($item->trang_thai_chuan_bi ?? ChiTietDichVu::CHO_CHUAN_BI),
                    ];
                });

            return [
                'id' => $donHang->id,
                'ma_don_hang' => $donHang->ma_don_hang,
                'ngay_dat' => $donHang->ngay_dat,
                'tong_tien' => $donHang->tong_tien,
                'giam_gia' => $donHang->giam_gia,
                'tien_thuc_nhan' => $donHang->tien_thuc_nhan,
                'is_thanh_toan' => $donHang->daThanhToan(),
                'is_da_huy' => $daHuyViQuaHanThanhToan,
                'trang_thai' => (int) $donHang->trang_thai,
                'ly_do_huy' => $daHuyViQuaHanThanhToan ? $donHang->ly_do_huy : null,
                'huy_luc' => $daHuyViQuaHanThanhToan ? optional($donHang->huy_luc)->toIso8601String() : null,
                'han_thanh_toan' => $hanThanhToan,
                'phim' => $thongTinPhim ? [
                    'ten_phim' => $thongTinPhim->ten_phim,
                    'hinh_anh' => $thongTinPhim->hinh_anh,
                    'ngay_chieu' => $thongTinPhim->ngay_chieu,
                    'thoi_gian_bat_dau' => $thongTinPhim->thoi_gian_bat_dau,
                    'ten_phong' => $thongTinPhim->ten_phong,
                ] : null,
                'so_ve' => $soVe,
                'danh_sach_ghe' => $veDaDat->pluck('ten_ghe')->toArray(),
                'tinh_trang_ve' => $veDaDat->pluck('tinh_trang')->toArray(),
                'dich_vu' => $dichVuDaDat,
                'voucher' => $voucher ? [
                    'ma_code' => $voucher->ma_code,
                ] : null,
                'created_at' => $donHang->created_at,
            ];
        });

        return response()->json([
            'status' => true,
            'message' => 'Lấy danh sách đơn hàng thành công',
            'data' => $result
        ]);
    }
    public function convert($description)
    {
        // Tìm pattern DH theo sau bởi chuỗi hex (với hoặc không có dấu -)
        if (preg_match('/DH-?([a-f0-9\\-]+)/i', $description, $matches)) {
            $code = $matches[0]; // Lấy toàn bộ match bao gồm "DH"

            // Loại bỏ các ký tự không phải hex và dấu -
            $rawUuid = preg_replace('/[^a-f0-9]/i', '', $matches[1]);

            // Nếu có đủ 32 ký tự (UUID đầy đủ)
            if (strlen($rawUuid) >= 32) {
                $rawUuid = substr($rawUuid, 0, 32);
                $formattedUuid = substr($rawUuid, 0, 8) . '-' .
                    substr($rawUuid, 8, 4) . '-' .
                    substr($rawUuid, 12, 4) . '-' .
                    substr($rawUuid, 16, 4) . '-' .
                    substr($rawUuid, 20, 12);

                return 'DH-' . $formattedUuid;
            }

            // Nếu ít hơn 32 ký tự, trả về format ngắn DHxxxxxxxx
            if (strlen($rawUuid) >= 8) {
                return 'DH' . substr($rawUuid, 0, 8);
            }
        }

        return null;
    }

    private function labelTrangThaiDichVu(int $status): string
    {
        return match ($status) {
            ChiTietDichVu::DANG_CHUAN_BI => 'Dang chuan bi',
            ChiTietDichVu::DA_CHUAN_BI => 'Da chuan bi',
            ChiTietDichVu::DA_NHAN => 'Da nhan',
            default => 'Cho chuan bi',
        };
    }

    /**
     * @OA\Get(
     *     path="/auto",
     *     tags={"Hệ thống"},
     *     summary="Tự động kiểm tra và xử lý giao dịch ngân hàng",
     *     description="API tự động kiểm tra lịch sử giao dịch từ MB Bank và cập nhật trạng thái thanh toán cho đơn hàng. API này được gọi tự động bởi cron job hoặc command artisan.",
     *
     *     @OA\Response(
     *         response=200,
     *         description="Xử lý thành công (không có response body, chỉ ghi log)"
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Lỗi khi gọi API ngân hàng hoặc xử lý giao dịch"
     *     )
     * )
     */
    public function autoGiaoDich(): bool
    {
        $token = trim((string) config('services.sepay.api_token'));
        if ($token === '') {
            Log::warning('Missing SEPAY_API_TOKEN, skip auto transaction check');
            return false;
        }

        $baseUrl = rtrim(trim((string) config('services.sepay.api_base_url')), '/');
        if (str_ends_with($baseUrl, '/v2')) {
            $baseUrl = substr($baseUrl, 0, -3);
        }

        if (!in_array($baseUrl, ['https://userapi.sepay.vn', 'https://userapi-sandbox.sepay.vn'], true)
            || !ctype_digit(trim((string) config('services.sepay.account_number')))) {
            Log::warning('Invalid SePay base URL or destination account');
            return false;
        }

        try {
            return Cache::lock('sepay:poll-transactions', 180)->get(function () use ($baseUrl, $token) {
                $query = $this->buildSepayTransactionQuery();

                for ($page = 1; $page <= 10; $page++) {
                    $response = Http::acceptJson()->withToken($token)
                        ->connectTimeout(5)->timeout(12)->withoutRedirecting()
                        ->get($baseUrl.'/v2/transactions', $query + ['page' => $page]);

                    if (!$response->successful()) {
                        Log::warning('SePay transaction list request failed', ['http_status' => $response->status()]);
                        return false;
                    }

                    $data = $response->json();
                    if (($data['status'] ?? null) !== 'success' || !is_array($data['data'] ?? null)
                        || !array_is_list($data['data'])) {
                        Log::warning('SePay returned an invalid transaction list');
                        return false;
                    }

                    foreach ($data['data'] as $item) {
                        if (is_array($item)) {
                            $this->reconcileSepayTransaction($item);
                        }
                    }

                    if (($data['meta']['pagination']['has_more'] ?? false) !== true) {
                        $this->capNhatDonQuaHanThanhToan();
                        return true;
                    }
                }

                Log::warning('SePay scan reached the page limit before reading the full window');
                return false;
            });
        } catch (\Throwable $exception) {
            Log::error('SePay reconciliation failed', ['error_type' => get_class($exception)]);
            return false;
        }
    }

    private function reconcileSepayTransaction(array $item): void
    {
        $ref = $item['id'] ?? null;
        if (!$this->isTargetSepayTransaction($item) || !is_string($ref) || trim($ref) === '' || strlen($ref) > 100) {
            return;
        }

        DB::transaction(function () use ($item, $ref) {
            if (LogGiaoDich::where('refNo', $ref)->exists()) {
                return;
            }

            $code = $this->getSepayOrderCode($item);
            $amount = (int) $item['amount_in'];
            $transactionDate = is_string($item['transaction_date'] ?? null) ? $item['transaction_date'] : null;
            $order = $code === null ? null : DonHang::where('ma_don_hang', $code)->lockForUpdate()->first();
            $expected = $order ? (int) $order->tien_thuc_nhan : null;
            $log = LogGiaoDich::create([
                'refNo' => $ref,
                'creditAmount' => $amount,
                'description' => $this->getSepayTransactionDescription($item),
                'transactionDate' => $transactionDate,
                'code' => $code,
                'id_don_hang' => $order?->id,
                'expected_amount' => $expected,
                'amount_difference' => $order ? $amount - $expected : null,
                'match_status' => LogGiaoDich::STATUS_UNMATCHED,
                'raw_payload' => $item,
            ]);

            if (!$order) {
                $log->update(['match_note' => 'Không tìm thấy đơn hàng từ nội dung chuyển khoản.']);
                return;
            }

            if ($amount !== $expected) {
                $log->update([
                    'match_status' => LogGiaoDich::STATUS_WRONG_AMOUNT,
                    'match_note' => 'Số tiền chuyển khoản không khớp với giá trị đơn hàng.',
                ]);
                return;
            }

            if (!$this->giaoDichNamTrongHanThanhToan($order, $transactionDate)) {
                $log->update([
                    'match_status' => LogGiaoDich::STATUS_EXPIRED_ORDER,
                    'match_note' => 'Giao dịch thiếu thời điểm hợp lệ hoặc phát sinh ngoài thời hạn giữ ghế.',
                ]);
                return;
            }

            if ($order->daHuy() && !OrderPaymentService::restoreCancelledOrderIfPossible($order)) {
                $log->update([
                    'match_status' => LogGiaoDich::STATUS_CANCELLED_ORDER,
                    'match_note' => 'Đơn đã hủy và không thể khôi phục ghế đã giữ.',
                ]);
                return;
            }

            $newlyPaid = OrderPaymentService::markPaid($order);
            $log->update([
                'match_status' => LogGiaoDich::STATUS_MATCHED,
                'match_note' => $newlyPaid
                    ? 'Tự động khớp giao dịch và xác nhận thanh toán.'
                    : 'Giao dịch khớp với đơn hàng đã thanh toán.',
                'processed_at' => Carbon::now(self::APP_TIMEZONE),
            ]);
        });
    }

    private function buildSepayTransactionQuery(): array
    {
        $query = [
            'transfer_type' => 'in',
            'amount_in_min' => 1,
            'transaction_date_sort' => 'desc',
            'per_page' => min(100, max(1, (int) config('services.sepay.per_page', 100))),
        ];

        $lookbackDays = (int) config('services.sepay.lookback_days', 7);
        if ($lookbackDays > 0) {
            $query['transaction_date_from'] = Carbon::now('Asia/Ho_Chi_Minh')
                ->subDays($lookbackDays)
                ->startOfDay()
                ->format('Y-m-d H:i:s');
        }

        $bankAccountId = config('services.sepay.bank_account_id');
        if (!empty($bankAccountId)) {
            $query['bank_account_id'] = $bankAccountId;
        }

        $bankBrandName = config('services.sepay.bank_brand_name');
        if (!empty($bankBrandName)) {
            $query['bank_brand_name'] = $bankBrandName;
        }

        return $query;
    }

    private function isTargetSepayTransaction(array $item): bool
    {
        $amount = $item['amount_in'] ?? null;
        if (($item['transfer_type'] ?? null) !== 'in'
            || (!is_int($amount) && !(is_string($amount) && ctype_digit($amount)))
            || filter_var($amount, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) === false) {
            return false;
        }

        $targetAccount = trim((string) config('services.sepay.account_number'));
        $transactionAccount = $item['account_number'] ?? null;
        $bankAccountId = trim((string) config('services.sepay.bank_account_id'));

        return is_string($transactionAccount) && $transactionAccount === $targetAccount
            && ($bankAccountId === '' || ($item['bank_account_id'] ?? null) === $bankAccountId);
    }

    private function getSepayTransactionDescription(array $item): string
    {
        return trim(implode(' ', array_filter([
            $item['code'] ?? null,
            $item['transaction_content'] ?? null,
            $item['reference_number'] ?? null,
        ])));
    }

    private function getSepayOrderCode(array $item): ?string
    {
        foreach ([
            $item['code'] ?? null,
            $item['transaction_content'] ?? null,
            $item['reference_number'] ?? null,
        ] as $value) {
            if (!$value) {
                continue;
            }

            $code = $this->convert((string) $value);
            if ($code) {
                return $code;
            }
        }

        return $this->convert($this->getSepayTransactionDescription($item));
    }

    /**
     * @OA\Post(
     *     path="/admin/don-hang/in-ve",
     *     tags={"Đơn hàng"},
     *     summary="Lấy thông tin chi tiết để in vé/hóa đơn",
     *     description="Lấy thông tin chi tiết đơn hàng bao gồm phim, vé và dịch vụ để in vé hoặc hóa đơn",
     *     security={{"adminBearerAuth": {}}},
     *
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             @OA\Property(property="ma_don_hang", type="string", example="DH12345678", description="Mã đơn hàng cần in vé"),
     *             description="Có thể gửi ma_hoa_don hoặc ma_don_hang, hoặc key đầu tiên bắt đầu bằng 'DH'"
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Lấy thông tin thành công",
     *         @OA\JsonContent(
     *             @OA\Property(
     *                 property="data",
     *                 type="object",
     *                 @OA\Property(property="ten_phim", type="string", example="Avengers: Endgame"),
     *                 @OA\Property(property="ngay_chieu", type="string", format="date", example="2025-12-05"),
     *                 @OA\Property(property="thoi_gian_bat_dau", type="string", format="time", example="19:30:00"),
     *                 @OA\Property(property="thoi_gian_ket_thuc", type="string", format="time", example="22:30:00"),
     *                 @OA\Property(property="ten_phong", type="string", example="Phòng 1"),
     *                 @OA\Property(property="ngon_ngu", type="string", example="Tiếng Anh - Phụ đề Việt"),
     *                 @OA\Property(property="giam_gia", type="number", example=10000),
     *                 @OA\Property(property="tong_tien", type="number", example=100000),
     *                 @OA\Property(property="tien_thuc_nhan", type="number", example=90000)
     *             ),
     *             @OA\Property(
     *                 property="ds_ve",
     *                 type="array",
     *                 @OA\Items(
     *                     type="object",
     *                     @OA\Property(property="id", type="integer", example=1),
     *                     @OA\Property(property="ma_ve", type="string", example="VE12345678"),
     *                     @OA\Property(property="ten_ghe", type="string", example="A1"),
     *                     @OA\Property(property="gia_ve", type="number", example=50000),
     *                     @OA\Property(property="tinh_trang", type="integer", example=1)
     *                 )
     *             ),
     *             @OA\Property(
     *                 property="ds_dv",
     *                 type="array",
     *                 @OA\Items(
     *                     type="object",
     *                     @OA\Property(property="id", type="integer", example=1),
     *                     @OA\Property(property="ten_dich_vu", type="string", example="Bắp Rang Bơ"),
     *                     @OA\Property(property="hinh_anh", type="string", example="popcorn.jpg"),
     *                     @OA\Property(property="gia", type="number", example=45000)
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
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Không tìm thấy đơn hàng"
     *     )
     * )
     */
    public function inVeHoaDon(Request $request)
    {
        $user = Auth::guard('sanctum')->user();
        if (!$user) {
            return response()->json([
                'status' => false,
                'message' => 'Bạn cần đăng nhập để thực hiện chức năng này!'
            ], 401);
        }

        if ($user->is_master != 1) {
            $id_chuc_nang = 12;
            $id_chuc_vu = $user->id_chuc_vu;
            $check = PhanQuyen::where('id_chuc_vu', $id_chuc_vu)->where('id_chuc_nang', $id_chuc_nang)->first();
            if (!$check) {
                return response()->json([
                    'status' => 0,
                    'message' => 'Bạn không có quyền thực hiện chức năng này!'
                ]);
            }
        }

        $maDonHang = $request->input('ma_hoa_don') ?: $request->input('ma_don_hang');
        if (!$maDonHang) {
            $rawContent = trim((string) $request->getContent());
            $decoded = json_decode($rawContent, true);

            if (is_string($decoded)) {
                $maDonHang = $decoded;
            } elseif (is_array($decoded)) {
                $maDonHang = $decoded['ma_hoa_don'] ?? $decoded['ma_don_hang'] ?? null;
            }
        }
        if (!$maDonHang) {
            $allInput = $request->all();
            $firstKey = !empty($allInput) ? array_key_first($allInput) : null;
            if ($firstKey && strpos($firstKey, 'DH') === 0) {
                $maDonHang = $firstKey;
            }
        }

        $donHang = DonHang::where('ma_don_hang', $maDonHang)->first();
        if (!$donHang) {
            return response()->json([
                'status' => false,
                'message' => 'Không tìm thấy đơn hàng!'
            ], 404);
        }

        if ($donHang->daHuy()) {
            return response()->json([
                'status' => false,
                'message' => 'Don hang da bi huy nen khong the in ve!'
            ], 403);
        }

        if (!$donHang->daThanhToan()) {
            return response()->json([
                'status' => false,
                'message' => 'Đơn hàng chưa thanh toán nên không thể in vé!'
            ], 403);
        }

        $data = DonHang::leftJoin('ves', 'don_hangs.id', 'ves.id_don_hang')
            ->leftJoin('suat_chieus', 'ves.id_suat_chieu', 'suat_chieus.id')
            ->leftJoin('phims', 'suat_chieus.id_phim', 'phims.id')
            ->leftJoin('phong_chieus', 'suat_chieus.id_phong_chieu', 'phong_chieus.id')
            ->where('don_hangs.ma_don_hang', $maDonHang)
            ->select(
                'don_hangs.ma_don_hang',
                'don_hangs.ngay_dat',
                'don_hangs.giam_gia',
                'don_hangs.tong_tien',
                'don_hangs.tien_thuc_nhan',
                'phims.ten_phim',
                'suat_chieus.ngay_chieu',
                'suat_chieus.thoi_gian_bat_dau',
                'suat_chieus.thoi_gian_ket_thuc',
                'phong_chieus.ten_phong',
                'phims.ngon_ngu'
            )
            ->groupBy(
                'don_hangs.ma_don_hang',
                'don_hangs.ngay_dat',
                'don_hangs.giam_gia',
                'don_hangs.tong_tien',
                'don_hangs.tien_thuc_nhan',
                'phims.ten_phim',
                'suat_chieus.ngay_chieu',
                'suat_chieus.thoi_gian_bat_dau',
                'suat_chieus.thoi_gian_ket_thuc',
                'phong_chieus.ten_phong',
                'phims.ngon_ngu'
            )
            ->first();
        $ds_ve = DonHang::join('ves', 'don_hangs.id', 'ves.id_don_hang')
            ->where('don_hangs.ma_don_hang', $maDonHang)
            ->select('ves.*')
            ->get();

        $ds_dv = DonHang::join('chi_tiet_dich_vus', 'chi_tiet_dich_vus.id_don_hang', 'don_hangs.id')
            ->join('dich_vus', 'dich_vus.id', 'chi_tiet_dich_vus.id_dich_vu')
            ->where('don_hangs.ma_don_hang', $maDonHang)
            ->select(
                'dich_vus.id',
                'dich_vus.ten_dich_vu',
                'dich_vus.hinh_anh',
                'chi_tiet_dich_vus.so_luong',
                'chi_tiet_dich_vus.don_gia as gia',
                'chi_tiet_dich_vus.thanh_tien',
                'chi_tiet_dich_vus.trang_thai_chuan_bi'
            )
            ->get();
        return response()->json([
            'status' => true,
            'data' => $data,
            'ds_ve' => $ds_ve,
            'ds_dv' => $ds_dv,
        ]);
    }

    public function capNhatThanhToan($id)
    {
        $user = Auth::guard('sanctum')->user();
        if (!$user || !($user instanceof \App\Models\NhanVien)) {
            return response()->json([
                'status' => false,
                'message' => 'Báº¡n cáº§n Ä‘Äƒng nháº­p Ä‘á»ƒ thá»±c hiá»‡n chá»©c nÄƒng nĂ y!'
            ], 401);
        }

        if ((int) $user->is_master !== 1) {
            $check = PhanQuyen::where('id_chuc_vu', $user->id_chuc_vu)
                ->where('id_chuc_nang', 12)
                ->first();

            if (!$check) {
                return response()->json([
                    'status' => 0,
                    'message' => 'Báº¡n khĂ´ng cĂ³ quyá»n thá»±c hiá»‡n chá»©c nÄƒng nĂ y!'
                ], 403);
            }
        }

        $result = $this->capNhatThanhToanAnToan((int) $id);

        return response()->json($result['body'], $result['http']);

        if (!$donHang) {
            return response()->json([
                'status' => false,
                'message' => 'Không tìm thấy đơn hàng!'
            ]);
        }

        if ($this->donHangDaQuaHanThanhToan($donHang)) {
            $this->huyVeTheoDonHang($donHang->id);

            return response()->json([
                'status' => false,
                'message' => 'Don hang da qua 30 phut giu ve nen da bi huy!'
            ]);
        }

        $donHang->refresh();
        if ($donHang->daHuy()) {
            return response()->json([
                'status' => false,
                'message' => 'Don hang da bi huy nen khong the cap nhat thanh toan!'
            ], 403);
        }

        OrderPaymentService::markPaid($donHang);

        return response()->json([
            'status' => true,
            'message' => 'Đã cập nhật thanh toán!'
        ]);
    }

    public function huyDonHang($id)
    {
        $user = Auth::guard('sanctum')->user();
        if (!$user || !($user instanceof \App\Models\NhanVien)) {
            return response()->json([
                'status' => false,
                'message' => 'Ban can dang nhap admin de thuc hien chuc nang nay!',
            ], 401);
        }

        if ((int) $user->is_master !== 1) {
            $check = PhanQuyen::where('id_chuc_vu', $user->id_chuc_vu)
                ->where('id_chuc_nang', 12)
                ->first();

            if (!$check) {
                return response()->json([
                    'status' => 0,
                    'message' => 'Ban khong co quyen thuc hien chuc nang nay!',
                ], 403);
            }
        }

        $donHang = DonHang::find($id);
        if (!$donHang) {
            return response()->json([
                'status' => false,
                'message' => 'Khong tim thay don hang!',
            ], 404);
        }

        if ($donHang->daThanhToan()) {
            return response()->json([
                'status' => false,
                'message' => 'Don hang da thanh toan khong the huy truc tiep. Vui long xu ly hoan tien/huy ve.',
            ], 409);
        }

        $releasedTickets = $this->huyVeTheoDonHang($donHang->id, 'Admin huy don hang.');

        return response()->json([
            'status' => true,
            'message' => 'Da huy don hang va mo lai ghe chua thanh toan.',
            'released_tickets' => $releasedTickets,
        ]);
    }

    private function capNhatThanhToanAnToan(int $id): array
    {
        return DB::transaction(function () use ($id) {
            $donHang = DonHang::whereKey($id)->lockForUpdate()->first();

            if (!$donHang) {
                return [
                    'http' => 404,
                    'body' => [
                        'status' => false,
                        'message' => 'Khong tim thay don hang!',
                    ],
                ];
            }

            if ($this->donHangDaQuaHanThanhToan($donHang)) {
                $this->huyVeTheoDonHang($donHang->id);

                return [
                    'http' => 409,
                    'body' => [
                        'status' => false,
                        'message' => 'Don hang da qua 30 phut giu ve nen da bi huy!',
                    ],
                ];
            }

            $donHang->refresh();
            if ($donHang->daHuy()) {
                return [
                    'http' => 403,
                    'body' => [
                        'status' => false,
                        'message' => 'Don hang da bi huy nen khong the cap nhat thanh toan!',
                    ],
                ];
            }

            OrderPaymentService::markPaid($donHang);

            return [
                'http' => 200,
                'body' => [
                    'status' => true,
                    'message' => 'Da cap nhat thanh toan!',
                ],
            ];
        });
    }

    private function apDungBoLocNgayDat($query, Request $request): void
    {
        if ($request->filled('begin')) {
            $query->whereDate('don_hangs.ngay_dat', '>=', $request->begin);
        }

        if ($request->filled('end')) {
            $query->whereDate('don_hangs.ngay_dat', '<=', $request->end);
        }
    }

    public function capNhatDonQuaHanThanhToan(): int
    {
        $cutoff = Carbon::now(self::APP_TIMEZONE)->subMinutes(DonHang::PAYMENT_HOLD_MINUTES);

        $candidateOrdersQuery = DonHang::query()
            ->where('don_hangs.is_thanh_toan', DonHang::CHUA_THANH_TOAN)
            ->where(function ($query) use ($cutoff) {
                $query->where('don_hangs.ngay_dat', '<=', $cutoff)
                    ->orWhere('don_hangs.created_at', '<=', $cutoff);
            });

        if (DonHang::hasColumn('trang_thai')) {
            $candidateOrdersQuery->where('don_hangs.trang_thai', '!=', DonHang::TRANG_THAI_DA_HUY);
        }

        $candidateOrders = $candidateOrdersQuery->get();

        $expiredOrderIds = $candidateOrders
            ->filter(fn ($donHang) => $this->donHangDaQuaHanThanhToan($donHang))
            ->pluck('id')
            ->unique()
            ->values();

        if ($expiredOrderIds->isEmpty()) {
            return 0;
        }

        return $this->huyVeTheoDonHang($expiredOrderIds->all());
    }

    private function donHangDaQuaHanThanhToan(DonHang $donHang): bool
    {
        if ($donHang->daHuy() || $donHang->daThanhToan()) {
            return false;
        }

        return $donHang->soGiayConLaiThanhToan() <= 0;
    }

    private function giaoDichNamTrongHanThanhToan(DonHang $donHang, ?string $transactionDate): bool
    {
        if ($donHang->daThanhToan()) {
            return true;
        }

        if ($transactionDate === null || !preg_match('/\A\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}:\d{2}/', $transactionDate)) {
            return false;
        }

        try {
            $paidAt = Carbon::parse($transactionDate, self::APP_TIMEZONE)->timezone(self::APP_TIMEZONE);
            $holdStartedAt = $donHang->thoiDiemBatDauGiuVe();

            return $paidAt->betweenIncluded($holdStartedAt, $holdStartedAt->copy()->addMinutes(DonHang::PAYMENT_HOLD_MINUTES));
        } catch (\Exception) {
            return false;
        }
    }

    private function thoiDiemBatDauGiuVe(DonHang $donHang): Carbon
    {
        return $donHang->thoiDiemBatDauGiuVe();
    }

    private function huyVeTheoDonHang($orderIds, ?string $reason = null): int
    {
        $ids = collect(is_array($orderIds) ? $orderIds : [$orderIds])
            ->filter()
            ->unique()
            ->values()
            ->all();

        if (empty($ids)) {
            return 0;
        }

        return DB::transaction(function () use ($ids, $reason) {
            $releasedTickets = 0;
            $orders = DonHang::whereIn('id', $ids)->lockForUpdate()->get();

            foreach ($orders as $donHang) {
                if ($donHang->daThanhToan()) {
                    continue;
                }

                $ticketSnapshot = DonHang::hasColumn('du_lieu_ve_huy')
                    ? ($donHang->du_lieu_ve_huy ?: $this->taoSnapshotVeHuy($donHang->id))
                    : [];

                if (!$donHang->daHuy()) {
                    if (DonHang::hasColumn('trang_thai')) {
                        $donHang->trang_thai = DonHang::TRANG_THAI_DA_HUY;
                    }

                    if (DonHang::hasColumn('ly_do_huy')) {
                        $donHang->ly_do_huy = $reason ?: 'Don hang bi huy vi chua thanh toan trong 30 phut.';
                    }

                    if (DonHang::hasColumn('huy_luc')) {
                        $donHang->huy_luc = Carbon::now(self::APP_TIMEZONE);
                    }

                    if (DonHang::hasColumn('du_lieu_ve_huy')) {
                        $donHang->du_lieu_ve_huy = $ticketSnapshot;
                    }

                    if ($donHang->isDirty()) {
                        $donHang->save();
                    }

                    if (!empty($donHang->id_voucher) && Schema::hasColumn('vouchers', 'so_lan_da_dung')) {
                        Voucher::where('id', $donHang->id_voucher)
                            ->where('so_lan_da_dung', '>', 0)
                            ->decrement('so_lan_da_dung');
                    }
                }

                $releasedTickets += Ve::where('id_don_hang', $donHang->id)
                    ->where('tinh_trang', '!=', Ve::DA_THANH_TOAN)
                    ->update([
                        'id_don_hang' => 0,
                        'tinh_trang' => Ve::CHUA_THANH_TOAN,
                        'is_check_in' => 0,
                    ]);
            }

            return $releasedTickets;
        });
    }

    private function capNhatDonQuaGioChieu(): int
    {
        $now = Carbon::now('Asia/Ho_Chi_Minh')->format('Y-m-d H:i:s');

        $expiredOrderIds = DonHang::join('ves', 'ves.id_don_hang', 'don_hangs.id')
            ->join('suat_chieus', 'suat_chieus.id', 'ves.id_suat_chieu')
            ->where('don_hangs.is_thanh_toan', DonHang::CHUA_THANH_TOAN)
            ->whereRaw('TIMESTAMP(suat_chieus.ngay_chieu, suat_chieus.thoi_gian_bat_dau) <= ?', [$now]);

        if (DonHang::hasColumn('trang_thai')) {
            $expiredOrderIds->where('don_hangs.trang_thai', '!=', DonHang::TRANG_THAI_DA_HUY);
        }

        $expiredOrderIds = $expiredOrderIds
            ->pluck('don_hangs.id')
            ->unique()
            ->values();

        if ($expiredOrderIds->isEmpty()) {
            return 0;
        }

        return $this->huyVeTheoDonHang(
            $expiredOrderIds->all(),
            'Don hang bi huy vi da qua gio chieu.'
        );
    }

    private function donHangDaQuaGioChieu(int $idDonHang): bool
    {
        $now = Carbon::now('Asia/Ho_Chi_Minh')->format('Y-m-d H:i:s');

        return Ve::join('suat_chieus', 'suat_chieus.id', 'ves.id_suat_chieu')
            ->where('ves.id_don_hang', $idDonHang)
            ->whereRaw('TIMESTAMP(suat_chieus.ngay_chieu, suat_chieus.thoi_gian_bat_dau) <= ?', [$now])
            ->exists();
    }

    private function layVeTheoDonHang(DonHang $donHang)
    {
        if ($donHang->daHuy()) {
            return $this->laySnapshotVeHuy($donHang);
        }

        return $this->queryVeTheoDonHang($donHang->id)
            ->orderBy('ves.ten_ghe')
            ->get();
    }

    private function laySnapshotVeHuy(DonHang $donHang)
    {
        if (!DonHang::hasColumn('du_lieu_ve_huy')) {
            return collect();
        }

        return collect($donHang->du_lieu_ve_huy ?: [])
            ->map(fn ($ve) => (object) $ve)
            ->values();
    }

    private function taoSnapshotVeHuy(int $idDonHang): array
    {
        return $this->queryVeTheoDonHang($idDonHang)
            ->orderBy('ves.ten_ghe')
            ->get()
            ->map(function ($ve) {
                return [
                    'id' => $ve->id,
                    'ma_ve' => $ve->ma_ve,
                    'ten_ghe' => $ve->ten_ghe,
                    'gia_ve' => $ve->gia_ve,
                    'tinh_trang' => Ve::DA_HUY,
                    'id_suat_chieu' => $ve->id_suat_chieu,
                    'ngay_chieu' => $ve->ngay_chieu,
                    'thoi_gian_bat_dau' => $ve->thoi_gian_bat_dau,
                    'thoi_gian_ket_thuc' => $ve->thoi_gian_ket_thuc,
                    'ten_phim' => $ve->ten_phim,
                    'the_loai' => $ve->the_loai,
                    'thoi_luong' => $ve->thoi_luong,
                    'hinh_anh' => $ve->hinh_anh,
                    'ten_phong' => $ve->ten_phong,
                ];
            })
            ->values()
            ->all();
    }

    private function queryVeTheoDonHang(int $idDonHang)
    {
        return Ve::where('ves.id_don_hang', $idDonHang)
            ->join('suat_chieus', 'suat_chieus.id', 'ves.id_suat_chieu')
            ->join('phims', 'phims.id', 'suat_chieus.id_phim')
            ->join('phong_chieus', 'phong_chieus.id', 'suat_chieus.id_phong_chieu')
            ->select(
                'ves.id',
                'ves.ma_ve',
                'ves.ten_ghe',
                'ves.gia_ve',
                'ves.tinh_trang',
                'ves.id_suat_chieu',
                'suat_chieus.ngay_chieu',
                'suat_chieus.thoi_gian_bat_dau',
                'suat_chieus.thoi_gian_ket_thuc',
                'phims.ten_phim',
                'phims.the_loai',
                'phims.thoi_luong',
                'phims.hinh_anh',
                'phong_chieus.ten_phong'
            );
    }

    private function xoaDonHuySauThoiGianGiu(): int
    {
        return 0;
    }

    private function layDanhSachVeHuy(Request $request)
    {
        if (!DonHang::hasColumn('trang_thai') || !DonHang::hasColumn('du_lieu_ve_huy')) {
            return collect();
        }

        $query = DonHang::join('khach_hangs', 'khach_hangs.id', 'don_hangs.id_khach_hang')
            ->where('don_hangs.trang_thai', DonHang::TRANG_THAI_DA_HUY)
            ->select('don_hangs.*', 'khach_hangs.ho_va_ten as ten_khach_hang');

        $this->apDungBoLocNgayDat($query, $request);

        if (DonHang::hasColumn('huy_luc')) {
            $query->orderByDesc('don_hangs.huy_luc');
        }

        return $query
            ->orderByDesc('don_hangs.ngay_dat')
            ->get()
            ->flatMap(function ($donHang) {
                return $this->laySnapshotVeHuy($donHang)->map(function ($ve) use ($donHang) {
                    return [
                        'id' => $ve->id ?? null,
                        'ma_ve' => $ve->ma_ve ?? null,
                        'gia_ve' => $ve->gia_ve ?? 0,
                        'ten_ghe' => $ve->ten_ghe ?? null,
                        'tinh_trang' => Ve::DA_HUY,
                        'ma_don_hang' => $donHang->ma_don_hang,
                        'ngay_dat' => $donHang->ngay_dat,
                        'ten_khach_hang' => $donHang->ten_khach_hang,
                        'ten_phim' => $ve->ten_phim ?? null,
                        'ten_phong' => $ve->ten_phong ?? null,
                        'ngay_chieu' => $ve->ngay_chieu ?? null,
                        'thoi_gian_bat_dau' => $ve->thoi_gian_bat_dau ?? null,
                        'thoi_gian_chieu' => trim(($ve->ngay_chieu ?? '') . ' ' . ($ve->thoi_gian_bat_dau ?? '')),
                    ];
                });
            })
            ->values();
    }
}
