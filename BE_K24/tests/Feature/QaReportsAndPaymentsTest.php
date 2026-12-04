<?php

namespace Tests\Feature;

use App\Http\Controllers\ThongKeController;
use App\Jobs\JobGuiMail;
use App\Models\DonHang;
use App\Models\KhachHang;
use App\Models\NhanVien;
use App\Models\Ve;
use App\Services\MailDatVeService;
use App\Services\OrderPaymentService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class QaReportsAndPaymentsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-11-15 12:00:00', 'Asia/Ho_Chi_Minh'));
        Mail::fake();
        Bus::fake();
        Http::preventStrayRequests();
        $admin = NhanVien::create(['email' => 'qa-admin@example.invalid', 'ho_va_ten' => 'Nhân Viên Thử',
            'password' => 'FakePasswordOnly', 'id_chuc_vu' => 1, 'tinh_trang' => 1, 'is_master' => 1]);
        Sanctum::actingAs($admin);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_reports_reject_missing_future_and_reversed_dates(): void
    {
        $role = DB::table('phan_quyens')->insert(['id_chuc_vu' => 1, 'id_chuc_nang' => 7]);
        foreach ([[], ['begin' => '2026-11-16', 'end' => '2026-11-16'],
            ['begin' => '2026-11-01', 'end' => '2026-11-16'], ['begin' => '2026-11-10', 'end' => '2026-11-01']] as $input) {
            foreach (['don-hang', 've-ban', 'phim-dang-chieu', 'suat-chieu', 'dich-vu', 'ap-voucher',
                'khach-hang-chi-tieu', 'khach-hang-dang-ky', 'van-hanh-sau'] as $report) {
                $this->postJson('/api/admin/thong-ke/'.$report, $input)->assertUnprocessable();
            }
        }
    }

    public function test_empty_dashboard_is_zero_without_errors(): void
    {
        $data = $this->getJson('/api/admin/dashboard/get-data')->assertOk()->assertJsonPath('status', true)->json('data');
        foreach ($data['summary'] as $value) $this->assertEquals(0, $value);
        $this->assertCount(7, $data['revenue_week']);
        $this->assertSame([], $data['recent_bookings']);
    }

    public function test_dashboard_rolls_calendar_days_and_month_without_double_counting(): void
    {
        $fixture = $this->orderFixture();
        OrderPaymentService::markPaid($fixture['order']);
        $november = $this->getJson('/api/admin/dashboard/get-data')->assertOk()->json('data.summary');
        $this->assertSame(2, $november['today_tickets']);
        $this->assertSame(300000, $november['today_revenue']);
        Carbon::setTestNow(Carbon::parse('2026-12-01 00:01:00', 'Asia/Ho_Chi_Minh'));
        $december = $this->getJson('/api/admin/dashboard/get-data')->assertOk()->json('data.summary');
        $this->assertSame(0, $december['today_tickets']);
        $this->assertSame(0, $december['month_tickets']);
        $this->assertSame(0, $december['today_revenue']);
        $this->assertSame(300000, $december['total_revenue']);
    }

    public function test_paid_confirmation_email_contains_paid_tickets_and_is_idempotent(): void
    {
        $fixture = $this->orderFixture();
        $order = $fixture['order'];
        $this->assertTrue(OrderPaymentService::markPaid($order));
        $this->assertFalse(OrderPaymentService::markPaid($order->fresh()));
        $this->assertSame(2, Ve::where('id_don_hang', $order->id)->where('tinh_trang', Ve::DA_THANH_TOAN)->count());
        Bus::assertDispatchedTimes(JobGuiMail::class, 1);
        Bus::assertDispatched(JobGuiMail::class, function ($job) {
            $this->assertSame(1, $job->data['don_hang']['is_thanh_toan']);
            $this->assertSame('Da thanh toan', $job->data['trang_thai_thanh_toan']);
            $this->assertCount(2, $job->data['ve']);
            foreach ($job->data['ve'] as $ticket) $this->assertSame('Da thanh toan', $ticket['tinh_trang']);
            $this->assertSame(100000, (int) $job->data['dich_vu'][0]['thanh_tien']);
            return true;
        });
        Mail::assertNothingSent();
        Http::assertNothingSent();
    }

    public function test_print_api_keeps_service_quantity_discount_and_receipt_totals(): void
    {
        $fixture = $this->orderFixture();
        OrderPaymentService::markPaid($fixture['order']);
        $this->postJson('/api/admin/don-hang/in-ve', ['ma_hoa_don' => $fixture['order']->ma_don_hang])
            ->assertOk()->assertJsonPath('data.giam_gia', 20000)->assertJsonPath('data.tong_tien', 300000)
            ->assertJsonPath('data.tien_thuc_nhan', 280000)->assertJsonCount(2, 'ds_ve')
            ->assertJsonPath('ds_dv.0.so_luong', 2)->assertJsonPath('ds_dv.0.gia', 50000)
            ->assertJsonPath('ds_dv.0.thanh_tien', 100000);
    }

    public function test_reconciliation_fixture_issues_paid_email_once_and_keeps_wrong_amount_unpaid(): void
    {
        $fixture = $this->orderFixture();
        $log = DB::table('log_giao_diches')->insertGetId(['refNo' => 'QA-FAKE-TRANSACTION',
            'creditAmount' => 270000, 'description' => 'QA-ORDER-FAKE', 'code' => 'QA-ORDER-FAKE',
            'transactionDate' => '2026-11-15 11:57:00', 'match_status' => 'unmatched']);
        $payload = ['id' => $log, 'ma_don_hang' => $fixture['order']->ma_don_hang];
        $this->postJson('/api/admin/sepay/doi-soat/khop-thu-cong', $payload)->assertUnprocessable();
        $this->assertFalse($fixture['order']->fresh()->daThanhToan());
        Bus::assertNotDispatched(JobGuiMail::class);
        DB::table('log_giao_diches')->where('id', $log)->update(['creditAmount' => 280000]);
        $this->postJson('/api/admin/sepay/doi-soat/khop-thu-cong', $payload)->assertOk()->assertJsonPath('status', true);
        $this->postJson('/api/admin/sepay/doi-soat/khop-thu-cong', $payload)->assertOk();
        Bus::assertDispatchedTimes(JobGuiMail::class, 1);
        $this->assertSame(2, Ve::where('id_don_hang', $fixture['order']->id)->where('tinh_trang', Ve::DA_THANH_TOAN)->count());
        Http::assertNothingSent();
        Mail::assertNothingSent();
    }

    public function test_checkout_and_booking_email_use_the_same_configured_transfer_details(): void
    {
        config([
            'services.sepay.bank_brand_name' => 'VietinBank',
            'services.sepay.account_number' => '001000000001',
            'services.sepay.account_holder' => 'TAI KHOAN THU',
        ]);
        $fixture = $this->orderFixture();
        $order = $fixture['order'];
        Sanctum::actingAs($fixture['customer']);

        $payment = $this->getJson('/api/client/dat-ve/chi-tiet-thanh-toan-don-hang/'.$order->ma_don_hang)
            ->assertOk()
            ->assertJsonPath('data.thanh_toan.ngan_hang', 'VietinBank')
            ->assertJsonPath('data.thanh_toan.so_tai_khoan', '001000000001')
            ->assertJsonPath('data.thanh_toan.chu_tai_khoan', 'TAI KHOAN THU')
            ->json('data.thanh_toan');

        $this->assertSame('/image/VietinBank-001000000001-compact.png', parse_url($payment['link_qr_code'], PHP_URL_PATH));
        parse_str(parse_url($payment['link_qr_code'], PHP_URL_QUERY), $query);
        $this->assertSame('280000', $query['amount']);
        $this->assertSame($order->ma_don_hang, $query['addInfo']);

        MailDatVeService::dispatch($order);
        Bus::assertDispatched(JobGuiMail::class, fn ($job) => $job->data['thanh_toan'] === $payment);
    }

    private function orderFixture(): array
    {
        $customer = KhachHang::create(['ho_va_ten' => 'Khách Thử', 'email' => 'qa-client@example.invalid',
            'password' => 'FakePasswordOnly', 'so_dien_thoai' => '0900000000', 'is_active' => 1, 'is_block' => 0]);
        $movie = DB::table('phims')->insertGetId(['ten_phim' => 'Phim Thử QA', 'tinh_trang' => 2]);
        $room = DB::table('phong_chieus')->insertGetId(['ten_phong' => 'QA', 'hang_ngang' => 2, 'hang_doc' => 2, 'is_active' => 1, 'tinh_trang' => 1]);
        $show = DB::table('suat_chieus')->insertGetId(['id_phim' => $movie, 'id_phong_chieu' => $room, 'ngay_chieu' => '2026-11-16',
            'thoi_gian_bat_dau' => '19:00:00', 'thoi_gian_ket_thuc' => '21:00:00', 'tinh_trang' => 1]);
        $order = DonHang::create(['id_khach_hang' => $customer->id, 'ma_don_hang' => 'QA-ORDER-FAKE', 'ngay_dat' => '2026-11-15 11:55:00',
            'tong_tien' => 300000, 'giam_gia' => 20000, 'tien_thuc_nhan' => 280000, 'is_thanh_toan' => 0, 'trang_thai' => 0]);
        foreach (['A1', 'A2'] as $seat) Ve::create(['ma_ve' => 'QA-TICKET-'.$seat, 'gia_ve' => 100000,
            'id_suat_chieu' => $show, 'ten_ghe' => $seat, 'ma_loai_ghe' => 'ghe_thuong', 'tinh_trang' => Ve::CHUA_THANH_TOAN, 'id_don_hang' => $order->id]);
        $service = DB::table('dich_vus')->insertGetId(['ten_dich_vu' => 'QA Combo', 'hinh_anh' => '/qa.png', 'mo_ta' => 'Dịch vụ kiểm thử', 'gia' => 50000, 'tinh_trang' => 1]);
        DB::table('chi_tiet_dich_vus')->insert(['id_don_hang' => $order->id, 'id_dich_vu' => $service, 'don_gia' => 50000,
            'so_luong' => 2, 'thanh_tien' => 100000, 'trang_thai_chuan_bi' => 0]);
        return compact('order', 'customer', 'movie', 'room', 'show');
    }
}
