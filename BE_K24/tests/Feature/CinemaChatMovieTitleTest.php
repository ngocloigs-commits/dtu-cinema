<?php

namespace Tests\Feature;

use App\Models\Phim;
use App\Services\CinemaChatDataService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CinemaChatMovieTitleTest extends TestCase
{
    use RefreshDatabase;

    public function test_small_title_typos_match_public_full_names_and_titles_with_subtitles(): void
    {
        $blueLock = 'Blue Lock: Cuộc Chiến Của Những Tiền Đạo';
        $this->movie($blueLock);
        $this->movie('Clayface');

        $this->assertSame([$blueLock], $this->titles($this->lookup('blu lok')));
        $this->assertSame(['Clayface'], $this->titles($this->lookup('clayfcae')));
    }

    public function test_exact_and_existing_partial_matches_take_precedence(): void
    {
        $blueLock = 'Blue Lock: Cuộc Chiến Của Những Tiền Đạo';
        $this->movie($blueLock);
        $this->movie('Blue Look');

        $this->assertSame([$blueLock], $this->titles($this->lookup('Blue Lock')));
        $this->assertSame(['Blue Look'], $this->titles($this->lookup('Blue Look')));
    }

    public function test_multiple_plausible_titles_are_offered_for_clarification(): void
    {
        $this->movie('Blue Lock: Cuộc Chiến');
        $this->movie('Blue Lock: Phần Hai');

        $result = $this->lookup('blu lok');

        $this->assertSame('clarify_support', $result['intent']);
        $this->assertSame(['Blue Lock: Cuộc Chiến', 'Blue Lock: Phần Hai'], $this->titles($result));
    }

    public function test_short_unrelated_hidden_and_different_sequel_titles_do_not_autocorrect(): void
    {
        $this->movie('Avatar 2');
        $this->movie('Clayface', Phim::NGUNG_CHIEU);

        foreach (['avatr', 'Thời tiết', 'clayfcae', 'Avatar 3'] as $query) {
            $result = $this->lookup($query);

            $this->assertSame('cinema_scope', $result['intent'], $query);
            $this->assertSame([], $this->titles($result), $query);
        }
    }

    private function movie(string $title, int $status = Phim::DANG_CHIEU): void
    {
        DB::table('phims')->insert(['ten_phim' => $title, 'tinh_trang' => $status]);
    }

    private function lookup(string $query): array
    {
        return $this->app->make(CinemaChatDataService::class)->answer([
            'intent' => 'movie_detail',
            'movie_query' => $query,
        ]);
    }

    private function titles(array $result): array
    {
        return array_column($result['data']['movies'] ?? [], 'ten_phim');
    }
}
