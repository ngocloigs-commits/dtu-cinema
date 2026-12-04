<?php

namespace Tests\Feature;

use App\Models\KhachHang;
use App\Models\NhanVien;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class QaContentValidationTest extends TestCase
{
    use RefreshDatabase;

    public function test_article_required_fields_reject_without_creating_or_updating(): void
    {
        $this->admin();
        $this->postJson('/api/admin/bai-viet/add-data', $this->article(['tieu_de' => ' ', 'noi_dung' => ' ']))
            ->assertUnprocessable()->assertJsonValidationErrors(['tieu_de', 'noi_dung']);
        $this->assertDatabaseCount('bai_viets', 0);
        $id = DB::table('bai_viets')->insertGetId($this->article());
        $this->postJson('/api/admin/bai-viet/update', $this->article(['id' => $id, 'noi_dung' => '']))
            ->assertUnprocessable()->assertJsonValidationErrors('noi_dung');
        $this->assertDatabaseHas('bai_viets', ['id' => $id, 'noi_dung' => 'Nội dung thử nghiệm']);
    }

    public function test_article_duplicate_title_is_rejected_but_own_title_can_be_updated(): void
    {
        $this->admin();
        $id = DB::table('bai_viets')->insertGetId($this->article());
        $this->postJson('/api/admin/bai-viet/add-data', $this->article())
            ->assertUnprocessable()->assertJsonValidationErrors('tieu_de');
        $this->postJson('/api/admin/bai-viet/update', $this->article(['id' => $id, 'tag' => 'new']))
            ->assertOk()->assertJsonPath('status', true);
        $this->assertDatabaseCount('bai_viets', 1);
    }

    public function test_article_image_upload_checks_real_image_type_and_size(): void
    {
        $this->admin();
        Storage::fake('public_uploads');
        foreach ([UploadedFile::fake()->create('fake.png', 10, 'application/pdf'),
            UploadedFile::fake()->image('large.jpg')->size(2049)] as $file) {
            $this->post('/api/admin/bai-viet/add-data', $this->article(['hinh_anh' => '', 'hinh_anh_file' => $file]), ['Accept' => 'application/json'])
                ->assertUnprocessable()->assertJsonValidationErrors('hinh_anh_file');
        }
        $file = UploadedFile::fake()->image('cover.png');
        $this->post('/api/admin/bai-viet/add-data', $this->article(['hinh_anh' => '', 'hinh_anh_file' => $file]), ['Accept' => 'application/json'])
            ->assertOk()->assertJsonPath('status', true);
        $saved = DB::table('bai_viets')->first();
        $this->assertStringContainsString('/articles/', $saved->hinh_anh);
        $this->assertCount(1, Storage::disk('public_uploads')->allFiles('articles'));
    }

    public function test_article_missing_or_unsafe_image_is_rejected_and_url_workflow_remains_available(): void
    {
        $this->admin();
        foreach (['', 'javascript:alert(1)', 'https://example.invalid/file.exe'] as $image) {
            $this->postJson('/api/admin/bai-viet/add-data', $this->article(['hinh_anh' => $image]))
                ->assertUnprocessable()->assertJsonValidationErrors('hinh_anh');
        }
        $this->postJson('/api/admin/bai-viet/add-data', $this->article(['hinh_anh' => 'https://images.example.invalid/cover?id=1']))
            ->assertOk()->assertJsonPath('status', true);
    }

    public function test_uploaded_article_image_uses_request_host_and_port(): void
    {
        $this->admin();
        Storage::fake('public_uploads');
        $this->post('http://127.0.0.1:8002/api/admin/bai-viet/add-data', $this->article([
            'hinh_anh' => '', 'hinh_anh_file' => UploadedFile::fake()->image('cover.png'),
        ]), ['Accept' => 'application/json'])->assertOk()->assertJsonPath('status', true);
        $this->assertStringStartsWith('http://127.0.0.1:8002/uploads/articles/', DB::table('bai_viets')->value('hinh_anh'));
    }

    public function test_roles_require_unique_name_and_slug_before_storage(): void
    {
        $this->admin();
        $this->postJson('/api/admin/chuc-vu/add-data', ['ten_chuc_vu' => '', 'slug_chuc_vu' => '', 'tinh_trang' => 1])
            ->assertUnprocessable()->assertJsonValidationErrors(['ten_chuc_vu', 'slug_chuc_vu']);
        $id = DB::table('chuc_vus')->insertGetId(['ten_chuc_vu' => 'Vai trò thử', 'slug_chuc_vu' => 'qa-role', 'tinh_trang' => 1]);
        foreach ([['ten_chuc_vu' => 'Vai trò thử', 'slug_chuc_vu' => 'other'], ['ten_chuc_vu' => 'Khác', 'slug_chuc_vu' => 'qa-role']] as $values) {
            $this->postJson('/api/admin/chuc-vu/add-data', $values + ['tinh_trang' => 1])->assertUnprocessable();
        }
        $this->postJson('/api/admin/chuc-vu/update', ['id' => $id, 'ten_chuc_vu' => 'Vai trò thử', 'slug_chuc_vu' => 'qa-role', 'tinh_trang' => 0])
            ->assertOk()->assertJsonPath('status', true);
        $this->assertDatabaseCount('chuc_vus', 1);
    }

    public function test_non_scalar_titles_and_role_fields_return_validation_errors(): void
    {
        $this->admin();
        $this->postJson('/api/admin/bai-viet/add-data', $this->article(['tieu_de' => ['unexpected']]))
            ->assertUnprocessable()->assertJsonValidationErrors('tieu_de');
        $this->postJson('/api/admin/chuc-vu/add-data', ['ten_chuc_vu' => ['unexpected'], 'slug_chuc_vu' => ['unexpected'], 'tinh_trang' => 1])
            ->assertUnprocessable()->assertJsonValidationErrors(['ten_chuc_vu', 'slug_chuc_vu']);
    }

    public function test_comments_wait_for_moderation_even_when_client_spoofs_visibility(): void
    {
        $this->customer();
        $movie = DB::table('phims')->insertGetId(['ten_phim' => 'Phim thử', 'tinh_trang' => 2]);
        $this->postJson('/api/client/chi-tiet-phim/binh-luan', ['id_phim' => $movie,
            'noi_dung_binh_luan' => 'Link quảng cáo https://ads.example.invalid — cần duyệt', 'is_hien_thi' => 1])
            ->assertOk()->assertJsonPath('status', 1)->assertJsonPath('pending_moderation', true);
        $this->assertDatabaseHas('binh_luans', ['id_phim' => $movie, 'is_hien_thi' => 0]);
        $this->getJson('/api/client/chi-tiet-phim/binh-luan/get-data/'.$movie)->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_empty_review_fields_return_clear_messages_without_creating_review(): void
    {
        $this->customer();
        $movie = DB::table('phims')->insertGetId(['ten_phim' => 'Phim thử', 'tinh_trang' => 2]);
        $this->postJson('/api/client/chi-tiet-phim/danh-gia', ['id_phim' => $movie, 'noi_dung' => 'Thử nghiệm'])
            ->assertUnprocessable()->assertJsonPath('errors.so_sao.0', 'Vui lòng chọn số sao đánh giá.');
        $this->postJson('/api/client/chi-tiet-phim/danh-gia', ['id_phim' => $movie, 'so_sao' => 4, 'noi_dung' => ' '])
            ->assertUnprocessable()->assertJsonPath('errors.noi_dung.0', 'Vui lòng nhập nội dung đánh giá.');
        $this->assertDatabaseCount('danh_gias', 0);
    }

    private function admin(): void
    {
        $admin = new NhanVien(['is_master' => 1, 'tinh_trang' => 1, 'id_chuc_vu' => 1]);
        $admin->id = 99001;
        Sanctum::actingAs($admin, ['*'], 'sanctum');
    }

    private function customer(): void
    {
        $customer = KhachHang::create(['ho_va_ten' => 'Người thử nghiệm', 'email' => 'qa-content@example.invalid',
            'password' => 'TEST_ONLY_PASSWORD', 'is_active' => 1, 'is_block' => 0]);
        Sanctum::actingAs($customer, ['*'], 'sanctum');
    }

    private function article(array $replace = []): array
    {
        return array_replace(['tieu_de' => 'Bài thử nghiệm', 'mo_ta_ngan' => 'Mô tả thử nghiệm',
            'noi_dung' => 'Nội dung thử nghiệm', 'hinh_anh' => 'https://images.example.invalid/cover.png',
            'tag' => 'qa', 'tinh_trang' => 0], $replace);
    }
}
