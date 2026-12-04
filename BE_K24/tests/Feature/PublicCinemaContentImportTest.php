<?php

namespace Tests\Feature;

use App\Services\PublicCinemaContentImportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{Bus, DB, Http, Mail, Queue};
use Tests\TestCase;

class PublicCinemaContentImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_imports_missing_public_content_without_reusing_remote_ids_or_touching_business_data(): void
    {
        DB::table('khach_hangs')->insert(['ho_va_ten'=>'Local Customer', 'email'=>'local@example.invalid', 'password'=>'unchanged-hash']);
        DB::table('phims')->insert(['ten_phim'=>'Local Film', 'tinh_trang'=>2, 'thoi_luong'=>101, 'ngay_phat_hanh'=>'2026-11-01']);
        DB::table('dich_vus')->insert(['ten_dich_vu'=>'Local Combo', 'hinh_anh'=>'/local-combo.svg', 'gia'=>45000, 'mo_ta'=>'Keep local price and inventory.', 'so_luong_ton'=>17]);
        $businessBefore = $this->snapshot(['khach_hangs', 'phims', 'suat_chieus', 'ves', 'don_hangs', 'dich_vus']);

        app(PublicCinemaContentImportService::class)->import($this->manifest());

        $article = DB::table('bai_viets')->first();
        $slide = DB::table('slides')->first();
        $this->assertSame(1, DB::table('bai_viets')->count());
        $this->assertSame(1, DB::table('slides')->count());
        $this->assertNotSame(9001, (int) $article->id);
        $this->assertNotSame(9002, (int) $slide->id);
        $this->assertSame('Tin điện ảnh đã công bố', $article->tieu_de);
        $this->assertSame('https://images.example.org/article.jpg', $article->hinh_anh);
        $this->assertSame('2026-11-02 18:32:24', $article->created_at);
        $this->assertSame('2026-11-02 18:32:44', $article->updated_at);
        $this->assertSame(1, (int) $article->tinh_trang);
        $this->assertSame($businessBefore, $this->snapshot(['khach_hangs', 'phims', 'suat_chieus', 'ves', 'don_hangs', 'dich_vus']));
        $this->assertNoExternalEffects();
    }

    public function test_import_is_idempotent_and_fills_only_empty_existing_fields_by_normalized_title(): void
    {
        $articleId = DB::table('bai_viets')->insertGetId([
            'tieu_de'=>'  TIN   ĐIỆN ẢNH ĐÃ CÔNG BỐ ', 'mo_ta_ngan'=>'', 'noi_dung'=>'<p>Nội dung biên tập trên local.</p>',
            'hinh_anh'=>'', 'tag'=>'Nội bộ', 'tinh_trang'=>0, 'created_at'=>'2026-10-01 10:00:00', 'updated_at'=>'2026-10-02 10:00:00',
        ]);
        $slideId = DB::table('slides')->insertGetId([
            'tieu_de'=>'  BANNER   ĐIỆN ẢNH ', 'hinh_anh'=>'https://images.example.org/local-banner.jpg', 'tinh_trang'=>0,
            'created_at'=>'2026-10-01 10:00:00', 'updated_at'=>'2026-10-02 10:00:00',
        ]);
        $service = app(PublicCinemaContentImportService::class);
        $service->import($this->manifest());

        $article = DB::table('bai_viets')->find($articleId);
        $this->assertSame(1, DB::table('bai_viets')->count());
        $this->assertSame('  TIN   ĐIỆN ẢNH ĐÃ CÔNG BỐ ', $article->tieu_de);
        $this->assertSame($this->article()['mo_ta_ngan'], $article->mo_ta_ngan);
        $this->assertSame('<p>Nội dung biên tập trên local.</p>', $article->noi_dung);
        $this->assertSame('https://images.example.org/article.jpg', $article->hinh_anh);
        $this->assertSame('Nội bộ', $article->tag);
        $this->assertSame(0, (int) $article->tinh_trang);
        $this->assertSame('2026-10-01 10:00:00', $article->created_at);
        $this->assertSame('2026-10-02 10:00:00', $article->updated_at);
        $this->assertSame('https://images.example.org/local-banner.jpg', DB::table('slides')->find($slideId)->hinh_anh);
        $this->assertSame(0, (int) DB::table('slides')->find($slideId)->tinh_trang);

        $once = $this->snapshot(['bai_viets', 'slides']);
        $service->import($this->manifest());
        $this->assertSame($once, $this->snapshot(['bai_viets', 'slides']));
        $this->assertNoExternalEffects();
    }

    public function test_article_html_is_safe_and_preserves_source_links_including_escaped_attributes(): void
    {
        $manifest = $this->manifest();
        $manifest['articles'][0]['noi_dung'] = '<p onclick="stealSecret()">Nội dung <strong>có định dạng</strong>.</p>'
            .'<script>stealSecret()</script><iframe src="https://tracker.example.org"></iframe>'
            .'<a href="javascript:stealSecret()" onmouseover="stealSecret()">Liên kết không an toàn</a>'
            .'<a href=\"https://example.org/source?q=cinema&amp;lang=vi\" target=\"_blank\">Nguồn chính thức</a>';

        app(PublicCinemaContentImportService::class)->import($manifest);

        $html = DB::table('bai_viets')->value('noi_dung');
        $this->assertStringContainsString('<strong>có định dạng</strong>', $html);
        $this->assertStringNotContainsString('<script', strtolower($html));
        $this->assertStringNotContainsString('<iframe', strtolower($html));
        $this->assertStringNotContainsString('onclick', strtolower($html));
        $this->assertStringNotContainsString('onmouseover', strtolower($html));
        $this->assertStringNotContainsString('javascript:', strtolower($html));
        $this->assertStringNotContainsString('stealSecret', $html);
        $document = new \DOMDocument();
        @$document->loadHTML('<?xml encoding="UTF-8">'.$html);
        $safeLink = (new \DOMXPath($document))->query('//a[@href="https://example.org/source?q=cinema&lang=vi"]')->item(0);
        $this->assertNotNull($safeLink, 'Escaped source attributes must become usable source links.');
        $this->assertSame('_blank', $safeLink->getAttribute('target'));
        $this->assertStringContainsString('noopener', $safeLink->getAttribute('rel'));
        $this->assertStringContainsString('noreferrer', $safeLink->getAttribute('rel'));
        $this->assertNoExternalEffects();
    }

    public function test_invalid_source_media_and_duplicate_titles_abort_without_partial_import(): void
    {
        $cases = [];
        $invalid = $this->manifest();
        $invalid['source_page'] = 'https://unrelated.example.org/';
        $cases[] = $invalid;
        foreach (['http://images.example.org/article.jpg', 'https://127.0.0.1/private.jpg', '/relative.jpg', 'javascript:alert(1)'] as $url) {
            $invalid = $this->manifest();
            $invalid['slides'][0]['hinh_anh'] = $url;
            $cases[] = $invalid;
        }
        $invalid = $this->manifest();
        $duplicate = $invalid['articles'][0];
        $duplicate['id'] = 9003;
        $duplicate['tieu_de'] = ' TIN   ĐIỆN ẢNH ĐÃ CÔNG BỐ ';
        $invalid['articles'][] = $duplicate;
        $cases[] = $invalid;
        $invalid = $this->manifest();
        $invalid['articles'][0]['tieu_de'] = '<b></b>';
        $cases[] = $invalid;
        $service = app(PublicCinemaContentImportService::class);
        foreach ($cases as $manifest) {
            $before = $this->snapshot(['bai_viets', 'slides']);
            $rejected = false;
            try { $service->import($manifest); }
            catch (\Throwable) { $rejected = true; }
            $this->assertTrue($rejected, 'Unsafe or ambiguous source data must fail before changing local content.');
            $this->assertSame($before, $this->snapshot(['bai_viets', 'slides']));
        }
        $this->assertNoExternalEffects();
    }

    public function test_dry_run_rolls_back_insertions_and_empty_field_updates(): void
    {
        DB::table('bai_viets')->insert([
            'tieu_de'=>$this->article()['tieu_de'], 'mo_ta_ngan'=>'', 'noi_dung'=>'', 'hinh_anh'=>'', 'tag'=>'', 'tinh_trang'=>0,
        ]);
        $before = $this->snapshot(['bai_viets', 'slides']);
        app(PublicCinemaContentImportService::class)->import($this->manifest(), true);
        $this->assertSame($before, $this->snapshot(['bai_viets', 'slides']));
        $this->assertNoExternalEffects();
    }

    public function test_production_environment_refuses_import(): void
    {
        $before = $this->snapshot(['bai_viets', 'slides']);
        $service = app(PublicCinemaContentImportService::class);
        $this->app->instance('env', 'production');
        $rejected = false;
        try { $service->import($this->manifest()); }
        catch (\Throwable) { $rejected = true; }
        finally { $this->app->instance('env', 'testing'); }
        $this->assertTrue($rejected);
        $this->assertSame($before, $this->snapshot(['bai_viets', 'slides']));
        $this->assertNoExternalEffects();
    }

    private function manifest(): array
    {
        return [
            'source_page'=>'https://dtucinema.deloydz.io.vn/',
            'source_api'=>'https://becinemadtu.deloydz.io.vn/api/client/trang-chu/get-data',
            'retrieved_at'=>'2026-11-15T13:00:00+00:00',
            'rights_status'=>'unverified',
            'articles'=>[$this->article()],
            'slides'=>[['id'=>9002, 'tieu_de'=>'Banner điện ảnh', 'hinh_anh'=>'https://images.example.org/banner.jpg', 'tinh_trang'=>1,
                'created_at'=>null, 'updated_at'=>'2026-11-02T11:32:44.000000Z']],
        ];
    }

    private function article(): array
    {
        return ['id'=>9001, 'tieu_de'=>'Tin điện ảnh đã công bố',
            'mo_ta_ngan'=>'Những thông tin công khai về bộ phim và lịch phát hành đã được công bố.',
            'noi_dung'=>'<p>Bài viết cung cấp thông tin về bộ phim đang được khán giả quan tâm, với các chi tiết công khai từ nhà phát hành.</p><p><strong>Nguồn:</strong> <a href="https://example.org/source" target="_blank" rel="noopener noreferrer">Thông tin nhà phát hành</a>.</p>',
            'hinh_anh'=>'https://images.example.org/article.jpg', 'tag'=>'Tin điện ảnh', 'tinh_trang'=>1,
            'created_at'=>'2026-11-02T11:32:24.000000Z', 'updated_at'=>'2026-11-02T11:32:44.000000Z'];
    }

    private function snapshot(array $tables): string
    {
        $data = [];
        foreach ($tables as $table) $data[$table] = DB::table($table)->orderBy('id')->get()->all();
        return hash('sha256', json_encode($data, JSON_THROW_ON_ERROR));
    }

    private function assertNoExternalEffects(): void
    {
        Http::assertNothingSent();
        Mail::assertNothingSent();
        Bus::assertNothingDispatched();
        Queue::assertNothingPushed();
    }
}
