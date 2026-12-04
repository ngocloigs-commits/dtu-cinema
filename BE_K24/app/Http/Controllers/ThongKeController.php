<?php

namespace App\Http\Controllers;

use App\Models\KhachHang;
use App\Models\PhanQuyen;
use App\Models\Phim;
use App\Models\PhongChieu;
use App\Models\SuatChieu;
use Illuminate\Http\Request;
use App\Models\DonHang;
use App\Models\ChiTietDichVu;
use App\Models\Ve;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ThongKeController extends Controller
{
    public function dashboard()
    {
        $user = Auth::guard('sanctum')->user();
        if (!$user) {
            return response()->json([
                'status' => false,
                'message' => 'Bạn cần đăng nhập để xem dashboard!'
            ], 401);
        }

        if (($user->is_master ?? 0) != 1) {
            $check = PhanQuyen::where('id_chuc_vu', $user->id_chuc_vu)
                ->where('id_chuc_nang', 7)
                ->first();

            if (!$check) {
                return response()->json([
                    'status' => 0,
                    'message' => 'Bạn không có quyền thực hiện chức năng này!'
                ]);
            }
        }

        $now = Carbon::now('Asia/Ho_Chi_Minh');
        $today = $now->toDateString();
        $weekStart = $now->copy()->startOfWeek(Carbon::MONDAY);
        $weekEnd = $now->copy()->endOfWeek(Carbon::SUNDAY);
        $previousWeekStart = $weekStart->copy()->subWeek();
        $previousWeekEnd = $weekEnd->copy()->subWeek();
        $monthStart = $now->copy()->startOfMonth()->toDateString();

        $totalRevenue = $this->soldItemsRevenue();
        $paidTicketsSoldToday = Ve::join('don_hangs', 'don_hangs.id', 'ves.id_don_hang')
            ->where('don_hangs.is_thanh_toan', DonHang::DA_THANH_TOAN)
            ->where('ves.tinh_trang', Ve::DA_THANH_TOAN)
            ->whereDate('don_hangs.ngay_dat', $today);
        $paidTicketsForTodayShows = Ve::join('don_hangs', 'don_hangs.id', 'ves.id_don_hang')
            ->join('suat_chieus', 'suat_chieus.id', 'ves.id_suat_chieu')
            ->where('don_hangs.is_thanh_toan', DonHang::DA_THANH_TOAN)
            ->where('ves.tinh_trang', Ve::DA_THANH_TOAN)
            ->whereDate('suat_chieus.ngay_chieu', $today);

        $todayRevenue = $this->soldItemsRevenue($today, $today);
        $weekRevenue = $this->soldItemsRevenue($weekStart->toDateString(), $weekEnd->toDateString());
        $previousWeekRevenue = $this->soldItemsRevenue($previousWeekStart->toDateString(), $previousWeekEnd->toDateString());

        $weekGrowth = $previousWeekRevenue > 0
            ? round((($weekRevenue - $previousWeekRevenue) / $previousWeekRevenue) * 100, 1)
            : ($weekRevenue > 0 ? 100 : 0);

        $todayTickets = (int) (clone $paidTicketsSoldToday)->count('ves.id');
        $monthTickets = (int) Ve::join('don_hangs', 'don_hangs.id', 'ves.id_don_hang')
            ->where('don_hangs.is_thanh_toan', DonHang::DA_THANH_TOAN)
            ->where('ves.tinh_trang', Ve::DA_THANH_TOAN)
            ->whereDate('don_hangs.ngay_dat', '>=', $monthStart)
            ->count('ves.id');
        $todayCheckIns = (int) (clone $paidTicketsForTodayShows)
            ->where('ves.is_check_in', 1)
            ->count('ves.id');

        $totalMovies = (int) Phim::count();
        $newMoviesThisWeek = (int) Phim::whereDate('created_at', '>=', $weekStart->toDateString())
            ->whereDate('created_at', '<=', $weekEnd->toDateString())
            ->count();
        $showingMovies = (int) Phim::where('tinh_trang', Phim::DANG_CHIEU)->count();
        $totalRooms = (int) PhongChieu::count();
        $activeRooms = (int) PhongChieu::where('tinh_trang', 1)->count();
        $weekendShows = SuatChieu::whereDate('ngay_chieu', '>=', $weekStart->toDateString())
            ->whereDate('ngay_chieu', '<=', $weekEnd->toDateString())
            ->get(['ngay_chieu'])
            ->filter(fn ($show) => Carbon::parse($show->ngay_chieu)->isWeekend())
            ->count();

        $revenueByDate = $this->soldItemsRevenueByDate($now->copy()->subDays(6)->toDateString(), $today);

        $revenueWeek = collect(range(6, 0))->map(function ($daysAgo) use ($now, $revenueByDate) {
            $date = $now->copy()->subDays($daysAgo)->toDateString();

            return [
                'date' => $date,
                'revenue' => (int) ($revenueByDate[$date] ?? 0),
            ];
        })->values();

        $recentOrders = DonHang::join('khach_hangs', 'khach_hangs.id', 'don_hangs.id_khach_hang')
            ->select('don_hangs.*', 'khach_hangs.ho_va_ten as ten_khach_hang')
            ->orderByDesc('don_hangs.ngay_dat')
            ->orderByDesc('don_hangs.id')
            ->limit(3)
            ->get()
            ->map(function ($order) {
                $tickets = Ve::where('ves.id_don_hang', $order->id)
                    ->join('suat_chieus', 'suat_chieus.id', 'ves.id_suat_chieu')
                    ->join('phims', 'phims.id', 'suat_chieus.id_phim')
                    ->select('ves.id', 'phims.ten_phim')
                    ->get();

                return [
                    'id' => $order->id,
                    'name' => $order->ten_khach_hang,
                    'movie' => $tickets->pluck('ten_phim')->unique()->implode(', ') ?: 'Chưa có vé',
                    'ticket_count' => $tickets->count(),
                    'price' => (int) $order->tien_thuc_nhan,
                    'time' => $order->ngay_dat,
                    'is_paid' => (int) $order->is_thanh_toan,
                ];
            });

        $popularMovies = Ve::join('don_hangs', 'don_hangs.id', 'ves.id_don_hang')
            ->join('suat_chieus', 'suat_chieus.id', 'ves.id_suat_chieu')
            ->join('phims', 'phims.id', 'suat_chieus.id_phim')
            ->where('don_hangs.is_thanh_toan', DonHang::DA_THANH_TOAN)
            ->where('ves.tinh_trang', Ve::DA_THANH_TOAN)
            ->whereDate('don_hangs.ngay_dat', '>=', $monthStart)
            ->select(
                'phims.id',
                'phims.ten_phim',
                'phims.the_loai',
                DB::raw('COUNT(ves.id) as so_ve')
            )
            ->groupBy('phims.id', 'phims.ten_phim', 'phims.the_loai')
            ->orderByDesc('so_ve')
            ->limit(5)
            ->get()
            ->values()
            ->map(function ($movie, $index) {
                return [
                    'rank' => $index + 1,
                    'name' => $movie->ten_phim,
                    'genre' => $movie->the_loai ?: 'Chưa cập nhật',
                    'tickets' => (int) $movie->so_ve,
                ];
            });

        return response()->json([
            'status' => true,
            'data' => [
                'summary' => [
                    'today_tickets' => $todayTickets,
                    'today_revenue' => $todayRevenue,
                    'week_revenue' => $weekRevenue,
                    'week_growth' => $weekGrowth,
                    'total_revenue' => $totalRevenue,
                    'total_movies' => $totalMovies,
                    'new_movies_this_week' => $newMoviesThisWeek,
                    'month_tickets' => $monthTickets,
                    'showing_movies' => $showingMovies,
                    'active_rooms' => $activeRooms,
                    'total_rooms' => $totalRooms,
                    'today_checkins' => $todayCheckIns,
                    'weekend_shows' => $weekendShows,
                ],
                'revenue_week' => $revenueWeek,
                'recent_bookings' => $recentOrders,
                'popular_movies' => $popularMovies,
            ],
        ]);
    }

    public function thongKeVanHanhSau(Request $request)
    {
        $this->validateReportDates($request);
        $permission = $this->ensureThongKePermission();
        if ($permission !== true) {
            return $permission;
        }

        $now = Carbon::now('Asia/Ho_Chi_Minh');
        $begin = $request->input('begin') ?: $now->copy()->subDays(30)->toDateString();
        $end = $request->input('end') ?: $now->toDateString();

        $capacityByRoom = DB::table('ghes')
            ->select('id_phong_chieu', DB::raw('COUNT(*) as tong_ghe'))
            ->groupBy('id_phong_chieu');

        $paidByShow = DB::table('ves')
            ->join('don_hangs', 'don_hangs.id', '=', 'ves.id_don_hang')
            ->where('don_hangs.is_thanh_toan', DonHang::DA_THANH_TOAN)
            ->where('ves.tinh_trang', Ve::DA_THANH_TOAN)
            ->select(
                'ves.id_suat_chieu',
                DB::raw('COUNT(ves.id) as ghe_da_ban'),
                DB::raw('SUM(ves.gia_ve) as doanh_thu_ve')
            )
            ->groupBy('ves.id_suat_chieu');

        $occupancyByShow = SuatChieu::query()
            ->join('phims', 'phims.id', '=', 'suat_chieus.id_phim')
            ->join('phong_chieus', 'phong_chieus.id', '=', 'suat_chieus.id_phong_chieu')
            ->leftJoinSub($capacityByRoom, 'capacity', function ($join) {
                $join->on('capacity.id_phong_chieu', '=', 'suat_chieus.id_phong_chieu');
            })
            ->leftJoinSub($paidByShow, 'paid', function ($join) {
                $join->on('paid.id_suat_chieu', '=', 'suat_chieus.id');
            })
            ->whereDate('suat_chieus.ngay_chieu', '>=', $begin)
            ->whereDate('suat_chieus.ngay_chieu', '<=', $end)
            ->select(
                'suat_chieus.id',
                'suat_chieus.ngay_chieu',
                'suat_chieus.thoi_gian_bat_dau',
                'phims.ten_phim',
                'phong_chieus.ten_phong',
                DB::raw('COALESCE(capacity.tong_ghe, 0) as tong_ghe'),
                DB::raw('COALESCE(paid.ghe_da_ban, 0) as ghe_da_ban'),
                DB::raw('COALESCE(paid.doanh_thu_ve, 0) as doanh_thu_ve')
            )
            ->orderBy('suat_chieus.ngay_chieu')
            ->orderBy('suat_chieus.thoi_gian_bat_dau')
            ->get()
            ->map(function ($item) {
                $tongGhe = (int) $item->tong_ghe;
                $gheDaBan = (int) $item->ghe_da_ban;

                return [
                    'id_suat_chieu' => (int) $item->id,
                    'ngay_chieu' => $item->ngay_chieu,
                    'thoi_gian_bat_dau' => $item->thoi_gian_bat_dau,
                    'ten_phim' => $item->ten_phim,
                    'ten_phong' => $item->ten_phong,
                    'tong_ghe' => $tongGhe,
                    'ghe_da_ban' => $gheDaBan,
                    'ghe_trong' => max($tongGhe - $gheDaBan, 0),
                    'ty_le_lap_day' => $tongGhe > 0 ? round($gheDaBan / $tongGhe * 100, 2) : 0,
                    'doanh_thu_ve' => (int) $item->doanh_thu_ve,
                ];
            })
            ->values();

        $occupancyByRoom = $occupancyByShow
            ->groupBy('ten_phong')
            ->map(function ($items, $roomName) {
                $tongGhe = $items->sum('tong_ghe');
                $gheDaBan = $items->sum('ghe_da_ban');

                return [
                    'ten_phong' => $roomName,
                    'so_suat' => $items->count(),
                    'tong_ghe' => $tongGhe,
                    'ghe_da_ban' => $gheDaBan,
                    'ty_le_lap_day' => $tongGhe > 0 ? round($gheDaBan / $tongGhe * 100, 2) : 0,
                    'doanh_thu_ve' => $items->sum('doanh_thu_ve'),
                ];
            })
            ->sortByDesc('ty_le_lap_day')
            ->values();

        $occupancyByMovie = $occupancyByShow
            ->groupBy('ten_phim')
            ->map(function ($items, $movieName) {
                $tongGhe = $items->sum('tong_ghe');
                $gheDaBan = $items->sum('ghe_da_ban');

                return [
                    'ten_phim' => $movieName,
                    'so_suat' => $items->count(),
                    'tong_ghe' => $tongGhe,
                    'ghe_da_ban' => $gheDaBan,
                    'ty_le_lap_day' => $tongGhe > 0 ? round($gheDaBan / $tongGhe * 100, 2) : 0,
                    'doanh_thu_ve' => $items->sum('doanh_thu_ve'),
                ];
            })
            ->sortByDesc('doanh_thu_ve')
            ->values();

        $revenueByMovie = Ve::query()
            ->join('don_hangs', 'don_hangs.id', '=', 'ves.id_don_hang')
            ->join('suat_chieus', 'suat_chieus.id', '=', 'ves.id_suat_chieu')
            ->join('phims', 'phims.id', '=', 'suat_chieus.id_phim')
            ->where('don_hangs.is_thanh_toan', DonHang::DA_THANH_TOAN)
            ->where('ves.tinh_trang', Ve::DA_THANH_TOAN)
            ->whereDate('suat_chieus.ngay_chieu', '>=', $begin)
            ->whereDate('suat_chieus.ngay_chieu', '<=', $end)
            ->select(
                'phims.id',
                'phims.ten_phim',
                DB::raw('COUNT(ves.id) as so_ve'),
                DB::raw('COUNT(DISTINCT don_hangs.id) as so_don'),
                DB::raw('SUM(ves.gia_ve) as doanh_thu_ve')
            )
            ->groupBy('phims.id', 'phims.ten_phim')
            ->orderByDesc('doanh_thu_ve')
            ->get()
            ->map(fn ($item) => [
                'id_phim' => (int) $item->id,
                'ten_phim' => $item->ten_phim,
                'so_ve' => (int) $item->so_ve,
                'so_don' => (int) $item->so_don,
                'doanh_thu_ve' => (int) $item->doanh_thu_ve,
            ]);

        $voucherEffectiveness = DonHang::query()
            ->join('vouchers', 'vouchers.id', '=', 'don_hangs.id_voucher')
            ->where('don_hangs.is_thanh_toan', DonHang::DA_THANH_TOAN)
            ->whereDate('don_hangs.ngay_dat', '>=', $begin)
            ->whereDate('don_hangs.ngay_dat', '<=', $end)
            ->select(
                'vouchers.id',
                'vouchers.ma_code',
                DB::raw('COUNT(don_hangs.id) as so_don'),
                DB::raw('SUM(don_hangs.giam_gia) as tong_giam_gia'),
                DB::raw('SUM(don_hangs.tien_thuc_nhan) as doanh_thu_sau_giam')
            )
            ->groupBy('vouchers.id', 'vouchers.ma_code')
            ->orderByDesc('so_don')
            ->get()
            ->map(function ($item) {
                $discount = (int) $item->tong_giam_gia;
                $revenue = (int) $item->doanh_thu_sau_giam;

                return [
                    'id_voucher' => (int) $item->id,
                    'ma_code' => $item->ma_code,
                    'so_don' => (int) $item->so_don,
                    'tong_giam_gia' => $discount,
                    'doanh_thu_sau_giam' => $revenue,
                    'doanh_thu_tren_giam_gia' => $discount > 0 ? round($revenue / $discount, 2) : 0,
                ];
            });

        $topCustomers = DonHang::query()
            ->join('khach_hangs', 'khach_hangs.id', '=', 'don_hangs.id_khach_hang')
            ->where('don_hangs.is_thanh_toan', DonHang::DA_THANH_TOAN)
            ->whereDate('don_hangs.ngay_dat', '>=', $begin)
            ->whereDate('don_hangs.ngay_dat', '<=', $end)
            ->select(
                'khach_hangs.id',
                'khach_hangs.ho_va_ten',
                'khach_hangs.email',
                DB::raw('COUNT(don_hangs.id) as so_don'),
                DB::raw('SUM(don_hangs.tien_thuc_nhan) as tong_chi_tieu'),
                DB::raw('MAX(don_hangs.ngay_dat) as lan_mua_cuoi')
            )
            ->groupBy('khach_hangs.id', 'khach_hangs.ho_va_ten', 'khach_hangs.email')
            ->orderByDesc('tong_chi_tieu')
            ->limit(20)
            ->get()
            ->map(fn ($item) => [
                'id_khach_hang' => (int) $item->id,
                'ho_va_ten' => $item->ho_va_ten,
                'email' => $item->email,
                'so_don' => (int) $item->so_don,
                'tong_chi_tieu' => (int) $item->tong_chi_tieu,
                'lan_mua_cuoi' => $item->lan_mua_cuoi,
            ]);

        $totalCapacity = $occupancyByShow->sum('tong_ghe');
        $totalSold = $occupancyByShow->sum('ghe_da_ban');

        return response()->json([
            'status' => true,
            'data' => [
                'filters' => [
                    'begin' => $begin,
                    'end' => $end,
                ],
                'summary' => [
                    'so_suat' => $occupancyByShow->count(),
                    'tong_ghe' => $totalCapacity,
                    'ghe_da_ban' => $totalSold,
                    'ty_le_lap_day' => $totalCapacity > 0 ? round($totalSold / $totalCapacity * 100, 2) : 0,
                    'doanh_thu_ve' => $revenueByMovie->sum('doanh_thu_ve'),
                    'tong_giam_gia_voucher' => $voucherEffectiveness->sum('tong_giam_gia'),
                    'so_khach_mua' => $topCustomers->count(),
                ],
                'occupancy_by_show' => $occupancyByShow,
                'occupancy_by_room' => $occupancyByRoom,
                'occupancy_by_movie' => $occupancyByMovie,
                'revenue_by_movie' => $revenueByMovie,
                'voucher_effectiveness' => $voucherEffectiveness,
                'top_customers' => $topCustomers,
            ],
        ]);
    }

    /**
     * @OA\Post(
     *     path="/admin/thong-ke/khach-hang-dang-ky",
     *     tags={"Thống kê"},
     *     summary="Thống kê khách hàng đăng ký theo ngày",
     *     description="Trả về số lượng khách hàng đăng ký mới giữa hai mốc thời gian",
     *     security={{"adminBearerAuth": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"begin","end"},
     *             @OA\Property(property="begin", type="string", format="date", example="2024-10-18"),
     *             @OA\Property(property="end", type="string", format="date", example="2025-11-17")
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
     *                     @OA\Property(property="ngay_dang_ky", type="string", format="date", example="2025-10-25"),
     *                     @OA\Property(property="so_khach_hang_moi", type="integer", example=12)
     *                 )
     *             ),
     *             @OA\Property(property="labels", type="array", @OA\Items(type="string", format="date")),
     *             @OA\Property(
     *                 property="datasets",
     *                 type="array",
     *                 @OA\Items(
     *                     @OA\Property(property="label", type="string", example="Biểu đồ Khách Hàng Mới"),
     *                     @OA\Property(property="data", type="array", @OA\Items(type="integer")),
     *                     @OA\Property(property="backgroundColor", type="array", @OA\Items(type="string", example="#FFAA00"))
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(response=401, description="Chưa đăng nhập hoặc token không hợp lệ"),
     *     @OA\Response(response=403, description="Không có quyền thực hiện chức năng này")
     * )
     */
    public function thongKeKHMoi(Request $request)
    {
        $this->validateReportDates($request);
        $id_chuc_nang = 7;
        $id_chuc_vu   = Auth::guard('sanctum')->user()->id_chuc_vu;
        $check        = PhanQuyen::where('id_chuc_vu', $id_chuc_vu)->where('id_chuc_nang', $id_chuc_nang)->first();
        if (!$check) {
            return response()->json([
                'status'    =>  0,
                'message'   =>  'Bạn không có quyền thực hiện chức năng này!'
            ]);
        }
        $data = KhachHang::whereDate(DB::raw('DATE(created_at)'), '>=', $request->begin)
            ->whereDate(DB::raw('DATE(created_at)'), '<=', $request->end)
            ->select(DB::raw('DATE(created_at) as ngay_dang_ky'), DB::raw('COUNT(id) as so_khach_hang_moi'))
            ->groupBy('ngay_dang_ky')
            ->orderBy('ngay_dang_ky')
            ->get();
        $colors = [];
        foreach ($data->pluck('ngay_dang_ky') as $v) {
            $colors[] = sprintf("#%06X", mt_rand(0, 0xFFFFFF)); // random hex color
        }
        return response()->json([
            'status' => true,
            'data'   =>  $data,
            'labels' => $data->pluck('ngay_dang_ky'),
            'datasets' => [[
                'label' => 'Biểu đồ Khách Hàng Mới',
                'data' => $data->pluck('so_khach_hang_moi'),
                'backgroundColor' => $colors,
            ]]
        ]);
    }
    /**
     * @OA\Post(
     *     path="/admin/thong-ke/suat-chieu",
     *     tags={"Thống kê"},
     *     summary="Thống kê số suất chiếu theo ngày",
     *     description="Đếm số suất chiếu trong khoảng thời gian được chọn",
     *     security={{"adminBearerAuth": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"begin","end"},
     *             @OA\Property(property="begin", type="string", format="date", example="2024-10-18"),
     *             @OA\Property(property="end", type="string", format="date", example="2025-11-17")
     *         )
     *     ),
     *     @OA\Response(response=200, description="Thành công"),
     *     @OA\Response(response=401, description="Chưa đăng nhập"),
     *     @OA\Response(response=403, description="Không có quyền")
     * )
     */
    public function thongKeSuatChieu(Request $request)
    {
        $this->validateReportDates($request);
        $id_chuc_nang = 7;
        $id_chuc_vu   = Auth::guard('sanctum')->user()->id_chuc_vu;
        $check        = PhanQuyen::where('id_chuc_vu', $id_chuc_vu)->where('id_chuc_nang', $id_chuc_nang)->first();
        if (!$check) {
            return response()->json([
                'status'    =>  0,
                'message'   =>  'Bạn không có quyền thực hiện chức năng này!'
            ]);
        }
        $data = SuatChieu::whereDate('suat_chieus.ngay_chieu', '>=', $request->begin)
            ->whereDate('suat_chieus.ngay_chieu', '<=', $request->end)
            ->select('suat_chieus.ngay_chieu as ngay_chieu', DB::raw('COUNT(suat_chieus.id) as so_luong_suat_chieu'))
            ->groupBy('ngay_chieu')
            ->orderBy('ngay_chieu')
            ->get();

        $colors = [];
        foreach ($data->pluck('ngay_chieu') as $v) {
            $colors[] = sprintf("#%06X", mt_rand(0, 0xFFFFFF)); // random hex color
        }

        return response()->json([
            'status' => true,
            'data'   => $data,
            'labels' => $data->pluck('ngay_chieu'),
            'datasets' => [[
                'label' => 'Biểu đồ Suất Chiếu',
                'data' => $data->pluck('so_luong_suat_chieu'),
                'backgroundColor' => $colors,
            ]]
        ]);
    }
    /**
     * @OA\Post(
     *     path="/admin/thong-ke/phim-dang-chieu",
     *     tags={"Thống kê"},
     *     summary="Thống kê số phim đang chiếu",
     *     description="Đếm số phim đang chiếu mỗi ngày trong khoảng thời gian",
     *     security={{"adminBearerAuth": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"begin","end"},
     *             @OA\Property(property="begin", type="string", format="date"),
     *             @OA\Property(property="end", type="string", format="date")
     *         )
     *     ),
     *     @OA\Response(response=200, description="Thành công"),
     *     @OA\Response(response=401, description="Chưa đăng nhập"),
     *     @OA\Response(response=403, description="Không có quyền")
     * )
     */
    public function thongKePhimDangChieu(Request $request)
    {
        $this->validateReportDates($request);
        $id_chuc_nang = 7;
        $id_chuc_vu   = Auth::guard('sanctum')->user()->id_chuc_vu;
        $check        = PhanQuyen::where('id_chuc_vu', $id_chuc_vu)->where('id_chuc_nang', $id_chuc_nang)->first();
        if (!$check) {
            return response()->json([
                'status'    =>  0,
                'message'   =>  'Bạn không có quyền thực hiện chức năng này!'
            ]);
        }
        $data = SuatChieu::join('phims', 'suat_chieus.id_phim', '=', 'phims.id')
            ->whereDate('suat_chieus.ngay_chieu', '>=', $request->begin)
            ->whereDate('suat_chieus.ngay_chieu', '<=', $request->end)
            ->where('phims.tinh_trang', 2)
            ->select(
                'suat_chieus.ngay_chieu as ngay_chieu',
                DB::raw('COUNT(DISTINCT suat_chieus.id_phim) as so_luong_phim_dang_chieu')
            )
            ->groupBy('suat_chieus.ngay_chieu')
            ->orderBy('suat_chieus.ngay_chieu')
            ->get();

        $colors = [];
        foreach ($data->pluck('ngay_chieu') as $v) {
            $colors[] = sprintf("#%06X", mt_rand(0, 0xFFFFFF)); // random hex color
        }

        return response()->json([
            'status' => true,
            'data'   => $data,
            'labels' => $data->pluck('ngay_chieu'),
            'datasets' => [[
                'label' => 'Biểu đồ Phim Đang Chiếu',
                'data' => $data->pluck('so_luong_phim_dang_chieu'),
                'backgroundColor' => $colors,
            ]]
        ]);
    }
    /**
     * @OA\Post(
     *     path="/admin/thong-ke/ap-voucher",
     *     tags={"Thống kê"},
     *     summary="Thống kê số lần áp dụng voucher",
     *     description="Trả về số đơn hàng sử dụng voucher theo từng ngày",
     *     security={{"adminBearerAuth": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"begin","end"},
     *             @OA\Property(property="begin", type="string", format="date"),
     *             @OA\Property(property="end", type="string", format="date")
     *         )
     *     ),
     *     @OA\Response(response=200, description="Thành công"),
     *     @OA\Response(response=401, description="Chưa đăng nhập"),
     *     @OA\Response(response=403, description="Không có quyền")
     * )
     */
    public function thongKeApVoucher(Request $request)
    {
        $this->validateReportDates($request);
        $id_chuc_nang = 7;
        $id_chuc_vu   = Auth::guard('sanctum')->user()->id_chuc_vu;
        $check        = PhanQuyen::where('id_chuc_vu', $id_chuc_vu)->where('id_chuc_nang', $id_chuc_nang)->first();
        if (!$check) {
            return response()->json([
                'status'    =>  0,
                'message'   =>  'Bạn không có quyền thực hiện chức năng này!'
            ]);
        }
        $data = DonHang::join('vouchers', 'don_hangs.id_voucher', '=', 'vouchers.id')
            ->whereDate('don_hangs.ngay_dat', '>=', $request->begin)
            ->whereDate('don_hangs.ngay_dat', '<=', $request->end)
            ->select(
                DB::raw('DATE(don_hangs.ngay_dat) as ngay'),
                DB::raw('COUNT(don_hangs.id) as so_lan_ap_dung')
            )
            ->groupBy('ngay')
            ->orderBy('ngay')
            ->get();

        $colors = [];
        foreach ($data->pluck('ngay') as $v) {
            $colors[] = sprintf("#%06X", mt_rand(0, 0xFFFFFF)); // random hex color
        }

        return response()->json([
            'status' => true,
            'data'   => $data,
            'labels' => $data->pluck('ngay'),
            'datasets' => [[
                'label' => 'Biểu đồ Voucher Sử Dụng',
                'data' => $data->pluck('so_lan_ap_dung'),
                'backgroundColor' => $colors,
            ]]
        ]);
    }
    /**
     * @OA\Post(
     *     path="/admin/thong-ke/dich-vu",
     *     tags={"Thống kê"},
     *     summary="Thống kê dịch vụ bán ra",
     *     description="Thống kê tổng số dịch vụ bán ra và đã thanh toán theo ngày",
     *     security={{"adminBearerAuth": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"begin","end"},
     *             @OA\Property(property="begin", type="string", format="date"),
     *             @OA\Property(property="end", type="string", format="date")
     *         )
     *     ),
     *     @OA\Response(response=200, description="Thành công"),
     *     @OA\Response(response=401, description="Chưa đăng nhập"),
     *     @OA\Response(response=403, description="Không có quyền")
     * )
     */
    public function thongKeDichVu(Request $request)
    {
        $this->validateReportDates($request);
        $id_chuc_nang = 7;
        $id_chuc_vu   = Auth::guard('sanctum')->user()->id_chuc_vu;
        $check        = PhanQuyen::where('id_chuc_vu', $id_chuc_vu)->where('id_chuc_nang', $id_chuc_nang)->first();
        if (!$check) {
            return response()->json([
                'status'    =>  0,
                'message'   =>  'Bạn không có quyền thực hiện chức năng này!'
            ]);
        }
        $data = ChiTietDichVu::join('don_hangs', 'chi_tiet_dich_vus.id_don_hang', '=', 'don_hangs.id')
            ->whereDate('don_hangs.ngay_dat', '>=', $request->begin)
            ->whereDate('don_hangs.ngay_dat', '<=', $request->end)
            ->select(
                DB::raw('DATE(don_hangs.ngay_dat) as ngay'),
                DB::raw('SUM(COALESCE(chi_tiet_dich_vus.so_luong, 1)) as tong_dich_vu_ban_ra'),
                DB::raw('SUM(CASE WHEN don_hangs.is_thanh_toan = ' . DonHang::DA_THANH_TOAN . ' THEN COALESCE(chi_tiet_dich_vus.so_luong, 1) ELSE 0 END) as dich_vu_da_thanh_toan')
            )
            ->groupBy('ngay')
            ->orderBy('ngay')
            ->get();

        $colors = [];
        foreach ($data->pluck('ngay') as $v) {
            $colors[] = sprintf("#%06X", mt_rand(0, 0xFFFFFF)); // random hex color
        }

        return response()->json([
            'status' => true,
            'data'   => $data,
            'labels' => $data->pluck('ngay'),
            'datasets' => [
                [
                    'label' => 'Tổng Dịch Vụ Bán Ra',
                    'data' => $data->pluck('tong_dich_vu_ban_ra'),
                    'backgroundColor' => $colors,
                ],
                [
                    'label' => 'Dịch Vụ Đã Thanh Toán',
                    'data' => $data->pluck('dich_vu_da_thanh_toan'),
                    'backgroundColor' => $colors,
                ]
            ]
        ]);
    }
    /**
     * @OA\Post(
     *     path="/admin/thong-ke/ve-ban",
     *     tags={"Thống kê"},
     *     summary="Thống kê vé bán ra",
     *     description="Thống kê tổng số vé và số vé đã thanh toán theo ngày",
     *     security={{"adminBearerAuth": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"begin","end"},
     *             @OA\Property(property="begin", type="string", format="date"),
     *             @OA\Property(property="end", type="string", format="date")
     *         )
     *     ),
     *     @OA\Response(response=200, description="Thành công"),
     *     @OA\Response(response=401, description="Chưa đăng nhập"),
     *     @OA\Response(response=403, description="Không có quyền")
     * )
     */
    public function thongKeVeBanRa(Request $request)
    {
        $this->validateReportDates($request);
        $id_chuc_nang = 7;
        $id_chuc_vu   = Auth::guard('sanctum')->user()->id_chuc_vu;
        $check        = PhanQuyen::where('id_chuc_vu', $id_chuc_vu)->where('id_chuc_nang', $id_chuc_nang)->first();
        if (!$check) {
            return response()->json([
                'status'    =>  0,
                'message'   =>  'Bạn không có quyền thực hiện chức năng này!'
            ]);
        }
        $data = Ve::join('don_hangs', 'ves.id_don_hang', '=', 'don_hangs.id')
            ->whereDate('don_hangs.ngay_dat', '>=', $request->begin)
            ->whereDate('don_hangs.ngay_dat', '<=', $request->end)
            ->select(
                DB::raw('DATE(don_hangs.ngay_dat) as ngay'),
                DB::raw('COUNT(ves.id) as tong_so_ve'),
                DB::raw('SUM(CASE WHEN don_hangs.is_thanh_toan = ' . DonHang::DA_THANH_TOAN . ' AND ves.tinh_trang = ' . Ve::DA_THANH_TOAN . ' THEN 1 ELSE 0 END) as so_ve_da_thanh_toan')
            )
            ->groupBy('ngay')
            ->orderBy('ngay')
            ->get();

        $colors = [];
        foreach ($data->pluck('ngay') as $v) {
            $colors[] = sprintf("#%06X", mt_rand(0, 0xFFFFFF)); // random hex color
        }

        return response()->json([
            'status' => true,
            'data'   => $data,
            'labels' => $data->pluck('ngay'),
            'datasets' => [
                [
                    'label' => 'Tổng Số Vé Bán Ra',
                    'data' => $data->pluck('tong_so_ve'),
                    'backgroundColor' => $colors,
                ],
                [
                    'label' => 'Số Vé Đã Thanh Toán',
                    'data' => $data->pluck('so_ve_da_thanh_toan'),
                    'backgroundColor' => $colors,
                ]
            ]
        ]);
    }
    /**
     * @OA\Post(
     *     path="/admin/thong-ke/khach-hang-chi-tieu",
     *     tags={"Thống kê"},
     *     summary="Thống kê chi tiêu của khách hàng",
     *     description="Tổng hợp số đơn và tổng chi tiêu của từng khách hàng đã thanh toán",
     *     security={{"adminBearerAuth": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"begin","end"},
     *             @OA\Property(property="begin", type="string", format="date"),
     *             @OA\Property(property="end", type="string", format="date")
     *         )
     *     ),
     *     @OA\Response(response=200, description="Thành công"),
     *     @OA\Response(response=401, description="Chưa đăng nhập"),
     *     @OA\Response(response=403, description="Không có quyền")
     * )
     */
    public function thongKeChiTieuKhachHang(Request $request)
    {
        $this->validateReportDates($request);
        $id_chuc_nang = 7;
        $id_chuc_vu   = Auth::guard('sanctum')->user()->id_chuc_vu;
        $check        = PhanQuyen::where('id_chuc_vu', $id_chuc_vu)->where('id_chuc_nang', $id_chuc_nang)->first();
        if (!$check) {
            return response()->json([
                'status'    =>  0,
                'message'   =>  'Bạn không có quyền thực hiện chức năng này!'
            ]);
        }
        $data = DonHang::join('khach_hangs', 'don_hangs.id_khach_hang', '=', 'khach_hangs.id')
            ->whereDate('don_hangs.ngay_dat', '>=', $request->begin)
            ->whereDate('don_hangs.ngay_dat', '<=', $request->end)
            ->where('don_hangs.is_thanh_toan', 1)
            ->select(
                'khach_hangs.ho_va_ten',
                DB::raw('COUNT(don_hangs.id) as so_don_hang'),
                DB::raw('SUM(don_hangs.tien_thuc_nhan) as tong_chi_tieu')
            )
            ->groupBy('khach_hangs.ho_va_ten')
            ->orderBy('khach_hangs.ho_va_ten')
            ->get();

        $colors = [];
        foreach ($data->pluck('ho_va_ten') as $v) {
            $colors[] = sprintf("#%06X", mt_rand(0, 0xFFFFFF)); // random hex color
        }

        return response()->json([
            'status' => true,
            'data'   => $data,
            'labels' => $data->pluck('ho_va_ten'),
            'datasets' => [
                [
                    'label' => 'Tổng Chi Tiêu',
                    'data' => $data->pluck('tong_chi_tieu'),
                    'backgroundColor' => $colors,
                ]
            ]
        ]);
    }
    /**
     * @OA\Post(
     *     path="/admin/thong-ke/don-hang",
     *     tags={"Thống kê"},
     *     summary="Thống kê đơn hàng và doanh thu",
     *     description="Thống kê số đơn hàng, tổng tiền và tổng tiền thực nhận theo ngày",
     *     security={{"adminBearerAuth": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"begin","end"},
     *             @OA\Property(property="begin", type="string", format="date"),
     *             @OA\Property(property="end", type="string", format="date")
     *         )
     *     ),
     *     @OA\Response(response=200, description="Thành công"),
     *     @OA\Response(response=401, description="Chưa đăng nhập"),
     *     @OA\Response(response=403, description="Không có quyền")
     * )
     */
    public function thongKeDonHangDoanhThu(Request $request)
    {
        $this->validateReportDates($request);
        $id_chuc_nang = 7;
        $id_chuc_vu   = Auth::guard('sanctum')->user()->id_chuc_vu;
        $check        = PhanQuyen::where('id_chuc_vu', $id_chuc_vu)->where('id_chuc_nang', $id_chuc_nang)->first();
        if (!$check) {
            return response()->json([
                'status'    =>  0,
                'message'   =>  'Bạn không có quyền thực hiện chức năng này!'
            ]);
        }
        $data = DonHang::whereDate('ngay_dat', '>=', $request->begin)
            ->whereDate('ngay_dat', '<=', $request->end)
            ->select(
                DB::raw('DATE(ngay_dat) as ngay'),
                DB::raw('COUNT(id) as tong_don_hang'),
                DB::raw('SUM(CASE WHEN is_thanh_toan = ' . DonHang::DA_THANH_TOAN . ' THEN tong_tien ELSE 0 END) as tong_tien'),
                DB::raw('SUM(CASE WHEN is_thanh_toan = ' . DonHang::DA_THANH_TOAN . ' THEN tien_thuc_nhan ELSE 0 END) as tong_tien_thuc_nhan')
            )
            ->groupBy('ngay')
            ->orderBy('ngay')
            ->get();

        $colors = [];
        foreach ($data->pluck('ngay') as $v) {
            $colors[] = sprintf("#%06X", mt_rand(0, 0xFFFFFF)); // random hex color
        }

        return response()->json([
            'status' => true,
            'data'   => $data,
            'labels' => $data->pluck('ngay'),
            'datasets' => [
                [
                    'label' => 'Tổng Tiền Thực Nhận',
                    'data' => $data->pluck('tong_tien_thuc_nhan'),
                    'backgroundColor' => $colors,
                ]
            ]
        ]);
    }

    private function soldItemsRevenue(?string $begin = null, ?string $end = null): int
    {
        return $this->soldTicketRevenue($begin, $end) + $this->soldServiceRevenue($begin, $end);
    }

    private function soldTicketRevenue(?string $begin = null, ?string $end = null): int
    {
        $query = DB::table('ves')
            ->join('don_hangs', 'don_hangs.id', '=', 'ves.id_don_hang')
            ->where('don_hangs.is_thanh_toan', DonHang::DA_THANH_TOAN)
            ->where('ves.tinh_trang', Ve::DA_THANH_TOAN);

        $this->applyOrderDateRange($query, $begin, $end);

        return (int) $query->sum('ves.gia_ve');
    }

    private function soldServiceRevenue(?string $begin = null, ?string $end = null): int
    {
        $query = DB::table('chi_tiet_dich_vus')
            ->join('don_hangs', 'don_hangs.id', '=', 'chi_tiet_dich_vus.id_don_hang')
            ->where('don_hangs.is_thanh_toan', DonHang::DA_THANH_TOAN);

        $this->applyOrderDateRange($query, $begin, $end);

        return (int) $query->sum(DB::raw(
            'COALESCE(chi_tiet_dich_vus.thanh_tien, chi_tiet_dich_vus.don_gia * COALESCE(chi_tiet_dich_vus.so_luong, 1), 0)'
        ));
    }

    private function soldItemsRevenueByDate(string $begin, string $end)
    {
        $ticketRevenueByDate = DB::table('ves')
            ->join('don_hangs', 'don_hangs.id', '=', 'ves.id_don_hang')
            ->where('don_hangs.is_thanh_toan', DonHang::DA_THANH_TOAN)
            ->where('ves.tinh_trang', Ve::DA_THANH_TOAN)
            ->whereDate('don_hangs.ngay_dat', '>=', $begin)
            ->whereDate('don_hangs.ngay_dat', '<=', $end)
            ->select(
                DB::raw('DATE(don_hangs.ngay_dat) as ngay'),
                DB::raw('SUM(ves.gia_ve) as doanh_thu')
            )
            ->groupBy('ngay')
            ->pluck('doanh_thu', 'ngay');

        $serviceRevenueByDate = DB::table('chi_tiet_dich_vus')
            ->join('don_hangs', 'don_hangs.id', '=', 'chi_tiet_dich_vus.id_don_hang')
            ->where('don_hangs.is_thanh_toan', DonHang::DA_THANH_TOAN)
            ->whereDate('don_hangs.ngay_dat', '>=', $begin)
            ->whereDate('don_hangs.ngay_dat', '<=', $end)
            ->select(
                DB::raw('DATE(don_hangs.ngay_dat) as ngay'),
                DB::raw('SUM(COALESCE(chi_tiet_dich_vus.thanh_tien, chi_tiet_dich_vus.don_gia * COALESCE(chi_tiet_dich_vus.so_luong, 1), 0)) as doanh_thu')
            )
            ->groupBy('ngay')
            ->pluck('doanh_thu', 'ngay');

        return $ticketRevenueByDate->keys()
            ->merge($serviceRevenueByDate->keys())
            ->unique()
            ->mapWithKeys(fn ($date) => [
                $date => (int) ($ticketRevenueByDate[$date] ?? 0) + (int) ($serviceRevenueByDate[$date] ?? 0),
            ]);
    }

    private function applyOrderDateRange($query, ?string $begin, ?string $end): void
    {
        if ($begin) {
            $query->whereDate('don_hangs.ngay_dat', '>=', $begin);
        }

        if ($end) {
            $query->whereDate('don_hangs.ngay_dat', '<=', $end);
        }
    }

    private function validateReportDates(Request $request): void
    {
        $today = Carbon::now('Asia/Ho_Chi_Minh')->toDateString();
        $request->validate([
            'begin' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.$today],
            'end' => ['required', 'date_format:Y-m-d', 'after_or_equal:begin', 'before_or_equal:'.$today],
        ], [
            'begin.required' => 'Vui lòng chọn ngày bắt đầu và ngày kết thúc để thống kê.',
            'end.required' => 'Vui lòng chọn ngày bắt đầu và ngày kết thúc để thống kê.',
            'begin.before_or_equal' => 'Vui lòng chọn ngày hợp lệ. Không được chọn ngày trong tương lai.',
            'end.before_or_equal' => 'Ngày kết thúc không được vượt quá ngày hiện tại.',
            'end.after_or_equal' => 'Ngày kết thúc phải bằng hoặc sau ngày bắt đầu.',
            '*.date_format' => 'Vui lòng nhập ngày theo định dạng năm-tháng-ngày.',
        ]);
    }

    private function ensureThongKePermission()
    {
        $user = Auth::guard('sanctum')->user();
        if (!$user) {
            return response()->json([
                'status' => false,
                'message' => 'Ban can dang nhap de xem thong ke!',
            ], 401);
        }

        if ((int) ($user->is_master ?? 0) === 1) {
            return true;
        }

        $check = PhanQuyen::where('id_chuc_vu', $user->id_chuc_vu)
            ->where('id_chuc_nang', 7)
            ->first();

        if (!$check) {
            return response()->json([
                'status' => 0,
                'message' => 'Ban khong co quyen thuc hien chuc nang nay!',
            ]);
        }

        return true;
    }
}
