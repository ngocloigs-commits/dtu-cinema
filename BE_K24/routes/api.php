<?php

use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\BaiVietController;
use App\Http\Controllers\BinhLuanController;
use App\Http\Controllers\ChatbotController;
use App\Http\Controllers\ChiTietBaiVietController;
use App\Http\Controllers\ChiTietDichVuController;
use App\Http\Controllers\ChiTietPhimController;
use App\Http\Controllers\ChucNangController;
use App\Http\Controllers\ChucVuController;
use App\Http\Controllers\DanhGiaController;
use App\Http\Controllers\DichVuController;
use App\Http\Controllers\DonHangController;
use App\Http\Controllers\GheController;
use App\Http\Controllers\KhachHangController;
use App\Http\Controllers\NhanVienController;
use App\Http\Controllers\PhanQuyenController;
use App\Http\Controllers\PhimController;
use App\Http\Controllers\PhongChieuController;
use App\Http\Controllers\SepayDoiSoatController;
use App\Http\Controllers\SepayPaymentController;
use App\Http\Controllers\SlideController;
use App\Http\Controllers\SuatChieuController;
use App\Http\Controllers\ThongKeController;
use App\Http\Controllers\TrangChuController;
use App\Http\Controllers\VeController;
use App\Http\Controllers\VoucherController;
use Illuminate\Support\Facades\Route;

Route::post('/admin/dang-nhap', [NhanVienController::class, 'dangNhap']);
Route::get('/admin/check-token', [NhanVienController::class, 'checkToken']);
Route::get('/auto', [SepayDoiSoatController::class, 'quetLai'])->middleware('admin');
Route::post('/sepay/webhook', [SepayPaymentController::class, 'webhook'])->middleware('throttle:120,1,sepay-webhook');

