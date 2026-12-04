<?php

namespace Tests\Feature;

use App\Models\NhanVien;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CinemaAdminValidationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-11-15 12:00', 'Asia/Ho_Chi_Minh'));
        Sanctum::actingAs(NhanVien::create(['email' => 'admin@example.invalid', 'ho_va_ten' => 'QA Admin',
            'password' => 'FAKE_PASSWORD_ONLY', 'tinh_trang' => 1, 'is_master' => 1, 'id_chuc_vu' => 1]), ['*'], 'sanctum');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_room_name_is_required_without_creating_a_room(): void
    {
        $this->postJson('/api/admin/phong-chieu/add-data', ['ten_phong' => '', 'hang_ngang' => 2,
            'hang_doc' => 2, 'tinh_trang' => 1])->assertUnprocessable()->assertJsonValidationErrors('ten_phong');
        $this->assertDatabaseCount('phong_chieus', 0);
    }

    public function test_seat_and_service_prices_cannot_be_negative(): void
    {
        $room = $this->room();
        $seat = DB::table('ghes')->insertGetId(['id_phong_chieu' => $room, 'ten_ghe' => 'A1', 'gia_ghe' => 65000, 'tinh_trang' => 1]);
        $this->postJson('/api/admin/ghe/update', ['id' => $seat, 'id_phong_chieu' => $room,
            'ten_ghe' => 'A1', 'gia_ghe' => -1, 'tinh_trang' => 1])->assertUnprocessable()->assertJsonValidationErrors('gia_ghe');
        $this->assertDatabaseHas('ghes', ['id' => $seat, 'gia_ghe' => 65000]);
        $this->postJson('/api/admin/dich-vu/add-data', ['ten_dich_vu' => 'QA Combo', 'gia' => -1,
            'loai_dich_vu' => 1, 'tinh_trang' => 1])->assertUnprocessable()->assertJsonValidationErrors('gia');
        $this->assertDatabaseCount('dich_vus', 0);
        $service = DB::table('dich_vus')->insertGetId(['ten_dich_vu' => 'QA Existing', 'loai_dich_vu' => 'combo', 'hinh_anh' => 'qa.png', 'mo_ta' => 'QA', 'gia' => 1500, 'tinh_trang' => 1]);
        $this->postJson('/api/admin/dich-vu/update', ['id' => $service, 'ten_dich_vu' => 'QA Existing',
            'loai_dich_vu' => 'combo', 'gia' => -1, 'tinh_trang' => 1])->assertUnprocessable()->assertJsonValidationErrors('gia');
        $this->assertDatabaseHas('dich_vus', ['id' => $service, 'gia' => 1500]);
    }

    public function test_seat_search_uses_exact_seat_identifier_or_exact_numeric_price(): void
    {
        $room = $this->room();
        foreach (['A1', 'A10'] as $name) DB::table('ghes')->insert(['id_phong_chieu' => $room,
            'ten_ghe' => $name, 'gia_ghe' => 65000, 'tinh_trang' => 1]);
        $this->getJson('/api/admin/ghe/get-data?search=A1')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.ten_ghe', 'A1');
        $this->getJson('/api/admin/ghe/get-data?search=5000')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/admin/ghe/get-data?search=65000')->assertOk()->assertJsonCount(2, 'data');
    }

    public function test_voucher_rejects_expired_period_and_invalid_discounts(): void
    {
        foreach ([['thoi_gian_bat_dau' => '2026-10-01', 'thoi_gian_ket_thuc' => '2026-10-02'],
            ['so_giam_gia' => 101], ['so_giam_gia' => -1], ['so_tien_toi_da' => -1], ['so_tien_giam_gia' => -1]] as $invalid) {
            $this->postJson('/api/admin/voucher/add-data', array_replace($this->voucher(), $invalid))->assertUnprocessable();
        }
        $this->assertDatabaseCount('vouchers', 0);
        $this->postJson('/api/admin/voucher/add-data', $this->voucher())->assertOk()->assertJsonPath('status', true);
        $id = DB::table('vouchers')->value('id');
        $this->postJson('/api/admin/voucher/update', array_replace($this->voucher(), ['id' => $id,
            'thoi_gian_bat_dau' => '2026-10-01', 'thoi_gian_ket_thuc' => '2026-12-15']))->assertJsonPath('status', true);
        $this->postJson('/api/admin/voucher/update', array_replace($this->voucher(), ['id' => $id, 'so_giam_gia' => 101]))
            ->assertUnprocessable()->assertJsonValidationErrors('so_giam_gia');
    }

    public function test_voucher_permissions_are_checked_before_revealing_code_uniqueness(): void
    {
        DB::table('vouchers')->insert($this->voucher());
        Sanctum::actingAs(NhanVien::create(['email' => 'staff@example.invalid', 'ho_va_ten' => 'QA Staff',
            'password' => 'FAKE_PASSWORD_ONLY', 'tinh_trang' => 1, 'is_master' => 0, 'id_chuc_vu' => 999]), ['*'], 'sanctum');
        foreach (['add-data', 'update'] as $action) {
            $existing = $this->postJson('/api/admin/voucher/'.$action, $this->voucher())->assertOk()->assertJsonPath('status', 0);
            $missing = $this->postJson('/api/admin/voucher/'.$action, array_replace($this->voucher(), ['ma_code' => 'NOT_EXISTING']))
                ->assertOk()->assertJsonPath('status', 0);
            $this->assertSame($existing->json(), $missing->json());
            $this->assertArrayNotHasKey('errors', $existing->json());
        }
        $this->assertDatabaseCount('vouchers', 1);
    }

    public function test_movie_required_fields_unique_name_duration_and_release_status(): void
    {
        foreach (['the_loai', 'thoi_luong', 'ngay_phat_hanh'] as $field) {
            $this->postJson('/api/admin/phim/add-data', array_replace($this->movie(), [$field => '']))
                ->assertUnprocessable()->assertJsonValidationErrors($field);
        }
        foreach ([0, -90, 'abc', 120.5, 99999] as $duration) {
            $this->postJson('/api/admin/phim/add-data', array_replace($this->movie(), ['thoi_luong' => $duration]))
                ->assertUnprocessable()->assertJsonValidationErrors('thoi_luong');
        }
        $this->postJson('/api/admin/phim/add-data', array_replace($this->movie(), ['ngay_phat_hanh' => '2030-07-23']))
            ->assertUnprocessable()->assertJsonValidationErrors('ngay_phat_hanh');
        $this->assertDatabaseCount('phims', 0);
        $this->postJson('/api/admin/phim/add-data', $this->movie())->assertJsonPath('status', true);
        $this->postJson('/api/admin/phim/add-data', $this->movie())->assertUnprocessable()->assertJsonValidationErrors('ten_phim');
        $this->assertDatabaseCount('phims', 1);
        $future = DB::table('phims')->insertGetId(array_replace($this->movie(), ['ten_phim' => 'Future QA', 'ngay_phat_hanh' => '2030-07-23', 'tinh_trang' => 1]));
        $this->postJson('/api/admin/phim/change-status', ['id' => $future, 'tinh_trang' => 2])
            ->assertUnprocessable()->assertJsonValidationErrors('ngay_phat_hanh');
        $this->assertDatabaseHas('phims', ['id' => $future, 'tinh_trang' => 1]);
    }

    public function test_ticket_price_and_uniqueness_keep_same_seat_in_other_showtime_valid(): void
    {
        $show = $this->show();
        $input = ['ma_ve' => 'QA_TICKET_1', 'gia_ve' => 65000, 'id_suat_chieu' => $show, 'ten_ghe' => 'A1', 'tinh_trang' => 1];
        $this->postJson('/api/admin/ve/add-data', array_replace($input, ['gia_ve' => -1]))->assertUnprocessable()->assertJsonValidationErrors('gia_ve');
        $this->postJson('/api/admin/ve/add-data', $input)->assertJsonPath('status', true);
        $this->postJson('/api/admin/ve/add-data', array_replace($input, ['ten_ghe' => 'A2']))->assertJsonPath('status', 0);
        $this->postJson('/api/admin/ve/add-data', array_replace($input, ['ma_ve' => 'QA_TICKET_2']))->assertJsonPath('status', 0);
        $otherShow = $this->show();
        $this->postJson('/api/admin/ve/add-data', array_replace($input, ['ma_ve' => 'QA_TICKET_3', 'id_suat_chieu' => $otherShow]))
            ->assertJsonPath('status', true);
        $this->assertDatabaseCount('ves', 2);
        $ticket = DB::table('ves')->where('ma_ve', 'QA_TICKET_1')->first();
        $this->postJson('/api/admin/ve/update', array_replace($input, ['id' => $ticket->id, 'gia_ve' => -50]))
            ->assertUnprocessable()->assertJsonValidationErrors('gia_ve');
        $this->assertDatabaseHas('ves', ['id' => $ticket->id, 'gia_ve' => 65000]);
    }

    public function test_pausing_a_showtime_is_not_cancellation_and_does_not_change_ticket(): void
    {
        $show = $this->show();
        $ticket = DB::table('ves')->insertGetId(['ma_ve' => 'QA_PAID', 'gia_ve' => 65000, 'id_suat_chieu' => $show,
            'ten_ghe' => 'A1', 'tinh_trang' => 2, 'id_don_hang' => 99]);
        $this->postJson('/api/admin/suat-chieu/change-status', ['id' => $show])->assertJsonPath('status', true);
        $this->assertDatabaseHas('suat_chieus', ['id' => $show, 'tinh_trang' => 2]);
        $this->assertDatabaseHas('ves', ['id' => $ticket, 'tinh_trang' => 2, 'id_don_hang' => 99]);
        $this->postJson('/api/admin/suat-chieu/change-status', ['id' => $show])->assertJsonPath('status', true);
        $this->assertDatabaseHas('suat_chieus', ['id' => $show, 'tinh_trang' => 1]);
    }

    public function test_youtube_watch_url_is_normalized_and_invalid_trailers_are_rejected(): void
    {
        $this->postJson('/api/admin/phim/add-data', array_replace($this->movie(), ['trailer' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ']))
            ->assertJsonPath('status', true);
        $this->assertDatabaseHas('phims', ['trailer' => 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ']);
        foreach (['not a link', 'javascript:alert(1)', 'https://youtube.com.attacker.invalid/watch?v=dQw4w9WgXcQ'] as $url) {
            $this->postJson('/api/admin/phim/add-data', array_replace($this->movie(), ['ten_phim' => 'Different film', 'trailer' => $url]))
                ->assertUnprocessable()->assertJsonValidationErrors('trailer');
        }
    }

    public function test_stopping_existing_movie_with_showtimes_does_not_require_edit_fields(): void
    {
        $show = $this->show();
        $movie = DB::table('suat_chieus')->where('id', $show)->value('id_phim');
        $this->postJson('/api/admin/phim/delete', ['id' => $movie])->assertOk()->assertJsonPath('status', true);
        $this->assertDatabaseHas('phims', ['id' => $movie, 'tinh_trang' => 0]);
    }

    public function test_poster_url_rejects_non_web_schemes(): void
    {
        $this->postJson('/api/admin/phim/add-data', array_replace($this->movie(), ['hinh_anh' => 'ftp://example.invalid/poster.png']))
            ->assertUnprocessable()->assertJsonValidationErrors('hinh_anh');
        $this->assertDatabaseCount('phims', 0);
    }

    public function test_movie_rejects_non_scalar_title_without_server_error(): void
    {
        $this->postJson('/api/admin/phim/add-data', array_replace($this->movie(), ['ten_phim' => ['bad']]))
            ->assertUnprocessable()->assertJsonValidationErrors('ten_phim');
        $this->assertDatabaseCount('phims', 0);
    }

    public function test_poster_upload_validates_real_image_size_and_exposes_correct_url(): void
    {
        Storage::fake('public_uploads');
        $this->post('/api/admin/phim/add-data', array_replace($this->movie(), ['hinh_anh_file' => UploadedFile::fake()->image('poster.png')]), ['Accept' => 'application/json'])
            ->assertOk()->assertJsonPath('status', true);
        $poster = DB::table('phims')->value('hinh_anh');
        $this->assertStringStartsWith('http://localhost/uploads/posters/', $poster);
        Storage::disk('public_uploads')->assertExists(substr(parse_url($poster, PHP_URL_PATH), strlen('/uploads/')));
        foreach ([UploadedFile::fake()->create('not-image.txt', 10, 'text/plain'), UploadedFile::fake()->image('large.png')->size(2049)] as $file) {
            $this->post('/api/admin/phim/add-data', array_replace($this->movie(), ['ten_phim' => 'Invalid image', 'hinh_anh_file' => $file]), ['Accept' => 'application/json'])
                ->assertUnprocessable()->assertJsonValidationErrors('hinh_anh_file');
        }
        $this->assertDatabaseCount('phims', 1);
    }

    private function room(): int
    {
        return DB::table('phong_chieus')->insertGetId(['ten_phong' => 'QA Room', 'hang_ngang' => 2, 'hang_doc' => 2, 'tinh_trang' => 1, 'is_active' => 1]);
    }
    private function show(): int
    {
        $movie = DB::table('phims')->insertGetId($this->movie());
        return DB::table('suat_chieus')->insertGetId(['id_phim' => $movie, 'id_phong_chieu' => $this->room(), 'ngay_chieu' => '2026-11-16',
            'thoi_gian_bat_dau' => '18:00:00', 'thoi_gian_ket_thuc' => '20:00:00', 'tinh_trang' => 1]);
    }
    private function movie(): array
    {
        return ['ten_phim' => 'QA Film', 'the_loai' => 'Hài', 'thoi_luong' => 120, 'ngay_phat_hanh' => '2026-11-01', 'tinh_trang' => 2];
    }
    private function voucher(): array
    {
        return ['ma_code' => 'QA_VOUCHER', 'thoi_gian_bat_dau' => '2026-11-15', 'thoi_gian_ket_thuc' => '2026-12-15',
            'so_giam_gia' => 10, 'so_tien_toi_da' => 20000, 'so_tien_giam_gia' => 0, 'tinh_trang' => 1];
    }
}
