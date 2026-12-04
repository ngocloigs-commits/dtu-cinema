<?php

namespace Tests\Feature;

use App\Http\Controllers\DonHangController;
use App\Jobs\JobGuiMail;
use App\Models\DonHang;
use App\Models\KhachHang;
use App\Models\LogGiaoDich;
use App\Models\Ve;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class SepayAutoReconciliationTest extends TestCase
{
    use RefreshDatabase;

    private const ENDPOINT = 'https://userapi-sandbox.sepay.vn/v2/transactions';
    private const TOKEN = 'fixture-only-token';
    private const ACCOUNT = '0000000000';

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-11-28 12:00:00', 'Asia/Ho_Chi_Minh'));
        Http::preventStrayRequests();
        Bus::fake();
        Mail::fake();
        config([
            'services.sepay.api_base_url' => 'https://userapi-sandbox.sepay.vn',
            'services.sepay.api_token' => self::TOKEN,
            'services.sepay.account_number' => self::ACCOUNT,
            'services.sepay.bank_account_id' => null,
            'services.sepay.bank_brand_name' => null,
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_missing_token_reports_failure_without_polling(): void
    {
        config(['services.sepay.api_token' => '']);

        $this->assertFalse(app(DonHangController::class)->autoGiaoDich());
        $this->artisan('auto:giaodich')->assertFailed();

        Http::assertNothingSent();
    }

    public function test_matching_transfer_marks_order_and_ticket_paid_once(): void
    {
        [$order, $ticket] = $this->pendingOrder();
        $transaction = $this->transfer($order);
        $this->fakeTransactions([$transaction]);

        $this->artisan('auto:giaodich')->assertSuccessful();
        $this->artisan('auto:giaodich')->assertSuccessful();

        $this->assertTrue($order->fresh()->daThanhToan());
        $this->assertSame(Ve::DA_THANH_TOAN, (int) $ticket->fresh()->tinh_trang);
        $this->assertDatabaseCount('log_giao_diches', 1);
        $this->assertDatabaseHas('log_giao_diches', [
            'refNo' => $transaction['id'],
            'id_don_hang' => $order->id,
            'match_status' => LogGiaoDich::STATUS_MATCHED,
        ]);
        Bus::assertDispatchedTimes(JobGuiMail::class, 1);
        Mail::assertNothingSent();
        Http::assertSentCount(2);
        Http::assertSent(fn (Request $request) => $request->method() === 'GET'
            && str_starts_with($request->url(), self::ENDPOINT.'?')
            && $request->hasHeader('Authorization', 'Bearer '.self::TOKEN));
    }

    public function test_wrong_amount_keeps_order_and_ticket_unpaid(): void
    {
        [$order, $ticket] = $this->pendingOrder();
        $transaction = $this->transfer($order, ['amount_in' => 80000]);
        $this->fakeTransactions([$transaction]);

        $this->assertTrue(app(DonHangController::class)->autoGiaoDich());

        $this->assertFalse($order->fresh()->daThanhToan());
        $this->assertSame(Ve::CHUA_THANH_TOAN, (int) $ticket->fresh()->tinh_trang);
        $this->assertDatabaseHas('log_giao_diches', [
            'refNo' => $transaction['id'],
            'match_status' => LogGiaoDich::STATUS_WRONG_AMOUNT,
        ]);
        Bus::assertNotDispatched(JobGuiMail::class);
    }

    public function test_scan_checks_the_next_page_for_a_matching_transfer(): void
    {
        [$order, $ticket] = $this->pendingOrder();
        $pages = [];
        Http::fake([self::ENDPOINT.'*' => function (Request $request) use (&$pages, $order) {
            parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $parameters);
            $page = (int) ($parameters['page'] ?? 1);
            $pages[] = $page;
            $transactions = match ($page) {
                1 => [$this->transfer($order, ['id' => '96d16ed0-dde9-499e-91a4-bb4e5f4fd3da', 'account_number' => '1111111111'])],
                2 => [$this->transfer($order)],
                default => [],
            };

            return Http::response([
                'status' => 'success',
                'data' => $transactions,
                'meta' => ['pagination' => ['has_more' => $page === 1]],
            ]);
        }]);

        $this->assertTrue(app(DonHangController::class)->autoGiaoDich());

        $this->assertSame([1, 2], $pages);
        $this->assertTrue($order->fresh()->daThanhToan());
        $this->assertSame(Ve::DA_THANH_TOAN, (int) $ticket->fresh()->tinh_trang);
        $this->assertDatabaseCount('log_giao_diches', 1);
    }

    public function test_transfer_for_another_account_is_ignored(): void
    {
        [$order] = $this->pendingOrder();
        $this->fakeTransactions([$this->transfer($order, ['account_number' => '1111111111'])]);

        $this->assertTrue(app(DonHangController::class)->autoGiaoDich());

        $this->assertFalse($order->fresh()->daThanhToan());
        $this->assertDatabaseCount('log_giao_diches', 0);
        Bus::assertNotDispatched(JobGuiMail::class);
    }

    public function test_http_error_reports_scan_failure_and_keeps_order_unpaid(): void
    {
        [$order] = $this->pendingOrder();
        Http::fake([self::ENDPOINT.'*' => Http::response(['status' => 'error'], 401)]);

        $this->artisan('auto:giaodich')->assertFailed();

        Http::assertSentCount(1);
        $this->assertFalse($order->fresh()->daThanhToan());
        $this->assertDatabaseCount('log_giao_diches', 0);
    }

    public function test_malformed_success_response_reports_scan_failure(): void
    {
        Http::fake([self::ENDPOINT.'*' => Http::response(['status' => 'success', 'data' => 'invalid'])]);

        $this->assertFalse(app(DonHangController::class)->autoGiaoDich());

        $this->assertDatabaseCount('log_giao_diches', 0);
    }

    private function fakeTransactions(array $transactions): void
    {
        Http::fake([self::ENDPOINT.'*' => Http::response([
            'status' => 'success',
            'data' => $transactions,
            'meta' => ['pagination' => ['has_more' => false]],
        ])]);
    }

    private function transfer(DonHang $order, array $changes = []): array
    {
        return array_replace([
            'id' => '389fb11a-4378-4dbf-8102-a5a6d87572a1',
            'account_number' => self::ACCOUNT,
            'transfer_type' => 'in',
            'transaction_content' => 'THANH TOAN '.$order->ma_don_hang,
            'transaction_date' => '2026-11-28 11:57:00',
            'amount_in' => 90000,
        ], $changes);
    }

    private function pendingOrder(): array
    {
        $customer = KhachHang::create([
            'ho_va_ten' => 'Khách thử',
            'email' => 'sepay-fixture@example.invalid',
            'password' => 'FixtureOnly',
            'is_active' => 1,
            'is_block' => 0,
        ]);
        $movie = DB::table('phims')->insertGetId(['ten_phim' => 'Phim kiểm thử SePay', 'tinh_trang' => 1]);
        $room = DB::table('phong_chieus')->insertGetId([
            'ten_phong' => 'Phòng kiểm thử', 'hang_ngang' => 2, 'hang_doc' => 2, 'tinh_trang' => 1, 'is_active' => 1,
        ]);
        $show = DB::table('suat_chieus')->insertGetId([
            'id_phim' => $movie, 'id_phong_chieu' => $room, 'ngay_chieu' => '2026-11-28',
            'thoi_gian_bat_dau' => '19:00:00', 'thoi_gian_ket_thuc' => '21:00:00', 'tinh_trang' => 1,
        ]);
        $order = DonHang::create([
            'id_khach_hang' => $customer->id, 'ma_don_hang' => 'DH1a2b3c4d', 'ngay_dat' => '2026-11-28 11:55:00',
            'tien_thuc_nhan' => 90000, 'tong_tien' => 90000, 'giam_gia' => 0,
            'is_thanh_toan' => DonHang::CHUA_THANH_TOAN, 'trang_thai' => DonHang::TRANG_THAI_CHO_THANH_TOAN,
        ]);
        $ticket = Ve::create([
            'ma_ve' => 'SEPAY-FIXTURE-1', 'gia_ve' => 90000, 'id_suat_chieu' => $show, 'ten_ghe' => 'A1',
            'ma_loai_ghe' => 'ghe_thuong', 'tinh_trang' => Ve::CHUA_THANH_TOAN, 'id_don_hang' => $order->id,
        ]);

        return [$order, $ticket];
    }
}