Route::group(['prefix' => '/admin', 'middleware' => ['admin', 'audit.admin']], function () {
    Route::get('quyen-cua-toi', [NhanVienController::class, 'quyenCuaToi']);

    Route::get('nhan-vien/get-data', [NhanVienController::class, 'getData']);
    Route::post('nhan-vien/add-data', [NhanVienController::class, 'addData']);
    Route::post('nhan-vien/update', [NhanVienController::class, 'update']);
    Route::post('nhan-vien/delete', [NhanVienController::class, 'destroy']);
    Route::post('nhan-vien/change-status', [NhanVienController::class, 'changeStatus']);

    Route::get('khach-hang/get-data', [KhachHangController::class, 'getData']);
    Route::post('khach-hang/add-data', [KhachHangController::class, 'addData']);
    Route::post('khach-hang/update', [KhachHangController::class, 'update']);
    Route::post('khach-hang/delete', [KhachHangController::class, 'destroy']);
    Route::post('khach-hang/change-status', [KhachHangController::class, 'changeStatus']);

    Route::get('bai-viet/get-data', [BaiVietController::class, 'getData']);
    Route::post('bai-viet/add-data', [BaiVietController::class, 'addData']);
    Route::post('bai-viet/update', [BaiVietController::class, 'update']);
    Route::post('bai-viet/delete', [BaiVietController::class, 'destroy']);
    Route::post('bai-viet/change-status', [BaiVietController::class, 'changeStatus']);

    Route::get('slide/get-data', [SlideController::class, 'getData']);
    Route::post('slide/add-data', [SlideController::class, 'addData']);
    Route::post('slide/update', [SlideController::class, 'update']);
    Route::post('slide/delete', [SlideController::class, 'destroy']);
    Route::post('slide/change-status', [SlideController::class, 'changeStatus']);

    Route::get('phim/get-data', [PhimController::class, 'getData']);
    Route::post('phim/add-data', [PhimController::class, 'addData']);
    Route::post('phim/update', [PhimController::class, 'update']);
    Route::post('phim/delete', [PhimController::class, 'destroy']);
    Route::post('phim/change-status', [PhimController::class, 'changeStatus']);

    Route::get('phong-chieu/get-data', [PhongChieuController::class, 'getData']);
    Route::post('phong-chieu/add-data', [PhongChieuController::class, 'addData']);
    Route::post('phong-chieu/update', [PhongChieuController::class, 'update']);
    Route::post('phong-chieu/delete', [PhongChieuController::class, 'destroy']);
    Route::post('phong-chieu/delete-all', [PhongChieuController::class, 'destroyAll']);
    Route::post('phong-chieu/change-status', [PhongChieuController::class, 'changeStatus']);
    Route::post('phong-chieu/tao-ghe-auto', [PhongChieuController::class, 'taoGheAuto']);

    Route::get('suat-chieu/get-data', [SuatChieuController::class, 'getData']);
    Route::post('suat-chieu/add-data', [SuatChieuController::class, 'addData']);
    Route::post('suat-chieu/update', [SuatChieuController::class, 'update']);
    Route::post('suat-chieu/delete', [SuatChieuController::class, 'destroy']);
    Route::post('suat-chieu/delete-all', [SuatChieuController::class, 'destroyAll']);
    Route::post('suat-chieu/change-status', [SuatChieuController::class, 'changeStatus']);
    Route::post('suat-chieu/tao-ve-auto', [SuatChieuController::class, 'taoVeAuto']);
    Route::post('suat-chieu/tao-ve-auto-tat-ca', [SuatChieuController::class, 'taoVeAutoTatCa']);

    Route::get('voucher/get-data', [VoucherController::class, 'getData']);
    Route::post('voucher/add-data', [VoucherController::class, 'addData']);
    Route::post('voucher/update', [VoucherController::class, 'update']);
    Route::post('voucher/delete', [VoucherController::class, 'destroy']);
    Route::post('voucher/change-status', [VoucherController::class, 'changeStatus']);

    Route::get('ve/get-data', [VeController::class, 'getData']);
    Route::post('ve/add-data', [VeController::class, 'addData']);
    Route::post('ve/update', [VeController::class, 'update']);
    Route::post('ve/delete', [VeController::class, 'destroy']);
    Route::post('ve/delete-all', [VeController::class, 'destroyAll']);
    Route::post('ve/change-status', [VeController::class, 'changeStatus']);
    Route::post('ve/in-ve', [VeController::class, 'inVe']);
    Route::post('ve/check-in', [VeController::class, 'checkInVe']);

    Route::get('ghe/get-data', [GheController::class, 'getData']);
    Route::post('ghe/add-data', [GheController::class, 'addData']);
    Route::post('ghe/update', [GheController::class, 'update']);
    Route::post('ghe/delete', [GheController::class, 'destroy']);
    Route::post('ghe/delete-all', [GheController::class, 'destroyAll']);
    Route::post('ghe/change-status', [GheController::class, 'changeStatus']);

    Route::get('dich-vu/get-data', [DichVuController::class, 'getData']);
    Route::post('dich-vu/add-data', [DichVuController::class, 'addData']);
    Route::post('dich-vu/update', [DichVuController::class, 'update']);
    Route::post('dich-vu/delete', [DichVuController::class, 'destroy']);
    Route::post('dich-vu/change-status', [DichVuController::class, 'changeStatus']);

    Route::get('don-hang/get-data', [DonHangController::class, 'getData']);
    Route::get('don-hang/chi-tiet-dich-vu/{id}', [ChiTietDichVuController::class, 'getDataChiTietDichVu'])->where('id', '[0-9]+');
    Route::post('don-hang/dich-vu/cap-nhat-trang-thai', [ChiTietDichVuController::class, 'capNhatTrangThaiDichVu']);
    Route::post('don-hang/cap-nhat-thanh-toan/{id}', [DonHangController::class, 'capNhatThanhToan']);
    Route::post('don-hang/huy/{id}', [DonHangController::class, 'huyDonHang']);
    Route::delete('don-hang/delete/{id}', [DonHangController::class, 'huyDonHang']);
    Route::post('don-hang/in-ve', [DonHangController::class, 'inVeHoaDon']);

    Route::get('sepay/doi-soat/get-data', [SepayDoiSoatController::class, 'getData']);
    Route::post('sepay/doi-soat/khop-thu-cong', [SepayDoiSoatController::class, 'khopThuCong']);
    Route::post('sepay/doi-soat/bo-qua', [SepayDoiSoatController::class, 'boQua']);
    Route::post('sepay/doi-soat/quet-lai', [SepayDoiSoatController::class, 'quetLai']);

    Route::get('binh-luan/get-data', [BinhLuanController::class, 'getData']);
    Route::post('binh-luan/doi-trang-thai', [BinhLuanController::class, 'doiTrangThai']);
    Route::post('binh-luan/delete', [BinhLuanController::class, 'destroy']);

    Route::get('chuc-vu/get-data', [ChucVuController::class, 'getData']);
    Route::post('chuc-vu/add-data', [ChucVuController::class, 'addData']);
    Route::post('chuc-vu/update', [ChucVuController::class, 'update']);
    Route::post('chuc-vu/delete', [ChucVuController::class, 'destroy']);
    Route::post('chuc-vu/change-status', [ChucVuController::class, 'changeStatus']);
    Route::post('chuc-vu/search', [ChucVuController::class, 'search']);
    Route::post('chuc-vu/tim-kiem', [ChucVuController::class, 'search']);

    Route::get('chuc-nang/get-data', [ChucNangController::class, 'getData']);
    Route::post('phan-quyen/chi-tiet-phan-quyen/add-data', [PhanQuyenController::class, 'themPhanQuyen']);
    Route::post('phan-quyen/chi-tiet-phan-quyen/delete', [PhanQuyenController::class, 'xoaPhanQuyen']);
    Route::post('phan-quyen/chi-tiet-phan-quyen/data', [PhanQuyenController::class, 'getChiTietPhanQuyen']);
    Route::get('audit-log/get-data', [AuditLogController::class, 'getData']);

    Route::post('doi-mat-khau', [NhanVienController::class, 'doiMatKhau']);
    Route::get('profile/get-data', [NhanVienController::class, 'getProfile']);
    Route::post('profile/update', [NhanVienController::class, 'updateProfile']);
    Route::post('dang-xuat', [NhanVienController::class, 'dangXuat']);
    Route::post('dang-xuat-all', [NhanVienController::class, 'dangXuatAll']);

    Route::get('dashboard/get-data', [ThongKeController::class, 'dashboard']);
    Route::post('thong-ke/khach-hang-chi-tieu', [ThongKeController::class, 'thongKeChiTieuKhachHang']);
    Route::post('thong-ke/khach-hang-dang-ky', [ThongKeController::class, 'thongKeKHMoi']);
    Route::post('thong-ke/suat-chieu', [ThongKeController::class, 'thongKeSuatChieu']);
    Route::post('thong-ke/phim-dang-chieu', [ThongKeController::class, 'thongKePhimDangChieu']);
    Route::post('thong-ke/ap-voucher', [ThongKeController::class, 'thongKeApVoucher']);
    Route::post('thong-ke/ve-ban', [ThongKeController::class, 'thongKeVeBanRa']);
    Route::post('thong-ke/dich-vu', [ThongKeController::class, 'thongKeDichVu']);
    Route::post('thong-ke/don-hang', [ThongKeController::class, 'thongKeDonHangDoanhThu']);
    Route::post('thong-ke/van-hanh-sau', [ThongKeController::class, 'thongKeVanHanhSau']);
});

