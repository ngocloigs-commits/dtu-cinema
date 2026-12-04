<?php

namespace Tests\Feature;

use App\Models\ChucVu;
use App\Models\ChiTietDichVu;
use App\Models\AuditLog;
use App\Models\DichVu;
use App\Models\DonHang;
use App\Models\KhachHang;
use App\Models\LogGiaoDich;
use App\Models\NhanVien;
use App\Models\PhanQuyen;
use App\Models\Phim;
use App\Models\PhongChieu;
use App\Models\SuatChieu;
use App\Models\Voucher;
use App\Models\Ve;
use App\Http\Controllers\DonHangController;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiGetResponseTest extends TestCase
{
    use RefreshDatabase;

    private function makeAdmin(array $overrides = []): NhanVien
    {
        $chucVu = ChucVu::create([
            'ten_chuc_vu' => 'Admin',
            'slug_chuc_vu' => 'admin',
            'tinh_trang' => 1,
        ]);

        return NhanVien::create(array_merge([
            'email' => 'admin@test.com',
            'ho_va_ten' => 'Admin Test',
            'password' => '123456',
            'so_dien_thoai' => '0123456789',
            'dia_chi' => 'Test Address',
            'ngay_sinh' => '1990-01-01',
            'tinh_trang' => 1,
            'id_chuc_vu' => $chucVu->id,
            'is_master' => 1,
        ], $overrides));
    }

    private function makeClient(array $overrides = []): KhachHang
    {
        return KhachHang::create(array_merge([
            'ho_va_ten' => 'Client Test',
            'email' => 'client@test.com',
            'so_dien_thoai' => '0909090901',
            'password' => '123456',
            'cccd' => '123456789012',
            'ngay_sinh' => '1990-01-01',
            'is_active' => 1,
            'is_block' => 0,
        ], $overrides));
    }

    public function test_admin_phim_get_data(): void
    {
        Sanctum::actingAs($this->makeAdmin(), ['*'], 'sanctum');

        Phim::create([
            'ten_phim' => 'Phim Test',
            'hinh_anh' => 'test.jpg',
            'dao_dien' => 'Director',
            'dien_vien' => 'Actor',
            'quoc_gia' => 'Viet Nam',
            'nha_san_xuat' => 'Studio',
            'trailer' => 'https://example.com/trailer',
            'ngay_phat_hanh' => '2024-01-01',
            'ngon_ngu' => 'VN',
            'the_loai' => 'Action',
            'thoi_luong' => 120,
            'noi_dung' => 'Noi dung test',
            'tinh_trang' => 2,
        ]);

        $response = $this->getJson('/api/admin/phim/get-data');

        $response->assertOk()
            ->assertJsonStructure(['status', 'message', 'data']);
    }

    public function test_admin_phong_chieu_get_data(): void
    {
        Sanctum::actingAs($this->makeAdmin(), ['*'], 'sanctum');

        PhongChieu::create([
            'ten_phong' => 'Phong 1',
            'hang_ngang' => 10,
            'hang_doc' => 10,
            'tinh_trang' => 1,
        ]);

        $response = $this->getJson('/api/admin/phong-chieu/get-data');

        $response->assertOk()
            ->assertJsonStructure(['status', 'message', 'data']);
    }

    public function test_admin_slide_management_crud(): void
    {
        Sanctum::actingAs($this->makeAdmin(['email' => 'slide-admin@test.com']), ['*'], 'sanctum');

        $createResponse = $this->postJson('/api/admin/slide/add-data', [
            'tieu_de' => 'Slide test',
            'hinh_anh' => 'https://example.com/slide-test.jpg',
            'tinh_trang' => 1,
        ])->assertOk()
            ->assertJson(['status' => true]);

        $slideId = $createResponse->json('data.id');
        $this->assertDatabaseHas('slides', [
            'id' => $slideId,
            'tieu_de' => 'Slide test',
            'tinh_trang' => 1,
        ]);

        $this->getJson('/api/admin/slide/get-data')
            ->assertOk()
            ->assertJsonFragment(['tieu_de' => 'Slide test']);

        $this->postJson('/api/admin/slide/update', [
            'id' => $slideId,
            'tieu_de' => 'Slide da cap nhat',
            'hinh_anh' => 'https://example.com/slide-updated.jpg',
            'tinh_trang' => 1,
        ])->assertOk()
            ->assertJson(['status' => true]);

        $this->postJson('/api/admin/slide/change-status', [
            'id' => $slideId,
        ])->assertOk()
            ->assertJson(['status' => true]);

        $this->assertDatabaseHas('slides', [
            'id' => $slideId,
            'tieu_de' => 'Slide da cap nhat',
            'tinh_trang' => 0,
        ]);

        $this->postJson('/api/admin/slide/delete', [
            'id' => $slideId,
        ])->assertOk()
            ->assertJson(['status' => true]);

        $this->assertDatabaseMissing('slides', [
            'id' => $slideId,
        ]);
    }

    public function test_client_check_token_and_profile(): void
    {
        Sanctum::actingAs($this->makeClient(), ['*'], 'sanctum');

        $this->getJson('/api/client/check-token')
            ->assertOk()
            ->assertJsonStructure(['status', 'ho_ten', 'email']);

        $this->getJson('/api/client/profile/get-data')
            ->assertOk()
            ->assertJsonStructure(['status', 'data' => ['id', 'email', 'ho_va_ten']]);
    }

    public function test_admin_permission_payload_returns_current_permissions(): void
    {
        DB::table('chuc_nangs')->insert([
            ['id' => 1, 'ten_chuc_nang' => 'Quan ly phim', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 7, 'ten_chuc_nang' => 'Bao cao thong ke', 'created_at' => now(), 'updated_at' => now()],
        ]);

        $admin = $this->makeAdmin([
            'email' => 'staff-permission@test.com',
            'is_master' => 0,
        ]);

        PhanQuyen::create([
            'id_chuc_vu' => $admin->id_chuc_vu,
            'id_chuc_nang' => 1,
        ]);

        Sanctum::actingAs($admin, ['*'], 'sanctum');

        $response = $this->getJson('/api/admin/quyen-cua-toi')
            ->assertOk()
            ->assertJson(['status' => true]);

        $this->assertFalse($response->json('data.is_master'));
        $this->assertSame([1], $response->json('data.permission_ids'));
        $this->assertSame(
            ['dashboard', 'don-hang', 'sepay-doi-soat', 'quet-ve'],
            $response->json('data.menu_keys')
        );
        $this->assertNotContains('phim', $response->json('data.menu_keys'));
        $this->assertNotContains('thong-ke', $response->json('data.menu_keys'));
    }

    public function test_manager_permission_payload_uses_granted_permissions_except_sensitive_menu(): void
    {
        DB::table('chuc_vus')->insert([
            'id' => 2,
            'ten_chuc_vu' => 'Quan ly',
            'slug_chuc_vu' => 'quan-ly',
            'tinh_trang' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('chuc_nangs')->insert([
            ['id' => 1, 'ten_chuc_nang' => 'Quan ly phim', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 2, 'ten_chuc_nang' => 'Quan ly suat chieu', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 3, 'ten_chuc_nang' => 'Quan ly nhan vien', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 7, 'ten_chuc_nang' => 'Bao cao thong ke', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 9, 'ten_chuc_nang' => 'Quan tri he thong Master', 'created_at' => now(), 'updated_at' => now()],
        ]);

        $manager = NhanVien::create([
            'email' => 'manager-permission@test.com',
            'ho_va_ten' => 'Manager Permission',
            'password' => '123456',
            'so_dien_thoai' => '0900000001',
            'dia_chi' => 'Manager Address',
            'ngay_sinh' => '1990-01-01',
            'tinh_trang' => 1,
            'id_chuc_vu' => 2,
            'is_master' => 0,
        ]);

        foreach ([1, 2, 3, 7, 9, 15] as $permissionId) {
            PhanQuyen::create([
                'id_chuc_vu' => 2,
                'id_chuc_nang' => $permissionId,
            ]);
        }

        Sanctum::actingAs($manager, ['*'], 'sanctum');

        $response = $this->getJson('/api/admin/quyen-cua-toi')
            ->assertOk()
            ->assertJson([
                'status' => true,
                'data' => [
                    'is_master' => false,
                    'role_id' => 2,
                    'role_name' => 'Quan ly',
                    'is_manager' => true,
                ],
            ]);

        $menuKeys = $response->json('data.menu_keys');
        $this->assertContains('phim', $menuKeys);
        $this->assertContains('suat-chieu', $menuKeys);
        $this->assertContains('nhan-vien', $menuKeys);
        $this->assertContains('thong-ke', $menuKeys);
        $this->assertContains('slide', $menuKeys);
        $this->assertNotContains(9, $response->json('data.permission_ids'));
        $this->assertNotContains('phan-quyen', $menuKeys);
        $this->assertNotContains('audit-log', $menuKeys);
    }

    public function test_master_permission_catalog_only_returns_grantable_real_features(): void
    {
        DB::table('chuc_nangs')->insert([
            ['id' => 1, 'ten_chuc_nang' => 'Quan ly phim', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 9, 'ten_chuc_nang' => 'Quan tri he thong Master', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 12, 'ten_chuc_nang' => 'Quan ly don hang', 'created_at' => now(), 'updated_at' => now()],
        ]);

        Sanctum::actingAs($this->makeAdmin(['email' => 'master-catalog@test.com']), ['*'], 'sanctum');

        $response = $this->getJson('/api/admin/chuc-nang/get-data')
            ->assertOk()
            ->assertJson(['status' => true]);

        $permissionIds = collect($response->json('data'))->pluck('id')->all();

        $this->assertContains(1, $permissionIds);
        $this->assertContains(12, $permissionIds);
        $this->assertContains(15, $permissionIds);
        $this->assertNotContains(9, $permissionIds);
    }

    public function test_master_cannot_grant_master_only_system_permission_to_role(): void
    {
        $master = $this->makeAdmin(['email' => 'master-grant-system@test.com']);

        DB::table('chuc_vus')->insert([
            'id' => 2,
            'ten_chuc_vu' => 'Quan ly',
            'slug_chuc_vu' => 'quan-ly',
            'tinh_trang' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('chuc_nangs')->insert([
            'id' => 9,
            'ten_chuc_nang' => 'Quan tri he thong Master',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Sanctum::actingAs($master, ['*'], 'sanctum');

        $this->postJson('/api/admin/phan-quyen/chi-tiet-phan-quyen/add-data', [
            'id_chuc_vu' => 2,
            'id_chuc_nang' => 9,
        ])->assertStatus(422)
            ->assertJson(['status' => false]);

        $this->assertDatabaseMissing('phan_quyens', [
            'id_chuc_vu' => 2,
            'id_chuc_nang' => 9,
        ]);
    }

    public function test_master_only_system_permission_does_not_authorize_role_catalog_for_non_master(): void
    {
        DB::table('chuc_vus')->insert([
            'id' => 2,
            'ten_chuc_vu' => 'Quan ly',
            'slug_chuc_vu' => 'quan-ly',
            'tinh_trang' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('chuc_nangs')->insert([
            'id' => 9,
            'ten_chuc_nang' => 'Quan tri he thong Master',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $manager = NhanVien::create([
            'email' => 'legacy-system-permission@test.com',
            'ho_va_ten' => 'Legacy System Permission',
            'password' => '123456',
            'so_dien_thoai' => '0900000006',
            'dia_chi' => 'Legacy Address',
            'ngay_sinh' => '1990-01-01',
            'tinh_trang' => 1,
            'id_chuc_vu' => 2,
            'is_master' => 0,
        ]);
        PhanQuyen::create([
            'id_chuc_vu' => 2,
            'id_chuc_nang' => 9,
        ]);

        Sanctum::actingAs($manager, ['*'], 'sanctum');

        $this->getJson('/api/admin/chuc-vu/get-data')
            ->assertOk()
            ->assertJson(['status' => 0]);
    }

    public function test_manager_employee_api_hides_admin_accounts_and_blocks_admin_role_assignment(): void
    {
        DB::table('chuc_vus')->insert([
            ['id' => 1, 'ten_chuc_vu' => 'Admin', 'slug_chuc_vu' => 'admin', 'tinh_trang' => 1, 'created_at' => now(), 'updated_at' => now()],
            ['id' => 2, 'ten_chuc_vu' => 'Quan ly', 'slug_chuc_vu' => 'quan-ly', 'tinh_trang' => 1, 'created_at' => now(), 'updated_at' => now()],
            ['id' => 3, 'ten_chuc_vu' => 'Nhan vien ban ve', 'slug_chuc_vu' => 'nhan-vien-ban-ve', 'tinh_trang' => 1, 'created_at' => now(), 'updated_at' => now()],
        ]);
        DB::table('chuc_nangs')->insert([
            'id' => 3,
            'ten_chuc_nang' => 'Quan ly nhan vien',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        PhanQuyen::create([
            'id_chuc_vu' => 2,
            'id_chuc_nang' => 3,
        ]);

        $manager = NhanVien::create([
            'email' => 'manager-employee@test.com',
            'ho_va_ten' => 'Manager Employee',
            'password' => '123456',
            'so_dien_thoai' => '0900000002',
            'dia_chi' => 'Manager Address',
            'ngay_sinh' => '1990-01-01',
            'tinh_trang' => 1,
            'id_chuc_vu' => 2,
            'is_master' => 0,
        ]);
        NhanVien::create([
            'email' => 'master-hidden@test.com',
            'ho_va_ten' => 'Hidden Master',
            'password' => '123456',
            'so_dien_thoai' => '0900000003',
            'dia_chi' => 'Admin Address',
            'ngay_sinh' => '1990-01-01',
            'tinh_trang' => 1,
            'id_chuc_vu' => 1,
            'is_master' => 1,
        ]);
        NhanVien::create([
            'email' => 'staff-visible@test.com',
            'ho_va_ten' => 'Visible Staff',
            'password' => '123456',
            'so_dien_thoai' => '0900000004',
            'dia_chi' => 'Staff Address',
            'ngay_sinh' => '1990-01-01',
            'tinh_trang' => 1,
            'id_chuc_vu' => 3,
            'is_master' => 0,
        ]);

        Sanctum::actingAs($manager, ['*'], 'sanctum');

        $employeeResponse = $this->getJson('/api/admin/nhan-vien/get-data')
            ->assertOk()
            ->assertJson(['status' => true]);

        $emails = collect($employeeResponse->json('data'))->pluck('email')->all();
        $this->assertContains('staff-visible@test.com', $emails);
        $this->assertNotContains('master-hidden@test.com', $emails);

        $roleResponse = $this->getJson('/api/admin/chuc-vu/get-data')
            ->assertOk()
            ->assertJson(['status' => true]);

        $roleIds = collect($roleResponse->json('data'))->pluck('id')->all();
        $this->assertNotContains(1, $roleIds);
        $this->assertContains(3, $roleIds);

        $this->postJson('/api/admin/nhan-vien/add-data', [
            'email' => 'blocked-admin-role@test.com',
            'ho_va_ten' => 'Blocked Admin Role',
            'password' => '123456',
            'so_dien_thoai' => '0900000005',
            'dia_chi' => 'Blocked Address',
            'ngay_sinh' => '1990-01-01',
            'tinh_trang' => 1,
            'id_chuc_vu' => 1,
        ])->assertStatus(403)
            ->assertJson(['status' => false]);
    }

    public function test_admin_write_action_is_audited_and_sensitive_payload_is_masked(): void
    {
        Sanctum::actingAs($this->makeAdmin(['email' => 'audit-admin@test.com']), ['*'], 'sanctum');

        $this->postJson('/api/admin/profile/update', [
            'ho_va_ten' => 'Audit Admin',
            'so_dien_thoai' => '0909000000',
            'dia_chi' => 'Audit Address',
            'ngay_sinh' => '1990-01-01',
            'avatar' => 'avatar.jpg',
            'token' => 'plain-secret-token',
        ])->assertOk()
            ->assertJson(['status' => true]);

        $log = AuditLog::query()->firstOrFail();

        $this->assertSame('POST', $log->method);
        $this->assertSame('api/admin/profile/update', $log->path);
        $this->assertSame('[FILTERED]', $log->payload['token']);
        $this->assertTrue($log->is_success);
    }

    public function test_audit_log_get_data_is_paginated(): void
    {
        $admin = $this->makeAdmin(['email' => 'audit-page-admin@test.com']);
        Sanctum::actingAs($admin, ['*'], 'sanctum');

        $logs = [];
        for ($index = 1; $index <= 12; $index++) {
            $logs[] = [
                'id_nhan_vien' => $admin->id,
                'ten_nhan_vien' => $admin->ho_va_ten,
                'method' => 'POST',
                'path' => 'api/admin/audit-page-' . $index,
                'action' => 'admin/audit-page-' . $index,
                'ip_address' => '127.0.0.1',
                'payload' => json_encode(['index' => $index]),
                'response_status' => $index % 2 === 0 ? 200 : 500,
                'is_success' => $index % 2 === 0,
                'created_at' => Carbon::parse('2026-06-14 08:00:00')->addMinutes($index),
                'updated_at' => Carbon::parse('2026-06-14 08:00:00')->addMinutes($index),
            ];
        }
        DB::table('audit_logs')->insert($logs);

        $response = $this->getJson('/api/admin/audit-log/get-data?page=2&per_page=5&method=POST')
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('pagination.current_page', 2)
            ->assertJsonPath('pagination.per_page', 5)
            ->assertJsonPath('pagination.total', 12)
            ->assertJsonPath('pagination.last_page', 3)
            ->assertJsonPath('summary.total', 12)
            ->assertJsonPath('summary.success', 6)
            ->assertJsonPath('summary.failed', 6);

        $this->assertCount(5, $response->json('data'));
        $this->assertSame('api/admin/audit-page-7', $response->json('data.0.path'));
    }

    public function test_profile_generates_birthday_voucher_for_member(): void
    {
        $client = $this->makeClient([
            'email' => 'birthday@test.com',
            'so_dien_thoai' => '0909090951',
            'cccd' => '123456789051',
            'ngay_sinh' => Carbon::now('Asia/Ho_Chi_Minh')->subYears(25)->format('Y-m-d'),
        ]);

        Sanctum::actingAs($client, ['*'], 'sanctum');

        $response = $this->getJson('/api/client/profile/get-data')
            ->assertOk()
            ->assertJson(['status' => true]);

        $this->assertSame(1, collect($response->json('data.vouchers'))->where('loai_voucher', 'birthday')->count());
        $this->assertNotNull($client->refresh()->ngay_nhan_voucher_sinh_nhat);
    }

    public function test_client_trang_chu(): void
    {
        $response = $this->getJson('/api/client/trang-chu/get-data');

        $response->assertOk()
            ->assertJsonStructure([
                'status',
                'data_phim',
                'data_bv',
                'data_slide',
            ]);
    }

    public function test_legacy_plain_password_login_is_rehashed(): void
    {
        $admin = $this->makeAdmin(['email' => 'legacy-admin@test.com']);
        DB::table('nhan_viens')->where('id', $admin->id)->update(['password' => '123456']);

        $this->postJson('/api/admin/dang-nhap', [
            'email' => 'legacy-admin@test.com',
            'password' => '123456',
        ])->assertOk()->assertJson(['status' => true]);

        $this->assertTrue(Hash::check('123456', $admin->refresh()->password));

        $client = $this->makeClient(['email' => 'legacy-client@test.com']);
        DB::table('khach_hangs')->where('id', $client->id)->update(['password' => '123456']);

        $this->postJson('/api/client/dang-nhap', [
            'email' => 'legacy-client@test.com',
            'password' => '123456',
        ])->assertOk()->assertJson(['status' => true]);

        $this->assertTrue(Hash::check('123456', $client->refresh()->password));
    }

    public function test_expired_unpaid_order_releases_ticket_and_keeps_cancel_snapshot(): void
    {
        $client = $this->makeClient(['email' => 'expired-order@test.com']);
        $phim = Phim::create([
            'ten_phim' => 'Expired Order Movie',
            'hinh_anh' => 'expired.jpg',
            'dao_dien' => 'Director',
            'dien_vien' => 'Actor',
            'quoc_gia' => 'Viet Nam',
            'nha_san_xuat' => 'Studio',
            'trailer' => 'https://example.com/trailer',
            'ngay_phat_hanh' => '2024-01-01',
            'ngon_ngu' => 'VN',
            'the_loai' => 'Action',
            'thoi_luong' => 120,
            'noi_dung' => 'Noi dung test',
            'tinh_trang' => 2,
        ]);
        $phong = PhongChieu::create([
            'ten_phong' => 'Phong expired',
            'hang_ngang' => 10,
            'hang_doc' => 10,
            'tinh_trang' => 1,
        ]);
        $suatChieu = SuatChieu::create([
            'id_phim' => $phim->id,
            'id_phong_chieu' => $phong->id,
            'ngay_chieu' => Carbon::now('Asia/Ho_Chi_Minh')->addDay()->format('Y-m-d'),
            'thoi_gian_bat_dau' => '09:00:00',
            'thoi_gian_ket_thuc' => '11:00:00',
            'tinh_trang' => 1,
        ]);

        $donHang = DonHang::create([
            'id_khach_hang' => $client->id,
            'ma_don_hang' => 'DHTESTEX',
            'ngay_dat' => Carbon::now('Asia/Ho_Chi_Minh')->subMinutes(31),
            'tien_thuc_nhan' => 50000,
            'tong_tien' => 50000,
            'giam_gia' => 0,
            'is_thanh_toan' => DonHang::CHUA_THANH_TOAN,
            'trang_thai' => DonHang::TRANG_THAI_CHO_THANH_TOAN,
            'id_voucher' => 0,
        ]);

        $ticket = Ve::create([
            'ma_ve' => 'VETESTEX',
            'gia_ve' => 50000,
            'id_don_hang' => $donHang->id,
            'id_suat_chieu' => $suatChieu->id,
            'ten_ghe' => 'A1',
            'ma_loai_ghe' => 'ghe_thuong',
            'tinh_trang' => Ve::CHUA_THANH_TOAN,
            'is_check_in' => 0,
        ]);

        $released = app(DonHangController::class)->capNhatDonQuaHanThanhToan();

        $this->assertSame(1, $released);
        $this->assertTrue($donHang->refresh()->daHuy());
        $this->assertSame(0, (int) $ticket->refresh()->id_don_hang);
        $this->assertSame(Ve::CHUA_THANH_TOAN, (int) $ticket->tinh_trang);
        $this->assertNotEmpty($donHang->du_lieu_ve_huy);
        $this->assertSame('A1', $donHang->du_lieu_ve_huy[0]['ten_ghe']);
    }

    public function test_admin_order_list_moves_expired_unpaid_order_to_cancelled_ticket_list(): void
    {
        Sanctum::actingAs($this->makeAdmin(['email' => 'expired-admin-list@test.com']), ['*'], 'sanctum');

        $client = $this->makeClient([
            'email' => 'expired-admin-client@test.com',
            'so_dien_thoai' => '0909090913',
            'cccd' => '123456789013',
        ]);
        $phim = Phim::create([
            'ten_phim' => 'Expired Admin List Movie',
            'hinh_anh' => 'expired-list.jpg',
            'dao_dien' => 'Director',
            'dien_vien' => 'Actor',
            'quoc_gia' => 'Viet Nam',
            'nha_san_xuat' => 'Studio',
            'trailer' => 'https://example.com/trailer',
            'ngay_phat_hanh' => '2024-01-01',
            'ngon_ngu' => 'VN',
            'the_loai' => 'Action',
            'thoi_luong' => 120,
            'noi_dung' => 'Noi dung test',
            'tinh_trang' => 2,
        ]);
        $phong = PhongChieu::create([
            'ten_phong' => 'Phong expired list',
            'hang_ngang' => 10,
            'hang_doc' => 10,
            'tinh_trang' => 1,
        ]);
        $suatChieu = SuatChieu::create([
            'id_phim' => $phim->id,
            'id_phong_chieu' => $phong->id,
            'ngay_chieu' => Carbon::now('Asia/Ho_Chi_Minh')->addDay()->format('Y-m-d'),
            'thoi_gian_bat_dau' => '09:00:00',
            'thoi_gian_ket_thuc' => '11:00:00',
            'tinh_trang' => 1,
        ]);
        $donHang = DonHang::create([
            'id_khach_hang' => $client->id,
            'ma_don_hang' => 'DHEXPIREDLIST',
            'ngay_dat' => Carbon::now('Asia/Ho_Chi_Minh')->subMinutes(31),
            'tien_thuc_nhan' => 50000,
            'tong_tien' => 50000,
            'giam_gia' => 0,
            'is_thanh_toan' => DonHang::CHUA_THANH_TOAN,
            'trang_thai' => DonHang::TRANG_THAI_CHO_THANH_TOAN,
            'id_voucher' => 0,
        ]);
        $ticket = Ve::create([
            'ma_ve' => 'VEEXPIREDLIST',
            'gia_ve' => 50000,
            'id_don_hang' => $donHang->id,
            'id_suat_chieu' => $suatChieu->id,
            'ten_ghe' => 'B2',
            'ma_loai_ghe' => 'ghe_thuong',
            'tinh_trang' => Ve::CHUA_THANH_TOAN,
            'is_check_in' => 0,
        ]);

        $response = $this->getJson('/api/admin/don-hang/get-data')
            ->assertOk()
            ->assertJson(['status' => true]);

        $activeOrderCodes = collect($response->json('data'))->pluck('ma_don_hang')->all();
        $cancelledTicketCodes = collect($response->json('data_ve_huy'))->pluck('ma_ve')->all();

        $this->assertNotContains('DHEXPIREDLIST', $activeOrderCodes);
        $this->assertContains('VEEXPIREDLIST', $cancelledTicketCodes);
        $this->assertSame(1, $response->json('expired_cancelled_tickets'));
        $this->assertTrue($donHang->refresh()->daHuy());
        $this->assertSame(0, (int) $ticket->refresh()->id_don_hang);
    }

    public function test_client_order_list_moves_expired_unpaid_order_to_cancelled(): void
    {
        $client = $this->makeClient([
            'email' => 'expired-client-list@test.com',
            'so_dien_thoai' => '0909090914',
            'cccd' => '123456789014',
        ]);
        $phim = Phim::create([
            'ten_phim' => 'Expired Client List Movie',
            'hinh_anh' => 'expired-client-list.jpg',
            'dao_dien' => 'Director',
            'dien_vien' => 'Actor',
            'quoc_gia' => 'Viet Nam',
            'nha_san_xuat' => 'Studio',
            'trailer' => 'https://example.com/trailer',
            'ngay_phat_hanh' => '2024-01-01',
            'ngon_ngu' => 'VN',
            'the_loai' => 'Action',
            'thoi_luong' => 120,
            'noi_dung' => 'Noi dung test',
            'tinh_trang' => 2,
        ]);
        $phong = PhongChieu::create([
            'ten_phong' => 'Phong expired client',
            'hang_ngang' => 10,
            'hang_doc' => 10,
            'tinh_trang' => 1,
        ]);
        $suatChieu = SuatChieu::create([
            'id_phim' => $phim->id,
            'id_phong_chieu' => $phong->id,
            'ngay_chieu' => Carbon::now('Asia/Ho_Chi_Minh')->addDay()->format('Y-m-d'),
            'thoi_gian_bat_dau' => '09:00:00',
            'thoi_gian_ket_thuc' => '11:00:00',
            'tinh_trang' => 1,
        ]);
        $donHang = DonHang::create([
            'id_khach_hang' => $client->id,
            'ma_don_hang' => 'DHEXPIREDCLIENT',
            'ngay_dat' => Carbon::now('Asia/Ho_Chi_Minh')->subMinutes(31),
            'tien_thuc_nhan' => 50000,
            'tong_tien' => 50000,
            'giam_gia' => 0,
            'is_thanh_toan' => DonHang::CHUA_THANH_TOAN,
            'trang_thai' => DonHang::TRANG_THAI_CHO_THANH_TOAN,
            'id_voucher' => 0,
        ]);
        $ticket = Ve::create([
            'ma_ve' => 'VEEXPIREDCLIENT',
            'gia_ve' => 50000,
            'id_don_hang' => $donHang->id,
            'id_suat_chieu' => $suatChieu->id,
            'ten_ghe' => 'C3',
            'ma_loai_ghe' => 'ghe_thuong',
            'tinh_trang' => Ve::CHUA_THANH_TOAN,
            'is_check_in' => 0,
        ]);

        Sanctum::actingAs($client, ['*'], 'sanctum');

        $response = $this->getJson('/api/client/don-hang/danh-sach')
            ->assertOk()
            ->assertJson(['status' => true]);

        $order = collect($response->json('data'))->firstWhere('ma_don_hang', 'DHEXPIREDCLIENT');

        $this->assertNotNull($order);
        $this->assertTrue($order['is_da_huy']);
        $this->assertNull($order['han_thanh_toan']);
        $this->assertTrue($donHang->refresh()->daHuy());
        $this->assertSame(0, (int) $ticket->refresh()->id_don_hang);
    }

    public function test_expired_unpaid_order_without_attached_ticket_is_marked_cancelled(): void
    {
        $client = $this->makeClient([
            'email' => 'expired-no-ticket@test.com',
            'so_dien_thoai' => '0909090915',
            'cccd' => '123456789015',
        ]);
        $donHang = DonHang::create([
            'id_khach_hang' => $client->id,
            'ma_don_hang' => 'DHEXPIREDNOTICKET',
            'ngay_dat' => Carbon::now('Asia/Ho_Chi_Minh')->subMinutes(31),
            'tien_thuc_nhan' => 50000,
            'tong_tien' => 50000,
            'giam_gia' => 0,
            'is_thanh_toan' => DonHang::CHUA_THANH_TOAN,
            'trang_thai' => DonHang::TRANG_THAI_CHO_THANH_TOAN,
            'id_voucher' => 0,
        ]);

        app(DonHangController::class)->capNhatDonQuaHanThanhToan();

        $this->assertTrue($donHang->refresh()->daHuy());
    }

    public function test_booking_seat_map_marks_pending_order_as_held_with_countdown(): void
    {
        $holder = $this->makeClient([
            'email' => 'holder@test.com',
            'so_dien_thoai' => '0909090911',
            'cccd' => '123456789011',
        ]);
        $viewer = $this->makeClient([
            'email' => 'viewer@test.com',
            'so_dien_thoai' => '0909090912',
            'cccd' => '123456789012',
        ]);
        $phim = Phim::create([
            'ten_phim' => 'Held Seat Movie',
            'hinh_anh' => 'held.jpg',
            'dao_dien' => 'Director',
            'dien_vien' => 'Actor',
            'quoc_gia' => 'Viet Nam',
            'nha_san_xuat' => 'Studio',
            'trailer' => 'https://example.com/trailer',
            'ngay_phat_hanh' => '2024-01-01',
            'ngon_ngu' => 'VN',
            'the_loai' => 'Action',
            'thoi_luong' => 120,
            'noi_dung' => 'Noi dung test',
            'tinh_trang' => 2,
        ]);
        $phong = PhongChieu::create([
            'ten_phong' => 'Phong held',
            'hang_ngang' => 10,
            'hang_doc' => 10,
            'tinh_trang' => 1,
        ]);
        DB::table('ghes')->insert([
            'ten_ghe' => 'A1',
            'gia_ghe' => '50000',
            'ma_loai_ghe' => 'ghe_thuong',
            'tinh_trang' => 1,
            'id_phong_chieu' => $phong->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $suatChieu = SuatChieu::create([
            'id_phim' => $phim->id,
            'id_phong_chieu' => $phong->id,
            'ngay_chieu' => Carbon::now('Asia/Ho_Chi_Minh')->addDay()->format('Y-m-d'),
            'thoi_gian_bat_dau' => '09:00:00',
            'thoi_gian_ket_thuc' => '11:00:00',
            'tinh_trang' => 1,
        ]);
        $donHang = DonHang::create([
            'id_khach_hang' => $holder->id,
            'ma_don_hang' => 'DHHOLD01',
            'ngay_dat' => Carbon::now('Asia/Ho_Chi_Minh')->subMinutes(5),
            'tien_thuc_nhan' => 50000,
            'tong_tien' => 50000,
            'giam_gia' => 0,
            'is_thanh_toan' => DonHang::CHUA_THANH_TOAN,
            'trang_thai' => DonHang::TRANG_THAI_CHO_THANH_TOAN,
            'id_voucher' => 0,
        ]);
        Ve::create([
            'ma_ve' => 'VEHOLD01',
            'gia_ve' => 50000,
            'id_don_hang' => $donHang->id,
            'id_suat_chieu' => $suatChieu->id,
            'ten_ghe' => 'A1',
            'ma_loai_ghe' => 'ghe_thuong',
            'tinh_trang' => Ve::CHUA_THANH_TOAN,
            'is_check_in' => 0,
        ]);

        Sanctum::actingAs($viewer, ['*'], 'sanctum');

        $response = $this->getJson('/api/client/dat-ve/' . $suatChieu->id)
            ->assertOk()
            ->assertJson(['status' => true]);

        $seat = collect($response->json('data'))->firstWhere('ten_ghe', 'A1');
        $this->assertSame('held', $seat['hold_status']);
        $this->assertFalse($seat['is_hold_by_me']);
        $this->assertGreaterThan(0, $seat['hold_remaining_seconds']);
        $this->assertNotEmpty($seat['hold_expires_at']);
    }

    public function test_second_client_cannot_checkout_held_ticket(): void
    {
        $holder = $this->makeClient([
            'email' => 'holder-2@test.com',
            'so_dien_thoai' => '0909090921',
            'cccd' => '123456789021',
        ]);
        $buyer = $this->makeClient([
            'email' => 'buyer-2@test.com',
            'so_dien_thoai' => '0909090922',
            'cccd' => '123456789022',
        ]);
        $phim = Phim::create([
            'ten_phim' => 'Race Seat Movie',
            'hinh_anh' => 'race.jpg',
            'dao_dien' => 'Director',
            'dien_vien' => 'Actor',
            'quoc_gia' => 'Viet Nam',
            'nha_san_xuat' => 'Studio',
            'trailer' => 'https://example.com/trailer',
            'ngay_phat_hanh' => '2024-01-01',
            'ngon_ngu' => 'VN',
            'the_loai' => 'Action',
            'thoi_luong' => 120,
            'noi_dung' => 'Noi dung test',
            'tinh_trang' => 2,
        ]);
        $phong = PhongChieu::create([
            'ten_phong' => 'Phong race',
            'hang_ngang' => 10,
            'hang_doc' => 10,
            'tinh_trang' => 1,
        ]);
        $suatChieu = SuatChieu::create([
            'id_phim' => $phim->id,
            'id_phong_chieu' => $phong->id,
            'ngay_chieu' => Carbon::now('Asia/Ho_Chi_Minh')->addDay()->format('Y-m-d'),
            'thoi_gian_bat_dau' => '09:00:00',
            'thoi_gian_ket_thuc' => '11:00:00',
            'tinh_trang' => 1,
        ]);
        $donHang = DonHang::create([
            'id_khach_hang' => $holder->id,
            'ma_don_hang' => 'DHRACE01',
            'ngay_dat' => Carbon::now('Asia/Ho_Chi_Minh')->subMinutes(5),
            'tien_thuc_nhan' => 50000,
            'tong_tien' => 50000,
            'giam_gia' => 0,
            'is_thanh_toan' => DonHang::CHUA_THANH_TOAN,
            'trang_thai' => DonHang::TRANG_THAI_CHO_THANH_TOAN,
            'id_voucher' => 0,
        ]);
        $ticket = Ve::create([
            'ma_ve' => 'VERACE01',
            'gia_ve' => 50000,
            'id_don_hang' => $donHang->id,
            'id_suat_chieu' => $suatChieu->id,
            'ten_ghe' => 'A1',
            'ma_loai_ghe' => 'ghe_thuong',
            'tinh_trang' => Ve::CHUA_THANH_TOAN,
            'is_check_in' => 0,
        ]);

        Sanctum::actingAs($buyer, ['*'], 'sanctum');

        $this->postJson('/api/client/dat-ve/thanh-toan', [
            'list_ben_phai' => [
                ['id' => $ticket->id, 'type' => 1],
            ],
        ])->assertOk()
            ->assertJson(['status' => 0]);

        $this->assertSame($donHang->id, (int) $ticket->refresh()->id_don_hang);
    }

    public function test_checkout_groups_service_quantity_and_deducts_inventory(): void
    {
        $buyer = $this->makeClient([
            'email' => 'inventory-buyer@test.com',
            'so_dien_thoai' => '0909090941',
            'cccd' => '123456789041',
        ]);
        $phim = Phim::create([
            'ten_phim' => 'Inventory Movie',
            'hinh_anh' => 'inventory.jpg',
            'dao_dien' => 'Director',
            'dien_vien' => 'Actor',
            'quoc_gia' => 'Viet Nam',
            'nha_san_xuat' => 'Studio',
            'trailer' => 'https://example.com/trailer',
            'ngay_phat_hanh' => '2024-01-01',
            'ngon_ngu' => 'VN',
            'the_loai' => 'Action',
            'thoi_luong' => 120,
            'noi_dung' => 'Noi dung test',
            'tinh_trang' => 2,
        ]);
        $phong = PhongChieu::create([
            'ten_phong' => 'Phong inventory',
            'hang_ngang' => 10,
            'hang_doc' => 10,
            'tinh_trang' => 1,
        ]);
        $suatChieu = SuatChieu::create([
            'id_phim' => $phim->id,
            'id_phong_chieu' => $phong->id,
            'ngay_chieu' => Carbon::now('Asia/Ho_Chi_Minh')->addDay()->format('Y-m-d'),
            'thoi_gian_bat_dau' => '09:00:00',
            'thoi_gian_ket_thuc' => '11:00:00',
            'tinh_trang' => 1,
        ]);
        $ticket = Ve::create([
            'ma_ve' => 'VEINV01',
            'gia_ve' => 50000,
            'id_don_hang' => 0,
            'id_suat_chieu' => $suatChieu->id,
            'ten_ghe' => 'A1',
            'ma_loai_ghe' => 'ghe_thuong',
            'tinh_trang' => Ve::CHUA_THANH_TOAN,
            'is_check_in' => 0,
        ]);
        $dichVu = DichVu::create([
            'ten_dich_vu' => 'Combo Test',
            'loai_dich_vu' => 'combo',
            'hinh_anh' => 'combo.jpg',
            'gia' => 30000,
            'so_luong_ton' => 2,
            'nguong_canh_bao_ton' => 1,
            'can_quan_ly_ton_kho' => true,
            'mo_ta' => 'Combo inventory',
            'tinh_trang' => 1,
        ]);

        Sanctum::actingAs($buyer, ['*'], 'sanctum');

        $response = $this->postJson('/api/client/dat-ve/thanh-toan', [
            'list_ben_phai' => [
                ['id' => $ticket->id, 'type' => 1],
                ['id' => $dichVu->id, 'type' => 2, 'so_luong' => 2],
            ],
        ])->assertOk()
            ->assertJson(['status' => true]);

        $donHang = DonHang::where('ma_don_hang', $response->json('data.ma_don_hang'))->firstOrFail();
        $chiTiet = ChiTietDichVu::where('id_don_hang', $donHang->id)
            ->where('id_dich_vu', $dichVu->id)
            ->firstOrFail();

        $this->assertSame(0, (int) $dichVu->refresh()->so_luong_ton);
        $this->assertSame(2, (int) $chiTiet->so_luong);
        $this->assertSame(60000, (int) $chiTiet->thanh_tien);
        $this->assertSame(110000, (int) $donHang->tong_tien);
    }

    public function test_admin_can_generate_tickets_for_all_active_showtimes_without_duplicates(): void
    {
        Sanctum::actingAs($this->makeAdmin(['email' => 'bulk-ticket-admin@test.com']), ['*'], 'sanctum');

        $phim = Phim::create([
            'ten_phim' => 'Bulk Ticket Movie',
            'hinh_anh' => 'bulk-ticket.jpg',
            'dao_dien' => 'Director',
            'dien_vien' => 'Actor',
            'quoc_gia' => 'Viet Nam',
            'nha_san_xuat' => 'Studio',
            'trailer' => 'https://example.com/trailer',
            'ngay_phat_hanh' => '2024-01-01',
            'ngon_ngu' => 'VN',
            'the_loai' => 'Action',
            'thoi_luong' => 120,
            'noi_dung' => 'Noi dung test',
            'tinh_trang' => 2,
        ]);

        $phong = PhongChieu::create([
            'ten_phong' => 'Phong bulk ticket',
            'hang_ngang' => 1,
            'hang_doc' => 2,
            'tinh_trang' => 1,
        ]);

        DB::table('ghes')->insert([
            [
                'ten_ghe' => 'A1',
                'gia_ghe' => '50000',
                'ma_loai_ghe' => 'ghe_thuong',
                'tinh_trang' => 1,
                'id_phong_chieu' => $phong->id,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'ten_ghe' => 'A2',
                'gia_ghe' => '70000',
                'ma_loai_ghe' => 'ghe_vip',
                'tinh_trang' => 1,
                'id_phong_chieu' => $phong->id,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $ngayChieu = Carbon::now('Asia/Ho_Chi_Minh')->addDay()->format('Y-m-d');
        $activeShowtimeOne = SuatChieu::create([
            'id_phim' => $phim->id,
            'id_phong_chieu' => $phong->id,
            'ngay_chieu' => $ngayChieu,
            'thoi_gian_bat_dau' => '09:00:00',
            'thoi_gian_ket_thuc' => '11:00:00',
            'tinh_trang' => 1,
        ]);
        $activeShowtimeTwo = SuatChieu::create([
            'id_phim' => $phim->id,
            'id_phong_chieu' => $phong->id,
            'ngay_chieu' => $ngayChieu,
            'thoi_gian_bat_dau' => '14:00:00',
            'thoi_gian_ket_thuc' => '16:00:00',
            'tinh_trang' => 1,
        ]);
        $cancelledShowtime = SuatChieu::create([
            'id_phim' => $phim->id,
            'id_phong_chieu' => $phong->id,
            'ngay_chieu' => $ngayChieu,
            'thoi_gian_bat_dau' => '19:00:00',
            'thoi_gian_ket_thuc' => '21:00:00',
            'tinh_trang' => 0,
        ]);

        $this->postJson('/api/admin/suat-chieu/tao-ve-auto-tat-ca')
            ->assertOk()
            ->assertJson([
                'status' => true,
                'data' => [
                    'showtimes' => 2,
                    'created' => 4,
                    'created_showtimes' => 2,
                    'failed_showtimes' => 0,
                ],
            ]);

        $this->assertSame(2, Ve::where('id_suat_chieu', $activeShowtimeOne->id)->count());
        $this->assertSame(2, Ve::where('id_suat_chieu', $activeShowtimeTwo->id)->count());
        $this->assertSame(0, Ve::where('id_suat_chieu', $cancelledShowtime->id)->count());

        $this->postJson('/api/admin/suat-chieu/tao-ve-auto-tat-ca')
            ->assertOk()
            ->assertJson([
                'status' => true,
                'data' => [
                    'showtimes' => 2,
                    'created' => 0,
                    'unchanged_showtimes' => 2,
                ],
            ]);

        $this->assertSame(4, Ve::whereIn('id_suat_chieu', [
            $activeShowtimeOne->id,
            $activeShowtimeTwo->id,
        ])->count());
    }

    public function test_admin_cannot_cancel_showtime_with_paid_ticket_without_refund_flow(): void
    {
        Sanctum::actingAs($this->makeAdmin(['email' => 'cancel-paid-showtime-admin@test.com']), ['*'], 'sanctum');

        $client = $this->makeClient([
            'email' => 'cancel-paid-showtime-client@test.com',
            'so_dien_thoai' => '0909090921',
            'cccd' => '123456789021',
        ]);
        $phim = Phim::create([
            'ten_phim' => 'Paid Showtime Movie',
            'hinh_anh' => 'paid-showtime.jpg',
            'dao_dien' => 'Director',
            'dien_vien' => 'Actor',
            'quoc_gia' => 'Viet Nam',
            'nha_san_xuat' => 'Studio',
            'trailer' => 'https://example.com/trailer',
            'ngay_phat_hanh' => '2024-01-01',
            'ngon_ngu' => 'VN',
            'the_loai' => 'Action',
            'thoi_luong' => 120,
            'noi_dung' => 'Noi dung test',
            'tinh_trang' => 2,
        ]);
        $phong = PhongChieu::create([
            'ten_phong' => 'Phong paid showtime',
            'hang_ngang' => 1,
            'hang_doc' => 1,
            'tinh_trang' => 1,
        ]);
        $suatChieu = SuatChieu::create([
            'id_phim' => $phim->id,
            'id_phong_chieu' => $phong->id,
            'ngay_chieu' => Carbon::now('Asia/Ho_Chi_Minh')->addDay()->format('Y-m-d'),
            'thoi_gian_bat_dau' => '09:00:00',
            'thoi_gian_ket_thuc' => '11:00:00',
            'tinh_trang' => 1,
        ]);
        $donHang = DonHang::create([
            'id_khach_hang' => $client->id,
            'ma_don_hang' => 'DHSHOWTIME1',
            'ngay_dat' => Carbon::now('Asia/Ho_Chi_Minh'),
            'tien_thuc_nhan' => 50000,
            'tong_tien' => 50000,
            'giam_gia' => 0,
            'is_thanh_toan' => DonHang::DA_THANH_TOAN,
            'trang_thai' => DonHang::TRANG_THAI_DA_THANH_TOAN,
            'id_voucher' => 0,
        ]);
        Ve::create([
            'ma_ve' => 'VESHOWTIME1',
            'gia_ve' => 50000,
            'id_don_hang' => $donHang->id,
            'id_suat_chieu' => $suatChieu->id,
            'ten_ghe' => 'A1',
            'ma_loai_ghe' => 'ghe_thuong',
            'tinh_trang' => Ve::DA_THANH_TOAN,
            'is_check_in' => 0,
        ]);

        $this->postJson('/api/admin/suat-chieu/delete', [
            'id' => $suatChieu->id,
        ])->assertStatus(409)
            ->assertJson(['status' => false]);

        $this->assertSame(1, (int) $suatChieu->refresh()->tinh_trang);
    }

    public function test_client_cannot_load_seats_for_cancelled_showtime(): void
    {
        Sanctum::actingAs($this->makeClient([
            'email' => 'cancelled-seatmap-client@test.com',
            'so_dien_thoai' => '0909090922',
            'cccd' => '123456789022',
        ]), ['*'], 'sanctum');

        $phim = Phim::create([
            'ten_phim' => 'Cancelled Seatmap Movie',
            'hinh_anh' => 'cancelled-seatmap.jpg',
            'dao_dien' => 'Director',
            'dien_vien' => 'Actor',
            'quoc_gia' => 'Viet Nam',
            'nha_san_xuat' => 'Studio',
            'trailer' => 'https://example.com/trailer',
            'ngay_phat_hanh' => '2024-01-01',
            'ngon_ngu' => 'VN',
            'the_loai' => 'Action',
            'thoi_luong' => 120,
            'noi_dung' => 'Noi dung test',
            'tinh_trang' => 2,
        ]);
        $phong = PhongChieu::create([
            'ten_phong' => 'Phong cancelled seatmap',
            'hang_ngang' => 1,
            'hang_doc' => 1,
            'tinh_trang' => 1,
        ]);
        DB::table('ghes')->insert([
            'ten_ghe' => 'A1',
            'gia_ghe' => '50000',
            'ma_loai_ghe' => 'ghe_thuong',
            'tinh_trang' => 1,
            'id_phong_chieu' => $phong->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $suatChieu = SuatChieu::create([
            'id_phim' => $phim->id,
            'id_phong_chieu' => $phong->id,
            'ngay_chieu' => Carbon::now('Asia/Ho_Chi_Minh')->addDay()->format('Y-m-d'),
            'thoi_gian_bat_dau' => '09:00:00',
            'thoi_gian_ket_thuc' => '11:00:00',
            'tinh_trang' => 0,
        ]);

        $this->getJson('/api/client/dat-ve/' . $suatChieu->id)
            ->assertStatus(409)
            ->assertJson(['status' => false]);

        $this->assertSame(0, Ve::where('id_suat_chieu', $suatChieu->id)->count());
    }

    public function test_admin_can_manually_match_sepay_transaction_and_mark_order_paid(): void
    {
        Sanctum::actingAs($this->makeAdmin(['email' => 'sepay-admin@test.com']), ['*'], 'sanctum');

        $client = $this->makeClient([
            'email' => 'sepay-client@test.com',
            'so_dien_thoai' => '0909090931',
            'cccd' => '123456789031',
        ]);

        $donHang = DonHang::create([
            'id_khach_hang' => $client->id,
            'ma_don_hang' => 'DHSEPAY1',
            'ngay_dat' => Carbon::now('Asia/Ho_Chi_Minh')->subMinutes(5),
            'tien_thuc_nhan' => 70000,
            'tong_tien' => 70000,
            'giam_gia' => 0,
            'is_thanh_toan' => DonHang::CHUA_THANH_TOAN,
            'trang_thai' => DonHang::TRANG_THAI_CHO_THANH_TOAN,
            'id_voucher' => 0,
        ]);

        $ticket = Ve::create([
            'ma_ve' => 'VESEPAY1',
            'gia_ve' => 70000,
            'id_don_hang' => $donHang->id,
            'id_suat_chieu' => 1,
            'ten_ghe' => 'B1',
            'ma_loai_ghe' => 'ghe_thuong',
            'tinh_trang' => Ve::CHUA_THANH_TOAN,
            'is_check_in' => 0,
        ]);

        $log = LogGiaoDich::create([
            'refNo' => 'SEPAY-REF-1',
            'creditAmount' => 70000,
            'description' => 'Thanh toan DHSEPAY1',
            'transactionDate' => Carbon::now('Asia/Ho_Chi_Minh')->format('Y-m-d H:i:s'),
            'code' => 'DHSEPAY1',
            'match_status' => LogGiaoDich::STATUS_UNMATCHED,
        ]);

        $this->postJson('/api/admin/sepay/doi-soat/khop-thu-cong', [
            'id' => $log->id,
            'ma_don_hang' => 'DHSEPAY1',
        ])->assertOk()
            ->assertJson(['status' => true]);

        $this->assertTrue($donHang->refresh()->daThanhToan());
        $this->assertSame(Ve::DA_THANH_TOAN, (int) $ticket->refresh()->tinh_trang);
        $this->assertSame(LogGiaoDich::STATUS_MANUAL_MATCHED, $log->refresh()->match_status);
        $this->assertSame(0, (int) $log->amount_difference);
        $this->assertSame(7, (int) $client->refresh()->diem_tich_luy);
        $this->assertSame(70000, (int) $client->tong_chi_tieu);
    }

    public function test_sepay_get_data_reconciles_pending_paid_transaction_within_hold_window(): void
    {
        Sanctum::actingAs($this->makeAdmin(['email' => 'sepay-backfill-admin@test.com']), ['*'], 'sanctum');

        $client = $this->makeClient([
            'email' => 'sepay-backfill-client@test.com',
            'so_dien_thoai' => '0909090933',
            'cccd' => '123456789033',
        ]);

        $orderTime = Carbon::now('Asia/Ho_Chi_Minh')->subMinutes(40);
        $paidAt = $orderTime->copy()->addMinutes(20);

        $donHang = DonHang::create([
            'id_khach_hang' => $client->id,
            'ma_don_hang' => 'DHSEPAY3',
            'ngay_dat' => $orderTime,
            'tien_thuc_nhan' => 85000,
            'tong_tien' => 85000,
            'giam_gia' => 0,
            'is_thanh_toan' => DonHang::CHUA_THANH_TOAN,
            'trang_thai' => DonHang::TRANG_THAI_CHO_THANH_TOAN,
            'id_voucher' => 0,
        ]);

        $ticket = Ve::create([
            'ma_ve' => 'VESEPAY3',
            'gia_ve' => 85000,
            'id_don_hang' => $donHang->id,
            'id_suat_chieu' => 1,
            'ten_ghe' => 'B3',
            'ma_loai_ghe' => 'ghe_thuong',
            'tinh_trang' => Ve::CHUA_THANH_TOAN,
            'is_check_in' => 0,
        ]);

        DB::table('ves')->where('id', $ticket->id)->update([
            'created_at' => $orderTime,
            'updated_at' => $orderTime,
        ]);

        $log = LogGiaoDich::create([
            'refNo' => 'SEPAY-REF-3',
            'creditAmount' => 85000,
            'description' => 'Thanh toan DHSEPAY3',
            'transactionDate' => $paidAt->format('Y-m-d H:i:s'),
            'code' => 'DHSEPAY3',
            'match_status' => LogGiaoDich::STATUS_UNMATCHED,
        ]);

        $this->getJson('/api/admin/sepay/doi-soat/get-data')
            ->assertOk()
            ->assertJson(['status' => true, 'reconciled_count' => 1]);

        $this->assertTrue($donHang->refresh()->daThanhToan());
        $this->assertSame(Ve::DA_THANH_TOAN, (int) $ticket->refresh()->tinh_trang);
        $this->assertSame(LogGiaoDich::STATUS_MATCHED, $log->refresh()->match_status);
        $this->assertSame(0, (int) $log->amount_difference);
    }

    public function test_sepay_reconciles_order_cancelled_by_late_scan_when_transaction_was_within_hold_window(): void
    {
        Sanctum::actingAs($this->makeAdmin(['email' => 'sepay-restore-admin@test.com']), ['*'], 'sanctum');

        $client = $this->makeClient([
            'email' => 'sepay-restore-client@test.com',
            'so_dien_thoai' => '0909090934',
            'cccd' => '123456789034',
        ]);

        $phim = Phim::create([
            'ten_phim' => 'Restore Movie',
            'hinh_anh' => 'restore.jpg',
            'dao_dien' => 'Director',
            'dien_vien' => 'Actor',
            'quoc_gia' => 'Viet Nam',
            'nha_san_xuat' => 'Studio',
            'trailer' => 'https://example.com/trailer',
            'ngay_phat_hanh' => '2024-01-01',
            'ngon_ngu' => 'VN',
            'the_loai' => 'Action',
            'thoi_luong' => 120,
            'noi_dung' => 'Noi dung test',
            'tinh_trang' => 2,
        ]);
        $phong = PhongChieu::create([
            'ten_phong' => 'Phong restore',
            'hang_ngang' => 1,
            'hang_doc' => 1,
            'tinh_trang' => 1,
        ]);
        $suatChieu = SuatChieu::create([
            'id_phim' => $phim->id,
            'id_phong_chieu' => $phong->id,
            'ngay_chieu' => Carbon::now('Asia/Ho_Chi_Minh')->addDay()->format('Y-m-d'),
            'thoi_gian_bat_dau' => '09:00:00',
            'thoi_gian_ket_thuc' => '11:00:00',
            'tinh_trang' => 1,
        ]);

        $orderTime = Carbon::now('Asia/Ho_Chi_Minh')->subMinutes(40);
        $paidAt = $orderTime->copy()->addMinutes(20);

        $donHang = DonHang::create([
            'id_khach_hang' => $client->id,
            'ma_don_hang' => 'DHRESTORE1',
            'ngay_dat' => $orderTime,
            'tien_thuc_nhan' => 95000,
            'tong_tien' => 95000,
            'giam_gia' => 0,
            'is_thanh_toan' => DonHang::CHUA_THANH_TOAN,
            'trang_thai' => DonHang::TRANG_THAI_CHO_THANH_TOAN,
            'id_voucher' => 0,
        ]);

        $ticket = Ve::create([
            'ma_ve' => 'VERESTORE1',
            'gia_ve' => 95000,
            'id_don_hang' => $donHang->id,
            'id_suat_chieu' => $suatChieu->id,
            'ten_ghe' => 'A1',
            'ma_loai_ghe' => 'ghe_thuong',
            'tinh_trang' => Ve::CHUA_THANH_TOAN,
            'is_check_in' => 0,
        ]);
        DB::table('ves')->where('id', $ticket->id)->update([
            'created_at' => $orderTime,
            'updated_at' => $orderTime,
        ]);

        app(DonHangController::class)->capNhatDonQuaHanThanhToan();
        $this->assertTrue($donHang->refresh()->daHuy());
        $this->assertSame(0, (int) $ticket->refresh()->id_don_hang);

        $log = LogGiaoDich::create([
            'refNo' => 'SEPAY-REF-RESTORE-1',
            'creditAmount' => 95000,
            'description' => 'Thanh toan DHRESTORE1',
            'transactionDate' => $paidAt->format('Y-m-d H:i:s'),
            'code' => 'DHRESTORE1',
            'match_status' => LogGiaoDich::STATUS_UNMATCHED,
        ]);

        $this->getJson('/api/admin/sepay/doi-soat/get-data')
            ->assertOk()
            ->assertJson(['status' => true, 'reconciled_count' => 1]);

        $this->assertTrue($donHang->refresh()->daThanhToan());
        $this->assertSame(Ve::DA_THANH_TOAN, (int) $ticket->refresh()->tinh_trang);
        $this->assertSame($donHang->id, (int) $ticket->id_don_hang);
        $this->assertSame(LogGiaoDich::STATUS_MATCHED, $log->refresh()->match_status);
    }

    public function test_admin_manual_sepay_match_rejects_wrong_amount_without_override(): void
    {
        Sanctum::actingAs($this->makeAdmin(['email' => 'sepay-admin-2@test.com']), ['*'], 'sanctum');

        $client = $this->makeClient([
            'email' => 'sepay-client-2@test.com',
            'so_dien_thoai' => '0909090932',
            'cccd' => '123456789032',
        ]);

        $donHang = DonHang::create([
            'id_khach_hang' => $client->id,
            'ma_don_hang' => 'DHSEPAY2',
            'ngay_dat' => Carbon::now('Asia/Ho_Chi_Minh')->subMinutes(5),
            'tien_thuc_nhan' => 90000,
            'tong_tien' => 90000,
            'giam_gia' => 0,
            'is_thanh_toan' => DonHang::CHUA_THANH_TOAN,
            'trang_thai' => DonHang::TRANG_THAI_CHO_THANH_TOAN,
            'id_voucher' => 0,
        ]);

        $log = LogGiaoDich::create([
            'refNo' => 'SEPAY-REF-2',
            'creditAmount' => 80000,
            'description' => 'Thanh toan DHSEPAY2 thieu tien',
            'transactionDate' => Carbon::now('Asia/Ho_Chi_Minh')->format('Y-m-d H:i:s'),
            'code' => 'DHSEPAY2',
            'match_status' => LogGiaoDich::STATUS_UNMATCHED,
        ]);

        $this->postJson('/api/admin/sepay/doi-soat/khop-thu-cong', [
            'id' => $log->id,
            'ma_don_hang' => 'DHSEPAY2',
        ])->assertStatus(422)
            ->assertJson(['status' => false]);

        $this->assertFalse($donHang->refresh()->daThanhToan());
        $this->assertSame(LogGiaoDich::STATUS_WRONG_AMOUNT, $log->refresh()->match_status);
        $this->assertSame(-10000, (int) $log->amount_difference);
    }

    public function test_dashboard_total_revenue_is_ticket_and_service_revenue_from_paid_sales(): void
    {
        Sanctum::actingAs($this->makeAdmin(['email' => 'dashboard-revenue-admin@test.com']), ['*'], 'sanctum');

        $now = Carbon::now('Asia/Ho_Chi_Minh');
        $client = $this->makeClient([
            'email' => 'dashboard-revenue-client@test.com',
            'so_dien_thoai' => '0909090971',
            'cccd' => '123456789071',
        ]);

        $phim = Phim::create([
            'ten_phim' => 'Dashboard Revenue Movie',
            'hinh_anh' => 'dashboard-revenue.jpg',
            'dao_dien' => 'Director',
            'dien_vien' => 'Actor',
            'quoc_gia' => 'Viet Nam',
            'nha_san_xuat' => 'Studio',
            'trailer' => 'https://example.com/trailer',
            'ngay_phat_hanh' => '2024-01-01',
            'ngon_ngu' => 'VN',
            'the_loai' => 'Action',
            'thoi_luong' => 120,
            'noi_dung' => 'Noi dung test',
            'tinh_trang' => 2,
        ]);

        $phong = PhongChieu::create([
            'ten_phong' => 'Phong dashboard revenue',
            'hang_ngang' => 10,
            'hang_doc' => 10,
            'tinh_trang' => 1,
        ]);

        $suatChieu = SuatChieu::create([
            'id_phim' => $phim->id,
            'id_phong_chieu' => $phong->id,
            'ngay_chieu' => $now->toDateString(),
            'thoi_gian_bat_dau' => '09:00:00',
            'thoi_gian_ket_thuc' => '11:00:00',
            'tinh_trang' => 1,
        ]);

        $dichVu = DichVu::create([
            'ten_dich_vu' => 'Combo Dashboard',
            'hinh_anh' => 'combo.jpg',
            'gia' => 25000,
            'mo_ta' => 'Combo test',
            'tinh_trang' => 1,
        ]);

        $paidOrder = DonHang::create([
            'id_khach_hang' => $client->id,
            'ma_don_hang' => 'DHDASHREV1',
            'ngay_dat' => $now,
            'tien_thuc_nhan' => 90000,
            'tong_tien' => 120000,
            'giam_gia' => 30000,
            'is_thanh_toan' => DonHang::DA_THANH_TOAN,
            'trang_thai' => DonHang::TRANG_THAI_DA_THANH_TOAN,
            'id_voucher' => 0,
        ]);

        $unpaidOrder = DonHang::create([
            'id_khach_hang' => $client->id,
            'ma_don_hang' => 'DHDASHREV2',
            'ngay_dat' => $now,
            'tien_thuc_nhan' => 99999,
            'tong_tien' => 199998,
            'giam_gia' => 0,
            'is_thanh_toan' => DonHang::CHUA_THANH_TOAN,
            'trang_thai' => DonHang::TRANG_THAI_CHO_THANH_TOAN,
            'id_voucher' => 0,
        ]);

        Ve::create([
            'ma_ve' => 'VEDASHREV1',
            'gia_ve' => 70000,
            'id_don_hang' => $paidOrder->id,
            'id_suat_chieu' => $suatChieu->id,
            'ten_ghe' => 'A1',
            'ma_loai_ghe' => 'ghe_thuong',
            'tinh_trang' => Ve::DA_THANH_TOAN,
            'is_check_in' => 0,
        ]);

        Ve::create([
            'ma_ve' => 'VEDASHREV2',
            'gia_ve' => 99999,
            'id_don_hang' => $unpaidOrder->id,
            'id_suat_chieu' => $suatChieu->id,
            'ten_ghe' => 'A2',
            'ma_loai_ghe' => 'ghe_thuong',
            'tinh_trang' => Ve::DA_THANH_TOAN,
            'is_check_in' => 0,
        ]);

        ChiTietDichVu::create([
            'id_don_hang' => $paidOrder->id,
            'id_dich_vu' => $dichVu->id,
            'so_luong' => 2,
            'don_gia' => 25000,
            'thanh_tien' => 50000,
            'trang_thai_chuan_bi' => ChiTietDichVu::CHO_CHUAN_BI,
        ]);

        ChiTietDichVu::create([
            'id_don_hang' => $unpaidOrder->id,
            'id_dich_vu' => $dichVu->id,
            'so_luong' => 2,
            'don_gia' => 50000,
            'thanh_tien' => 100000,
            'trang_thai_chuan_bi' => ChiTietDichVu::CHO_CHUAN_BI,
        ]);

        $response = $this->getJson('/api/admin/dashboard/get-data')
            ->assertOk()
            ->assertJson(['status' => true]);

        $this->assertSame(120000, $response->json('data.summary.total_revenue'));
        $this->assertSame(120000, $response->json('data.summary.today_revenue'));
        $this->assertSame(120000, $response->json('data.summary.week_revenue'));
        $this->assertSame(1, $response->json('data.summary.today_tickets'));

        $todayRevenue = collect($response->json('data.revenue_week'))
            ->firstWhere('date', $now->toDateString());

        $this->assertSame(120000, $todayRevenue['revenue']);
    }

    public function test_deep_operations_report_counts_only_paid_orders_and_tickets(): void
    {
        Sanctum::actingAs($this->makeAdmin(['email' => 'report-admin@test.com']), ['*'], 'sanctum');

        $client = $this->makeClient([
            'email' => 'report-client@test.com',
            'so_dien_thoai' => '0909090961',
            'cccd' => '123456789061',
        ]);

        $phim = Phim::create([
            'ten_phim' => 'Report Movie',
            'hinh_anh' => 'report.jpg',
            'dao_dien' => 'Director',
            'dien_vien' => 'Actor',
            'quoc_gia' => 'Viet Nam',
            'nha_san_xuat' => 'Studio',
            'trailer' => 'https://example.com/trailer',
            'ngay_phat_hanh' => '2024-01-01',
            'ngon_ngu' => 'VN',
            'the_loai' => 'Action',
            'thoi_luong' => 120,
            'noi_dung' => 'Noi dung test',
            'tinh_trang' => 2,
        ]);

        $phong = PhongChieu::create([
            'ten_phong' => 'Phong report',
            'hang_ngang' => 1,
            'hang_doc' => 2,
            'tinh_trang' => 1,
        ]);

        DB::table('ghes')->insert([
            [
                'ten_ghe' => 'A1',
                'gia_ghe' => '50000',
                'ma_loai_ghe' => 'ghe_thuong',
                'tinh_trang' => 1,
                'id_phong_chieu' => $phong->id,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'ten_ghe' => 'A2',
                'gia_ghe' => '50000',
                'ma_loai_ghe' => 'ghe_thuong',
                'tinh_trang' => 1,
                'id_phong_chieu' => $phong->id,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $suatChieu = SuatChieu::create([
            'id_phim' => $phim->id,
            'id_phong_chieu' => $phong->id,
            'ngay_chieu' => Carbon::now('Asia/Ho_Chi_Minh')->toDateString(),
            'thoi_gian_bat_dau' => '09:00:00',
            'thoi_gian_ket_thuc' => '11:00:00',
            'tinh_trang' => 1,
        ]);

        $voucher = Voucher::create([
            'ma_code' => 'REPORT10',
            'thoi_gian_bat_dau' => Carbon::now('Asia/Ho_Chi_Minh')->subDay(),
            'thoi_gian_ket_thuc' => Carbon::now('Asia/Ho_Chi_Minh')->addDay(),
            'so_giam_gia' => 10,
            'so_tien_toi_da' => 10000,
            'so_tien_giam_gia' => 0,
            'tinh_trang' => 1,
        ]);

        $paidOrder = DonHang::create([
            'id_khach_hang' => $client->id,
            'ma_don_hang' => 'DHREPORT1',
            'ngay_dat' => Carbon::now('Asia/Ho_Chi_Minh'),
            'tien_thuc_nhan' => 40000,
            'tong_tien' => 50000,
            'giam_gia' => 10000,
            'is_thanh_toan' => DonHang::DA_THANH_TOAN,
            'trang_thai' => DonHang::TRANG_THAI_DA_THANH_TOAN,
            'id_voucher' => $voucher->id,
        ]);

        $unpaidOrder = DonHang::create([
            'id_khach_hang' => $client->id,
            'ma_don_hang' => 'DHREPORT2',
            'ngay_dat' => Carbon::now('Asia/Ho_Chi_Minh'),
            'tien_thuc_nhan' => 50000,
            'tong_tien' => 50000,
            'giam_gia' => 0,
            'is_thanh_toan' => DonHang::CHUA_THANH_TOAN,
            'trang_thai' => DonHang::TRANG_THAI_CHO_THANH_TOAN,
            'id_voucher' => 0,
        ]);

        Ve::create([
            'ma_ve' => 'VEREPORT1',
            'gia_ve' => 50000,
            'id_don_hang' => $paidOrder->id,
            'id_suat_chieu' => $suatChieu->id,
            'ten_ghe' => 'A1',
            'ma_loai_ghe' => 'ghe_thuong',
            'tinh_trang' => Ve::DA_THANH_TOAN,
            'is_check_in' => 0,
        ]);

        Ve::create([
            'ma_ve' => 'VEREPORT2',
            'gia_ve' => 50000,
            'id_don_hang' => $unpaidOrder->id,
            'id_suat_chieu' => $suatChieu->id,
            'ten_ghe' => 'A2',
            'ma_loai_ghe' => 'ghe_thuong',
            'tinh_trang' => Ve::CHUA_THANH_TOAN,
            'is_check_in' => 0,
        ]);

        $response = $this->postJson('/api/admin/thong-ke/van-hanh-sau', [
            'begin' => Carbon::now('Asia/Ho_Chi_Minh')->subDay()->toDateString(),
            'end' => Carbon::now('Asia/Ho_Chi_Minh')->toDateString(),
        ])->assertOk()
            ->assertJson(['status' => true]);

        $this->assertSame(2, $response->json('data.summary.tong_ghe'));
        $this->assertSame(1, $response->json('data.summary.ghe_da_ban'));
        $this->assertSame(50, (int) $response->json('data.summary.ty_le_lap_day'));
        $this->assertSame(50000, $response->json('data.summary.doanh_thu_ve'));
        $this->assertSame(10000, $response->json('data.summary.tong_giam_gia_voucher'));
        $this->assertSame(1, $response->json('data.revenue_by_movie.0.so_ve'));
    }
}
