<?php

namespace Tests\Feature;

use App\Http\Controllers\DonHangController;
use App\Jobs\JobGuiMail;
use App\Models\DonHang;
use App\Models\KhachHang;
use App\Models\LogGiaoDich;
use App\Models\NhanVien;
use App\Models\Ve;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SepayAutoReconciliationTest extends TestCase
{
    use RefreshDatabase;

    private const ENDPOINT = 'https://userapi-sandbox.sepay.vn/v2/transactions';
    private const BANK_ENDPOINT = 'https://userapi-sandbox.sepay.vn/v2/bank-accounts';
    private const TOKEN = 'fixture-only-token';
    private const ACCOUNT = '0000000000';
    private const BANK_ID = 'f9e8d7c6-b5a4-4210-9edc-ba0987654321';
    private const WEBHOOK_SECRET = 'fixture-only-webhook-hmac-key-long-enough';

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-11-28 12:00:00', 'Asia/Ho_Chi_Minh'));
        Http::preventStrayRequests();
        Bus::fake();
        Mail::fake();
        config([
            'services.sepay.checkout_enabled' => true,
            'services.sepay.mode' => 'sandbox',
            'services.sepay.demo_catalog' => true,
            'services.sepay.api_base_url' => 'https://userapi-sandbox.sepay.vn',
            'services.sepay.api_token' => self::TOKEN,
            'services.sepay.account_number' => self::ACCOUNT,
            'services.sepay.bank_account_id' => self::BANK_ID,
            'services.sepay.webhook_secret' => self::WEBHOOK_SECRET,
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

    public function test_public_sandbox_configuration_does_not_expose_receiver_or_secrets(): void
    {
        $this->getJson('/api/client/thanh-toan/cau-hinh')->assertExactJson([
            'status' => true, 'data' => ['mode' => 'sandbox', 'enabled' => true],
        ]);
        config(['services.sepay.demo_catalog' => false]);
        $this->getJson('/api/client/thanh-toan/cau-hinh')->assertJsonPath('data.enabled', false);
        config(['services.sepay.demo_catalog' => true]);
        config(['services.sepay.api_base_url' => 'https://userapi.sepay.vn']);
        $this->getJson('/api/client/thanh-toan/cau-hinh')->assertJsonPath('data.enabled', false);
    }

    public function test_sandbox_resolves_and_caches_exact_bank_account_uuid_for_polling(): void
    {
        config(['services.sepay.bank_account_id' => '']);
        [$order] = $this->pendingOrder();
        Http::fake([
            self::BANK_ENDPOINT.'*' => function (Request $request) {
                parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);
                $this->assertSame(self::ACCOUNT, $query['q']);
                $this->assertTrue($request->hasHeader('Authorization', 'Bearer '.self::TOKEN));

                return Http::response(match ((int) $query['page']) {
                    1 => [
                        'status' => 'success',
                        'data' => [['id' => 'bc8c09f6-838e-4ed5-b614-a429d0ca9bde', 'account_number' => self::ACCOUNT.'1']],
                        'meta' => ['pagination' => ['has_more' => true]],
                    ],
                    2 => [
                        'status' => 'success',
                        'data' => [['id' => self::BANK_ID, 'account_number' => self::ACCOUNT]],
                        'meta' => ['pagination' => ['has_more' => false]],
                    ],
                });
            },
            self::ENDPOINT.'*' => function (Request $request) use ($order) {
                parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);
                $this->assertSame(self::BANK_ID, $query['bank_account_id']);

                return Http::response([
                    'status' => 'success',
                    'data' => [$this->transfer($order)],
                    'meta' => ['pagination' => ['has_more' => false]],
                ]);
            },
        ]);

        $this->getJson('/api/client/thanh-toan/cau-hinh')->assertJsonPath('data.enabled', true);
        $this->getJson('/api/client/thanh-toan/cau-hinh')->assertJsonPath('data.enabled', true);
        $this->artisan('auto:giaodich')->assertSuccessful();
        $this->assertTrue($order->fresh()->daThanhToan());
        Http::assertSentCount(3);
    }

    public function test_ambiguous_account_lookup_fails_closed_and_is_retried_if_credentials_change(): void
    {
        config(['services.sepay.bank_account_id' => '']);
        Http::fake([self::BANK_ENDPOINT.'*' => Http::sequence()
            ->push([
                'status' => 'success',
                'data' => [
                    ['id' => self::BANK_ID, 'account_number' => self::ACCOUNT],
                    ['id' => 'bc8c09f6-838e-4ed5-b614-a429d0ca9bde', 'account_number' => self::ACCOUNT],
                ],
                'meta' => ['pagination' => ['has_more' => false]],
            ])
            ->push([
                'status' => 'success',
                'data' => [['id' => self::BANK_ID, 'account_number' => self::ACCOUNT]],
                'meta' => ['pagination' => ['has_more' => false]],
            ])]);

        $this->getJson('/api/client/thanh-toan/cau-hinh')->assertJsonPath('data.enabled', false);
        $this->artisan('auto:giaodich')->assertFailed();
        Http::assertSentCount(1);
        config(['services.sepay.api_token' => 'fixture-second-token']);
        $this->getJson('/api/client/thanh-toan/cau-hinh')->assertJsonPath('data.enabled', true);
        Http::assertSentCount(2);
    }

    public function test_signed_sandbox_webhook_and_poll_share_the_same_deduplication_key(): void
    {
        [$order, $ticket] = $this->pendingOrder();
        Sanctum::actingAs(KhachHang::findOrFail($order->id_khach_hang));
        $path = '/api/client/dat-ve/chi-tiet-thanh-toan-don-hang/'.$order->ma_don_hang;
        $unpaid = $this->getJson($path)->assertOk()->assertJsonPath('data.don_hang.payment_mode', 'sandbox');
        $this->assertSame(['mode' => 'sandbox', 'noi_dung' => $order->ma_don_hang], $unpaid->json('data.thanh_toan'));
        $transfer = $this->transfer($order, ['reference_number' => 'SBTEST123']);
        $this->fakeTransactions([$transfer]);

        $this->signedWebhook($order, Carbon::now()->timestamp)->assertSuccessful()->assertExactJson(['success' => true]);
        $this->signedWebhook($order, Carbon::now()->timestamp)->assertSuccessful()->assertExactJson(['success' => true]);
        $this->artisan('auto:giaodich')->assertSuccessful();

        $this->assertTrue($order->fresh()->daThanhToan());
        $this->assertSame(Ve::DA_THANH_TOAN, (int) $ticket->fresh()->tinh_trang);
        $this->assertDatabaseCount('log_giao_diches', 1);
        $this->getJson($path)->assertOk()->assertJsonPath('data.don_hang.payment_mode', 'sandbox')
            ->assertJsonPath('data.thanh_toan', null)->assertJsonPath('data.ve.0.ma_ve', null);
        Bus::assertNotDispatched(JobGuiMail::class);
    }

    public function test_sandbox_scan_and_manual_matching_cannot_settle_legacy_orders(): void
    {
        [$order] = $this->pendingOrder();
        $order->update(['payment_mode' => null]);
        $this->fakeTransactions([$this->transfer($order)]);
        $this->artisan('auto:giaodich')->assertSuccessful();

        $log = LogGiaoDich::sole();
        $this->assertSame('sandbox', $log->payment_mode);
        $this->assertSame(LogGiaoDich::STATUS_UNMATCHED, $log->match_status);
        $this->assertNull($log->id_don_hang);
        $this->signInStaff();
        $this->postJson('/api/admin/sepay/doi-soat/khop-thu-cong', [
            'id' => $log->id, 'ma_don_hang' => $order->ma_don_hang,
        ])->assertConflict();
        $this->assertFalse($order->fresh()->daThanhToan());
    }

    public function test_matched_transfer_cannot_be_ignored_or_reassigned_and_demo_ticket_cannot_be_redeemed(): void
    {
        [$order, $ticket] = $this->pendingOrder();
        $transfer = $this->transfer($order);
        $this->fakeTransactions([$transfer, array_replace($transfer, ['id' => 'e01b1321-b625-4ecd-9d02-fedc6d06aac2'])]);
        $this->artisan('auto:giaodich')->assertSuccessful();

        $log = LogGiaoDich::where('refNo', $transfer['id'])->sole();
        $this->assertSame(LogGiaoDich::STATUS_MATCHED, $log->match_status);
        $this->assertDatabaseHas('log_giao_diches', ['match_status' => LogGiaoDich::STATUS_DUPLICATE_PAYMENT]);
        $this->signInStaff();
        $this->postJson('/api/admin/sepay/doi-soat/bo-qua', ['id' => $log->id])->assertConflict();
        $this->postJson('/api/admin/sepay/doi-soat/khop-thu-cong', [
            'id' => $log->id, 'ma_don_hang' => 'DH99999999',
        ])->assertConflict();
        $this->postJson('/api/admin/ve/check-in', ['ma_ve' => $ticket->ma_ve])->assertForbidden();
        $this->postJson('/api/admin/ve/in-ve', ['noi_dung' => $ticket->ma_ve])->assertForbidden();
        $this->postJson('/api/admin/don-hang/in-ve', ['ma_don_hang' => $order->ma_don_hang])->assertForbidden();
        $this->assertEquals(0, $ticket->fresh()->is_check_in);
    }

    public function test_wrong_signature_and_stale_webhook_timestamp_do_not_contact_provider(): void
    {
        config(['services.sepay.bank_account_id' => '']);
        [$order] = $this->pendingOrder();
        $this->signedWebhook($order, Carbon::now()->timestamp, 'incorrect-secret')->assertUnauthorized();
        $this->signedWebhook($order, Carbon::now()->subMinutes(6)->timestamp)->assertUnauthorized();

        $this->assertFalse($order->fresh()->daThanhToan());
        $this->assertDatabaseCount('log_giao_diches', 0);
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
        Bus::assertNotDispatched(JobGuiMail::class);
        Mail::assertNothingSent();
        Http::assertSentCount(2);
        Http::assertSent(fn (Request $request) => $request->method() === 'GET'
            && str_starts_with($request->url(), self::ENDPOINT.'?')
            && $request->hasHeader('Authorization', 'Bearer '.self::TOKEN));
    }

    public function test_expiry_releases_inventory_once_and_timely_transfer_reserves_it_again(): void
    {
        [$order, $ticket] = $this->pendingOrder();
        $serviceId = DB::table('dich_vus')->insertGetId([
            'ten_dich_vu' => 'Tracked combo',
            'hinh_anh' => 'fixture.png',
            'mo_ta' => 'Fixture',
            'gia' => 50000,
            'tinh_trang' => 1,
            'can_quan_ly_ton_kho' => 1,
            'so_luong_ton' => 3,
        ]);
        DB::table('chi_tiet_dich_vus')->insert([
            'id_don_hang' => $order->id,
            'id_dich_vu' => $serviceId,
            'so_luong' => 2,
            'so_luong_giu_kho' => 2,
            'don_gia' => 50000,
            'thanh_tien' => 100000,
        ]);
        DB::table('chi_tiet_dich_vus')->insert([
            'id_don_hang' => $order->id,
            'id_dich_vu' => $serviceId,
            'so_luong' => 1,
            'don_gia' => 50000,
            'thanh_tien' => 50000,
        ]);
        Carbon::setTestNow(Carbon::parse('2026-11-28 12:25:01', 'Asia/Ho_Chi_Minh'));

        $this->artisan('donhang:huy-qua-han-thanh-toan')->assertSuccessful();
        $this->artisan('donhang:huy-qua-han-thanh-toan')->assertSuccessful();
        $this->assertTrue($order->fresh()->daHuy());
        $this->assertSame(0, (int) $ticket->fresh()->id_don_hang);
        $this->assertDatabaseHas('dich_vus', ['id' => $serviceId, 'so_luong_ton' => 5]);

        $this->fakeTransactions([$this->transfer($order)]);
        $this->artisan('auto:giaodich')->assertSuccessful();
        $this->assertTrue($order->fresh()->daThanhToan());
        $this->assertSame($order->id, (int) $ticket->fresh()->id_don_hang);
        $this->assertDatabaseHas('dich_vus', ['id' => $serviceId, 'so_luong_ton' => 3]);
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
            'bank_account_id' => self::BANK_ID,
            'transfer_type' => 'in',
            'transaction_content' => 'THANH TOAN '.$order->ma_don_hang,
            'transaction_date' => '2026-11-28 11:57:00',
            'amount_in' => 90000,
        ], $changes);
    }

    private function signedWebhook(DonHang $order, int $timestamp, string $key = self::WEBHOOK_SECRET)
    {
        $body = json_encode([
            'id' => 12345,
            'accountNumber' => self::ACCOUNT,
            'transactionDate' => '2026-11-28 11:57:00',
            'transferType' => 'in',
            'transferAmount' => 90000,
            'referenceCode' => 'SBTEST123',
            'content' => 'THANH TOAN '.$order->ma_don_hang,
        ], JSON_THROW_ON_ERROR);

        return $this->call('POST', '/api/sepay/webhook', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_SEPAY_TIMESTAMP' => (string) $timestamp,
            'HTTP_X_SEPAY_SIGNATURE' => 'sha256='.hash_hmac('sha256', $timestamp.'.'.$body, $key),
        ], $body);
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
            'payment_mode' => 'sandbox',
            'tien_thuc_nhan' => 90000, 'tong_tien' => 90000, 'giam_gia' => 0,
            'is_thanh_toan' => DonHang::CHUA_THANH_TOAN, 'trang_thai' => DonHang::TRANG_THAI_CHO_THANH_TOAN,
        ]);
        $ticket = Ve::create([
            'ma_ve' => 'SEPAY-FIXTURE-1', 'gia_ve' => 90000, 'id_suat_chieu' => $show, 'ten_ghe' => 'A1',
            'ma_loai_ghe' => 'ghe_thuong', 'tinh_trang' => Ve::CHUA_THANH_TOAN, 'id_don_hang' => $order->id,
        ]);

        return [$order, $ticket];
    }

    private function signInStaff(): void
    {
        Sanctum::actingAs(NhanVien::create([
            'email' => 'sepay-staff@example.invalid', 'ho_va_ten' => 'Quản trị viên thử',
            'password' => 'OnlyTestStaff', 'id_chuc_vu' => 1, 'tinh_trang' => 1, 'is_master' => 1,
        ]));
    }
}