Route::get('/client/trang-chu/get-data', [TrangChuController::class, 'getData']);
Route::post('/client/dang-nhap', [KhachHangController::class, 'dangNhap']);
Route::post('/client/dang-ky', [KhachHangController::class, 'dangKy']);
Route::prefix('/client/auth/google')->middleware('throttle:20,1')->group(function () {
    Route::get('challenge', [\App\Http\Controllers\GoogleCustomerAuthController::class, 'challenge']);
    Route::post('/', [\App\Http\Controllers\GoogleCustomerAuthController::class, 'authenticate']);
    Route::post('register', [\App\Http\Controllers\GoogleCustomerAuthController::class, 'register']);
    Route::post('link', [\App\Http\Controllers\GoogleCustomerAuthController::class, 'link']);
});
Route::get('/client/check-token', [KhachHangController::class, 'checkToken']);
Route::post('client/quen-mat-khau', [KhachHangController::class, 'quenmatkhau']);
Route::post('client/lay-lai-mat-khau', [KhachHangController::class, 'laylaimatkhau']);

Route::group(['prefix' => '/client'], function () {
    Route::post('chatbot/message', [ChatbotController::class, 'reply']);
    Route::get('phim-dang-chieu/get-data', [PhimController::class, 'getDataClientPhimDangChieu']);
    Route::get('phim-sap-chieu/get-data', [PhimController::class, 'getDataClientPhimSapChieu']);
    Route::get('bai-viet/get-data', [BaiVietController::class, 'getDataClient']);
    Route::post('chi-tiet-phim/get-data', [ChiTietPhimController::class, 'getDataPhim']);
    Route::post('chi-tiet-bai-viet/get-data', [ChiTietBaiVietController::class, 'getDataBaiViet']);
    Route::get('chi-tiet-phim/binh-luan/get-data/{phim_id}', [BinhLuanController::class, 'getDataClientBinhLuan']);
    Route::get('chi-tiet-phim/danh-gia/get-data/{id_phim}', [DanhGiaController::class, 'getDataClient']);
});

Route::get('/client/thanh-toan/cau-hinh', [SepayPaymentController::class, 'settings']);

Route::group(['prefix' => '/client', 'middleware' => 'client'], function () {
    Route::get('profile/get-data', [KhachHangController::class, 'getProfile']);
    Route::post('profile/update', [KhachHangController::class, 'updateProfile']);
    Route::post('doi-mat-khau', [KhachHangController::class, 'doiMatKhau']);
    Route::post('dang-xuat', [KhachHangController::class, 'dangXuat']);
    Route::post('dang-xuat-all', [KhachHangController::class, 'dangXuatAll']);

    Route::post('chi-tiet-phim/binh-luan', [BinhLuanController::class, 'binhLuanPhim']);
    Route::post('chi-tiet-phim/danh-gia', [DanhGiaController::class, 'storeClient']);

    Route::post('dat-ve/thanh-toan', [VeController::class, 'thanhToan']);
    Route::get('dat-ve/chi-tiet-thanh-toan-don-hang/{ma_don_hang}', [DonHangController::class, 'getChiTietThanhToanDonHang']);
    Route::get('dat-ve/{id_suat_chieu}', [VeController::class, 'getAllVeBySuatChieu']);
    Route::get('dich-vu/get-data', [VeController::class, 'getAllDichVu']);
    Route::post('ap-voucher', [VeController::class, 'apVoucher']);
    Route::get('don-hang/danh-sach', [DonHangController::class, 'getDonHangCuaKhachHang']);
});
