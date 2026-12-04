<?php

namespace Tests\Feature;

use App\Models\KhachHang;
use App\Models\NhanVien;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AccountQaValidationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-11-15 12:00', 'Asia/Ho_Chi_Minh'));
        Mail::fake();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_registration_rejects_duplicate_phone_and_identity_number(): void
    {
        $existing = $this->customer();
        foreach (['so_dien_thoai', 'cccd'] as $field) {
            $this->postJson('/api/client/dang-ky', array_replace($this->registration(), [$field => $existing->$field]))
                ->assertUnprocessable()->assertJsonValidationErrors($field);
        }
        $this->assertDatabaseCount('khach_hangs', 1);
        Mail::assertNothingSent();
    }

    public function test_registration_rejects_non_letter_names_and_password_edge_spaces(): void
    {
        foreach (['Nguyen2 Van3', 'Tên $ai'] as $name) {
            $this->postJson('/api/client/dang-ky', array_replace($this->registration(), ['ho_va_ten' => $name]))
                ->assertUnprocessable()->assertJsonValidationErrors('ho_va_ten');
        }
        foreach ([' fixture-pass', 'fixture-pass '] as $password) {
            $response = $this->postJson('/api/client/dang-ky', array_replace($this->registration(), [
                'password' => $password, 're_password' => $password,
            ]))->assertUnprocessable()->assertJsonValidationErrors('password');
            $this->assertStringContainsString('khoảng trắng', $response->json('errors.password.0'));
        }
        $this->assertDatabaseCount('khach_hangs', 0);
    }

    public function test_registration_trims_phone_and_identity_number_before_validation_and_storage(): void
    {
        $input = $this->registration();
        $this->postJson('/api/client/dang-ky', array_replace($input, [
            'so_dien_thoai' => '  '.$input['so_dien_thoai'].'  ', 'cccd' => '  '.$input['cccd'].'  ',
        ]))->assertOk()->assertJsonPath('status', true);
        $this->assertDatabaseHas('khach_hangs', ['email' => $input['email'],
            'so_dien_thoai' => $input['so_dien_thoai'], 'cccd' => $input['cccd']]);
    }

    public function test_profile_rejects_future_birthday_and_invalid_phones_without_mutation(): void
    {
        $customer = $this->customer();
        Sanctum::actingAs($customer);
        $original = $customer->fresh()->getAttributes();
        $input = ['ho_va_ten' => $customer->ho_va_ten, 'so_dien_thoai' => $customer->so_dien_thoai, 'ngay_sinh' => '1999-01-01'];
        $this->postJson('/api/client/profile/update', array_replace($input, ['ngay_sinh' => '2026-11-16']))
            ->assertUnprocessable()->assertJsonValidationErrors('ngay_sinh');
        foreach (['abcdefghij', '09!1234567', '09123'] as $phone) {
            $this->postJson('/api/client/profile/update', array_replace($input, ['so_dien_thoai' => $phone]))
                ->assertUnprocessable()->assertJsonValidationErrors('so_dien_thoai');
        }
        $this->assertSame($original, $customer->fresh()->getAttributes());
    }

    public function test_password_change_rejects_short_or_edge_spaced_new_password_and_keeps_hash(): void
    {
        $customer = $this->customer();
        Sanctum::actingAs($customer);
        $hash = $customer->getRawOriginal('password');
        foreach (['abcde', ' fixture-new', 'fixture-new '] as $password) {
            $this->postJson('/api/client/doi-mat-khau', ['password' => 'fixture-old-pass',
                'new_password' => $password, 'confirm_password' => $password])
                ->assertUnprocessable()->assertJsonValidationErrors('new_password');
        }
        $this->assertSame($hash, $customer->fresh()->getRawOriginal('password'));
    }

    public function test_password_longer_than_twelve_remains_supported_pending_policy_decision(): void
    {
        $customer = $this->customer();
        Sanctum::actingAs($customer);
        $this->postJson('/api/client/doi-mat-khau', ['password' => 'fixture-old-pass',
            'new_password' => 'fixture-long-new-pass', 'confirm_password' => 'fixture-long-new-pass'])
            ->assertOk()->assertJsonPath('status', 1);
        $this->assertTrue(Hash::check('fixture-long-new-pass', $customer->fresh()->getRawOriginal('password')));
    }

    public function test_staff_creation_rejects_invalid_name_and_phone(): void
    {
        $role = DB::table('chuc_vus')->insertGetId(['ten_chuc_vu' => 'QA Admin', 'slug_chuc_vu' => 'admin']);
        $admin = NhanVien::create(['ho_va_ten' => 'Quản Trị', 'email' => 'qa-admin@example.invalid',
            'password' => 'fixture-old-pass', 'id_chuc_vu' => $role, 'tinh_trang' => 1, 'is_master' => 1]);
        Sanctum::actingAs($admin);
        $input = ['ho_va_ten' => 'Nhân Viên', 'email' => 'qa-staff@example.invalid', 'password' => 'fixture-new-pass',
            'so_dien_thoai' => '0987654321', 'id_chuc_vu' => $role, 'tinh_trang' => 1];
        foreach ([['ho_va_ten' => 'Nhan2 Vien'], ['ho_va_ten' => 'nhân viên'], ['so_dien_thoai' => 'abcdefghij']] as $invalid) {
            $this->postJson('/api/admin/nhan-vien/add-data', array_replace($input, $invalid))
                ->assertUnprocessable()->assertJsonValidationErrors(array_keys($invalid));
        }
        $this->assertDatabaseCount('nhan_viens', 1);
    }

    private function registration(): array
    {
        return ['ho_va_ten' => 'Khách Thử', 'email' => 'qa-new@example.invalid', 'so_dien_thoai' => '0987654321',
            'cccd' => '123456789012', 'password' => 'fixture-new-pass', 're_password' => 'fixture-new-pass', 'ngay_sinh' => '1999-01-01'];
    }

    private function customer(): KhachHang
    {
        return KhachHang::create(array_replace($this->registration(), ['email' => 'qa-existing@example.invalid',
            'so_dien_thoai' => '0912345678', 'cccd' => '999999999999', 'password' => 'fixture-old-pass', 'is_active' => 1, 'is_block' => 0]));
    }
}
