<?php

namespace Tests\Feature;

use App\Services\AdminCatalogImportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{Bus, DB, Http, Mail, Queue};
use Tests\TestCase;

class AdminCatalogImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_imports_new_services_and_general_vouchers_without_reusing_source_ids_or_changing_bookings(): void
    {
        $serviceId = DB::table('dich_vus')->insertGetId($this->service(['id'=>null, 'ten_dich_vu'=>'Combo đang dùng', 'gia'=>115000, 'so_luong_ton'=>17]));
        $movieId = DB::table('phims')->insertGetId(['ten_phim'=>'Phim local', 'tinh_trang'=>2, 'thoi_luong'=>101, 'ngay_phat_hanh'=>'2026-11-01']);
        $showId = DB::table('suat_chieus')->insertGetId(['id_phim'=>$movieId, 'id_phong_chieu'=>1, 'ngay_chieu'=>'2026-11-22', 'thoi_gian_bat_dau'=>'18:00:00', 'thoi_gian_ket_thuc'=>'19:41:00', 'tinh_trang'=>1]);
        $orderId = DB::table('don_hangs')->insertGetId(['id_khach_hang'=>1, 'ma_don_hang'=>'LOCAL-KEEP', 'ngay_dat'=>'2026-11-15 19:00:00', 'tong_tien'=>190000, 'giam_gia'=>0, 'tien_thuc_nhan'=>190000, 'is_thanh_toan'=>1, 'trang_thai'=>1, 'id_voucher'=>0]);
        DB::table('ves')->insert(['ma_ve'=>'LOCAL-TICKET-KEEP', 'gia_ve'=>75000, 'id_don_hang'=>$orderId, 'id_suat_chieu'=>$showId, 'ten_ghe'=>'A1', 'tinh_trang'=>2, 'is_check_in'=>0]);
        DB::table('chi_tiet_dich_vus')->insert(['id_don_hang'=>$orderId, 'id_dich_vu'=>$serviceId, 'don_gia'=>115000, 'so_luong'=>1, 'thanh_tien'=>115000, 'trang_thai_chuan_bi'=>0]);
        $before = $this->snapshot(['phims', 'suat_chieus', 'ves', 'don_hangs', 'chi_tiet_dich_vus']);
        $oldService = DB::table('dich_vus')->find($serviceId);
        $manifest = $this->manifest();
        $manifest['services'][0]['id'] = $serviceId;

        app(AdminCatalogImportService::class)->import($manifest);

        $imported = DB::table('dich_vus')->where('ten_dich_vu', 'Bắp Rang Bơ Lớn')->first();
        $voucher = DB::table('vouchers')->where('ma_code', 'WELCOME2026')->first();
        $this->assertNotNull($imported);
        $this->assertNotSame($serviceId, (int) $imported->id);
        $this->assertSame(65000, (int) $imported->gia);
        $this->assertSame(0, (int) $imported->so_luong_ton, 'Do not invent stock for an out-of-stock source service.');
        $this->assertSame(1, (int) $imported->can_quan_ly_ton_kho);
        $this->assertNull($imported->loai_dich_vu);
        $this->assertEquals($oldService, DB::table('dich_vus')->find($serviceId));
        $this->assertNotSame(9001, (int) $voucher->id);
        $this->assertNull($voucher->id_khach_hang);
        $this->assertSame('2026-08-28 14:37:21', $voucher->thoi_gian_ket_thuc, 'Expired vouchers must not be extended.');
        $this->assertSame(1, (int) $voucher->tinh_trang);
        $this->assertSame(10, (int) $voucher->so_giam_gia);
        $this->assertSame(120000, (int) $voucher->so_tien_toi_da);
        $this->assertSame(30000, (int) $voucher->so_tien_giam_gia);
        $this->assertSame(5, (int) $voucher->so_lan_su_dung);
        $this->assertSame(2, (int) $voucher->so_lan_da_dung);
        $this->assertSame($before, $this->snapshot(['phims', 'suat_chieus', 'ves', 'don_hangs', 'chi_tiet_dich_vus']));
        $this->assertNoExternalEffects();
    }

    public function test_existing_names_and_codes_are_matched_case_insensitively_and_never_overwritten(): void
    {
        DB::table('dich_vus')->insert($this->service(['id'=>null, 'ten_dich_vu'=>'  BẮP   RANG BƠ LỚN ', 'gia'=>77000, 'so_luong_ton'=>29, 'tinh_trang'=>0]));
        DB::table('vouchers')->insert($this->voucher(['id'=>null, 'ma_code'=>'welcome2026', 'so_giam_gia'=>7, 'so_lan_da_dung'=>3, 'tinh_trang'=>0]));
        $before = $this->snapshot(['dich_vus', 'vouchers']);
        $service = app(AdminCatalogImportService::class);

        $service->import($this->manifest());
        $this->assertSame($before, $this->snapshot(['dich_vus', 'vouchers']));
        $this->assertSame(1, DB::table('dich_vus')->count());
        $this->assertSame(1, DB::table('vouchers')->count());

        $manifest = $this->manifest();
        $manifest['services'][] = $this->service(['id'=>9010, 'ten_dich_vu'=>'Nước suối Aquafina']);
        $manifest['vouchers'][] = $this->voucher(['id'=>9011, 'ma_code'=>'WELCOME1911']);
        $service->import($manifest);
        $once = $this->snapshot(['dich_vus', 'vouchers']);
        $service->import($manifest);
        $this->assertSame($once, $this->snapshot(['dich_vus', 'vouchers']));
        $this->assertSame(2, DB::table('dich_vus')->count());
        $this->assertSame(2, DB::table('vouchers')->count());
        $this->assertNoExternalEffects();
    }

    public function test_personal_birthday_and_qa_records_are_not_imported_as_general_catalog_data(): void
    {
        $manifest = $this->manifest();
        $manifest['services'][] = $this->service(['id'=>9010, 'ten_dich_vu'=>'QA-LOCAL-SERVICE']);
        $manifest['vouchers'][] = $this->voucher(['id'=>9011, 'ma_code'=>'BD202600037', 'loai_voucher'=>'birthday', 'id_khach_hang'=>37]);
        $manifest['vouchers'][] = $this->voucher(['id'=>9012, 'ma_code'=>'PERSONAL-LOCAL', 'loai_voucher'=>'general', 'id_khach_hang'=>1]);
        $manifest['vouchers'][] = $this->voucher(['id'=>9013, 'ma_code'=>'BIRTHDAY-NO-OWNER', 'loai_voucher'=>'birthday']);
        $manifest['vouchers'][] = $this->voucher(['id'=>9014, 'ma_code'=>'QA-LOCAL-VOUCHER']);

        app(AdminCatalogImportService::class)->import($manifest);

        $this->assertSame(1, DB::table('dich_vus')->count());
        $this->assertSame(['WELCOME2026'], DB::table('vouchers')->pluck('ma_code')->all());
        $this->assertSame(0, DB::table('vouchers')->whereNotNull('id_khach_hang')->count());
        $this->assertNoExternalEffects();
    }

    public function test_invalid_sources_values_and_duplicate_keys_abort_the_whole_import(): void
    {
        $cases = [];
        $invalid = $this->manifest(); $invalid['source_api'] = 'https://unrelated.example.org/api'; $cases[] = $invalid;
        $invalid = $this->manifest(); $invalid['services'][0]['gia'] = -1; $cases[] = $invalid;
        $invalid = $this->manifest(); $invalid['services'][0]['so_luong_ton'] = -1; $cases[] = $invalid;
        $invalid = $this->manifest(); $invalid['vouchers'][0]['so_giam_gia'] = 110; $cases[] = $invalid;
        $invalid = $this->manifest(); $invalid['vouchers'][0]['so_tien_giam_gia'] = -1; $cases[] = $invalid;
        $invalid = $this->manifest(); $invalid['vouchers'][0]['thoi_gian_ket_thuc'] = '2026-01-01 00:00:00'; $cases[] = $invalid;
        $invalid = $this->manifest(); $invalid['services'][] = $this->service(['id'=>9002, 'ten_dich_vu'=>'  BẮP   RANG BƠ LỚN ']); $cases[] = $invalid;
        $invalid = $this->manifest(); $invalid['vouchers'][] = $this->voucher(['id'=>9003, 'ma_code'=>'welcome2026']); $cases[] = $invalid;
        $service = app(AdminCatalogImportService::class);
        foreach ($cases as $manifest) {
            $before = $this->snapshot(['dich_vus', 'vouchers']);
            $rejected = false;
            try { $service->import($manifest); }
            catch (\Throwable) { $rejected = true; }
            $this->assertTrue($rejected, 'Invalid input must not partially populate the catalog.');
            $this->assertSame($before, $this->snapshot(['dich_vus', 'vouchers']));
        }
        $this->assertNoExternalEffects();
    }

    public function test_dry_run_leaves_existing_and_new_catalog_rows_unchanged(): void
    {
        DB::table('dich_vus')->insert($this->service(['id'=>null, 'ten_dich_vu'=>'Dịch vụ local', 'gia'=>42000]));
        DB::table('vouchers')->insert($this->voucher(['id'=>null, 'ma_code'=>'LOCAL-VOUCHER']));
        $before = $this->snapshot(['dich_vus', 'vouchers']);
        app(AdminCatalogImportService::class)->import($this->manifest(), true);
        $this->assertSame($before, $this->snapshot(['dich_vus', 'vouchers']));
        $this->assertNoExternalEffects();
    }

    public function test_production_environment_refuses_import_without_writing_data(): void
    {
        $before = $this->snapshot(['dich_vus', 'vouchers']);
        $service = app(AdminCatalogImportService::class);
        $this->app->instance('env', 'production');
        $rejected = false;
        try { $service->import($this->manifest()); }
        catch (\Throwable) { $rejected = true; }
        finally { $this->app->instance('env', 'testing'); }
        $this->assertTrue($rejected);
        $this->assertSame($before, $this->snapshot(['dich_vus', 'vouchers']));
        $this->assertNoExternalEffects();
    }

    private function manifest(): array
    {
        return ['source_url'=>'https://dtucinema.deloydz.io.vn/', 'source_api'=>'https://becinemadtu.deloydz.io.vn/api',
            'retrieved_at'=>'2026-11-15T13:30:00+00:00', 'services'=>[$this->service()], 'vouchers'=>[$this->voucher()]];
    }

    private function service(array $overrides = []): array
    {
        return array_replace(['id'=>9000, 'ten_dich_vu'=>'Bắp Rang Bơ Lớn', 'loai_dich_vu'=>null,
            'hinh_anh'=>'https://images.example.org/popcorn.jpg', 'gia'=>65000, 'so_luong_ton'=>0,
            'nguong_canh_bao_ton'=>10, 'can_quan_ly_ton_kho'=>true, 'mo_ta'=>'Bắp rang bơ phần lớn.', 'tinh_trang'=>1,
            'created_at'=>'2026-05-27 14:37:21', 'updated_at'=>'2026-11-05 14:37:21'], $overrides);
    }

    private function voucher(array $overrides = []): array
    {
        return array_replace(['id'=>9001, 'ma_code'=>'WELCOME2026', 'loai_voucher'=>null, 'id_khach_hang'=>null,
            'thoi_gian_bat_dau'=>'2026-05-27 14:37:21', 'thoi_gian_ket_thuc'=>'2026-08-28 14:37:21',
            'so_giam_gia'=>10, 'so_tien_toi_da'=>120000, 'so_tien_giam_gia'=>30000,
            'so_lan_su_dung'=>5, 'so_lan_da_dung'=>2, 'tinh_trang'=>1,
            'created_at'=>'2026-05-27 14:37:21', 'updated_at'=>'2026-11-05 14:37:21'], $overrides);
    }

    private function snapshot(array $tables): string
    {
        $data = [];
        foreach ($tables as $table) $data[$table] = DB::table($table)->orderBy('id')->get()->all();
        return hash('sha256', json_encode($data, JSON_THROW_ON_ERROR));
    }

    private function assertNoExternalEffects(): void
    {
        Http::assertNothingSent(); Mail::assertNothingSent(); Bus::assertNothingDispatched(); Queue::assertNothingPushed();
    }
}
