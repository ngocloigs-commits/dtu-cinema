<?php

namespace Tests\Feature;

use App\Models\KhachHang;
use App\Services\GoogleIdTokenVerifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class GoogleCustomerAuthTest extends TestCase
{
    use RefreshDatabase;

    private string $nonce;

    protected function setUp(): void
    {
        parent::setUp();
        config(['google_auth.client_id' => 'test.apps.googleusercontent.com',
            'google_auth.allowed_origins' => ['http://localhost:5173'],
            'google_auth.cookie_secure' => false]);
        $this->withHeaders(['Origin' => 'http://localhost:5173', 'X-Requested-With' => 'XMLHttpRequest']);
        $this->withCredentials();
    }

    private function start(array $claims = []): void
    {
        $response = $this->getJson('/api/client/auth/google/challenge')->assertOk();
        $this->nonce = $response->json('nonce');
        $response->assertCookie('cinema_google_challenge');
        $this->withUnencryptedCookie('cinema_google_challenge', $this->nonce);
        $this->mock(GoogleIdTokenVerifier::class, function ($mock) use ($claims) {
            $mock->shouldReceive('verify')->andReturn(array_replace([
                'sub' => 'google-sub-123', 'email' => 'google@example.invalid',
                'email_verified' => true, 'name' => 'Khách Google', 'nonce' => $this->nonce,
            ], $claims));
        });
    }

    private function customer(array $attributes = []): KhachHang
    {
        return KhachHang::create(array_replace([
            'ho_va_ten' => 'Khách Thử', 'email' => 'google@example.invalid',
            'password' => 'fixture-secret', 'is_active' => 1, 'is_block' => 0,
        ], $attributes));
    }

    public function test_new_google_account_requires_profile_then_issues_http_only_cookie_without_token_json(): void
    {
        $this->start();
        $pending = $this->postJson('/api/client/auth/google', ['credential' => 'signed-token'])
            ->assertStatus(202)->assertJsonPath('next', 'register');
        $this->assertDatabaseCount('khach_hangs', 0);
        $response = $this->postJson('/api/client/auth/google/register', [
            'flow_token' => $pending->json('flow_token'), 'ho_va_ten' => 'Khách Google',
            'so_dien_thoai' => '0987654321', 'cccd' => '123456789012',
            'ngay_sinh' => '1999-01-01', 'dong_y_dieu_khoan' => true,
        ])->assertOk()->assertJsonPath('session', 'cookie')->assertJsonMissingPath('token');
        $this->assertDatabaseHas('khach_hangs', ['google_id' => 'google-sub-123']);
        $cookie = collect($response->headers->getCookies())->first(fn ($cookie) => $cookie->getName() === 'cinema_client_session');
        $this->assertTrue($cookie->isHttpOnly());
        $this->assertSame('/api/client', $cookie->getPath());
        $this->withUnencryptedCookie('cinema_client_session', $cookie->getValue());
        $this->getJson('/api/client/check-token')->assertOk()->assertJsonPath('status', true);
        $this->getJson('/api/client/profile/get-data')->assertOk()->assertJsonPath('status', true);
    }

    public function test_google_registration_validates_age_unique_data_and_consent(): void
    {
        $this->start();
        $flow = $this->postJson('/api/client/auth/google', ['credential' => 'signed-token'])->json('flow_token');
        $this->customer(['email' => 'other@example.invalid', 'so_dien_thoai' => '0987654321', 'cccd' => '123456789012']);
        $this->postJson('/api/client/auth/google/register', [
            'flow_token' => $flow, 'ho_va_ten' => 'Khách Google', 'so_dien_thoai' => '0987654321',
            'cccd' => '123456789012', 'ngay_sinh' => now()->subYears(12)->toDateString(), 'dong_y_dieu_khoan' => false,
        ])->assertUnprocessable()->assertJsonValidationErrors(['so_dien_thoai', 'cccd', 'ngay_sinh', 'dong_y_dieu_khoan']);
        $this->assertDatabaseCount('khach_hangs', 1);
    }

    public function test_existing_email_requires_password_before_linking_and_rejects_flow_replay(): void
    {
        $customer = $this->customer();
        $this->start();
        $flow = $this->postJson('/api/client/auth/google', ['credential' => 'signed-token'])
            ->assertStatus(409)->assertJsonPath('next', 'link')->json('flow_token');
        $this->assertNull($customer->fresh()->google_id);
        $this->postJson('/api/client/auth/google/link', ['flow_token' => $flow, 'password' => 'wrong'])
            ->assertUnprocessable()->assertJsonValidationErrors('password');
        $this->postJson('/api/client/auth/google/link', ['flow_token' => $flow, 'password' => 'fixture-secret'])
            ->assertOk()->assertJsonPath('session', 'cookie');
        $this->assertSame('google-sub-123', $customer->fresh()->google_id);
        $this->postJson('/api/client/auth/google/link', ['flow_token' => $flow, 'password' => 'fixture-secret'])
            ->assertStatus(410);
    }

    public function test_linked_google_customer_signs_in_but_nonce_cannot_be_replayed(): void
    {
        $this->customer(['google_id' => 'google-sub-123']);
        $this->start();
        $this->postJson('/api/client/auth/google', ['credential' => 'signed-token'])
            ->assertOk()->assertJsonPath('session', 'cookie')->assertJsonMissingPath('token');
        $this->postJson('/api/client/auth/google', ['credential' => 'signed-token'])->assertStatus(401);
        $this->assertDatabaseCount('personal_access_tokens', 1);
    }

    public function test_blocked_or_inactive_customers_cannot_sign_in_or_link(): void
    {
        foreach ([['is_block' => 1], ['is_active' => 0]] as $state) {
            KhachHang::query()->delete();
            $this->customer(array_replace(['google_id' => 'google-sub-123'], $state));
            $this->start();
            $this->postJson('/api/client/auth/google', ['credential' => 'signed-token'])->assertForbidden();
        }
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_invalid_claims_missing_nonce_and_foreign_origin_are_rejected(): void
    {
        $this->start(['nonce' => 'not-the-challenge']);
        $this->postJson('/api/client/auth/google', ['credential' => 'signed-token'])->assertUnauthorized();
        $this->start(['email_verified' => false]);
        $this->postJson('/api/client/auth/google', ['credential' => 'signed-token'])->assertUnauthorized();
        $this->withHeader('Origin', 'https://attacker.invalid');
        $this->getJson('/api/client/auth/google/challenge')->assertForbidden();
        $this->assertDatabaseCount('khach_hangs', 0);
    }

    public function test_cookie_session_cannot_mutate_from_foreign_origin_and_logout_revokes_token(): void
    {
        $customer = $this->customer(['google_id' => 'google-sub-123']);
        $token = $customer->createToken('google_client')->plainTextToken;
        $this->withUnencryptedCookie('cinema_client_session', $token);
        $this->withHeader('Origin', 'https://attacker.invalid');
        $this->postJson('/api/client/dang-xuat')->assertForbidden();
        $this->assertDatabaseCount('personal_access_tokens', 1);
        $this->withHeader('Origin', 'http://localhost:5173');
        $response = $this->postJson('/api/client/dang-xuat')->assertOk()->assertJsonPath('status', 1);
        $response->assertCookieExpired('cinema_client_session');
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_customer_cookie_is_not_used_for_admin_and_cors_allows_only_configured_origin(): void
    {
        $customer = $this->customer();
        $this->withUnencryptedCookie('cinema_client_session', $customer->createToken('google_client')->plainTextToken);
        $this->getJson('/api/admin/check-token')->assertJsonPath('status', false);
        $this->getJson('/api/client/check-token')->assertHeader('Access-Control-Allow-Origin', 'http://localhost:5173')
            ->assertHeader('Access-Control-Allow-Credentials', 'true');
    }

    public function test_expired_pending_flow_cannot_create_account(): void
    {
        $this->start();
        $flow = $this->postJson('/api/client/auth/google', ['credential' => 'signed-token'])->json('flow_token');
        Cache::flush();
        $this->postJson('/api/client/auth/google/register', ['flow_token' => $flow])->assertStatus(410);
        $this->assertDatabaseCount('khach_hangs', 0);
    }

    public function test_disabled_google_leaves_legacy_cors_unchanged_and_cannot_start_authentication(): void
    {
        config(['google_auth.client_id' => '']);
        $this->withHeader('Origin', 'https://legacy-client.invalid');
        $this->getJson('/api/client/check-token')->assertHeader('Access-Control-Allow-Origin', '*')
            ->assertHeaderMissing('Access-Control-Allow-Credentials');
        $this->withHeader('Origin', 'http://localhost:5173');
        $this->getJson('/api/client/auth/google/challenge')->assertStatus(503);
    }

    public function test_cors_configuration_does_not_leak_between_requests(): void
    {
        $this->getJson('/api/client/check-token')->assertHeader('Access-Control-Allow-Origin', 'http://localhost:5173');
        $this->withHeader('Origin', 'https://legacy-client.invalid');
        $this->getJson('/api/client/check-token')->assertHeader('Access-Control-Allow-Origin', '*')
            ->assertHeaderMissing('Access-Control-Allow-Credentials');
    }

    public function test_cross_site_cookie_mode_forces_secure_and_password_login_clears_google_session(): void
    {
        config(['google_auth.cookie_same_site' => 'none', 'google_auth.cookie_secure' => false]);
        $this->start();
        $customer = $this->customer(['google_id' => 'google-sub-123']);
        $google = $this->postJson('/api/client/auth/google', ['credential' => 'signed-token'])->assertOk();
        $cookie = collect($google->headers->getCookies())->first(fn ($cookie) => $cookie->getName() === 'cinema_client_session');
        $this->assertTrue($cookie->isSecure());
        $this->assertSame('none', $cookie->getSameSite());
        $this->withUnencryptedCookie('cinema_client_session', $cookie->getValue());
        $this->postJson('/api/client/dang-nhap', ['email' => $customer->email, 'password' => 'fixture-secret'])
            ->assertOk()->assertJsonPath('status', true)->assertCookieExpired('cinema_client_session');
        $this->assertSame(0, $customer->tokens()->where('name', 'google_client')->count());
    }
}
