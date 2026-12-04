<?php

namespace App\Services;

use App\Models\Phim;
use App\Models\Ve;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Public SELECT-only projections, deliberately independent of booking lifecycle services. */
final class CinemaChatDataService
{
    private const MOVIE_FIELDS = [
        'id', 'ten_phim', 'the_loai', 'thoi_luong', 'ngay_phat_hanh', 'noi_dung',
        'dao_dien', 'dien_vien', 'quoc_gia', 'ngon_ngu', 'hinh_anh', 'trailer', 'tinh_trang',
    ];

    public function answer(array $filters, ?CarbonImmutable $now = null): array
    {
        $now = ($now ?? CarbonImmutable::now(CinemaChatParser::TIMEZONE))->setTimezone(CinemaChatParser::TIMEZONE);
        $intent = $filters['intent'] ?? 'movies';
        if (!in_array($intent, ['movies', 'movie_detail', 'showtimes', 'ticket_prices'], true)) {
            return $this->response('clarify_support', 'Bạn muốn hỏi về phim, lịch chiếu hay giá vé?', $now);
        }

        // Resolve against all public titles before limiting displayed results.
        $catalog = $this->publicCatalog();
        $question = !empty($filters['recommendation']) ? '' : CinemaChatParser::normalize((string) ($filters['question'] ?? ''));
        $title = CinemaChatParser::normalize((string) ($filters['movie_query'] ?? ''));
        $matched = $catalog->filter(function ($movie) use ($question, $title) {
            $name = CinemaChatParser::normalize($movie->ten_phim);
            $search = $question;
            if ($name === 'mai' && $title !== $name) {
                $search = preg_replace('/\b(?:ngay|toi|sang|chieu) mai\b|^(?:con )?mai\s+/', ' ', $search) ?? $search;
            }
            return $name !== '' && ($name === $title || ($search !== '' && str_contains(' '.$search.' ', ' '.$name.' ')));
        });
        if ($matched->isNotEmpty()) {
            // A title like "Avatar" is not a separate selection inside "Avatar 2".
            $matched = $matched->reject(function ($movie) use ($matched) {
                $name = CinemaChatParser::normalize($movie->ten_phim);
                return $matched->contains(function ($other) use ($movie, $name) {
                    $otherName = CinemaChatParser::normalize($other->ten_phim);
                    return $other->id !== $movie->id && $otherName !== $name && str_contains(' '.$otherName.' ', ' '.$name.' ');
                });
            });
            $catalog = $matched;
        } elseif ($title !== '') {
            $catalog = $this->titleMatches($catalog, $title);
        } elseif ($intent === 'movie_detail') {
            return $this->response('clarify_support', 'Bạn muốn xem thông tin của phim nào? Hãy gửi tên phim nhé.', $now);
        }

        $status = match ($filters['status'] ?? 'all') {
            'now_showing' => Phim::DANG_CHIEU,
            'upcoming' => Phim::SAP_CHIEU,
            default => null,
        };
        $genre = CinemaChatParser::normalize((string) ($filters['genre'] ?? ''));
        $excludedTitle = CinemaChatParser::normalize((string) ($filters['exclude_movie_query'] ?? ''));
        $catalog = $catalog->filter(fn ($movie) => ($status === null || (int) $movie->tinh_trang === $status)
            && ($genre === '' || str_contains(CinemaChatParser::normalize($movie->the_loai ?? ''), $genre))
            && ($excludedTitle === '' || CinemaChatParser::normalize($movie->ten_phim) !== $excludedTitle))->values();
        if ($catalog->isEmpty()) {
            return $this->response('cinema_scope', 'Mình chỉ tra cứu thông tin phim công khai của DTU Cinema. Chưa tìm thấy phim phù hợp; bạn gửi đúng tên phim hoặc hỏi về lịch chiếu, giá vé nhé.', $now);
        }
        if (($title !== '' || $matched->isNotEmpty()) && $catalog->count() > 1) {
            return $this->movieResponse($catalog, 'clarify_support', $now, 'Có nhiều phim phù hợp. Bạn chọn hoặc gửi đầy đủ tên một phim nhé.');
        }

        if (in_array($intent, ['showtimes', 'ticket_prices'], true)) {
            return $this->showtimeResponse($catalog, $filters, $now);
        }
        $recommendationStatus = ($filters['status'] ?? '') === 'upcoming' ? 'sắp chiếu' : 'đang chiếu';
        $intro = !empty($filters['recommendation'])
            ? 'Bạn có thể tham khảo các phim '.$recommendationStatus.' dưới đây. Mình đang gợi ý theo danh sách phim của rạp, chưa giới hạn theo giờ đã hỏi trước đó. Bạn thích thể loại nào hoặc muốn xem ngày, giờ nào?'
            : null;
        return $this->movieResponse($catalog, $intent === 'movie_detail' ? 'cinema_movie_detail' : 'cinema_catalog', $now, $intro);
    }

    public function lookup(array $filters, ?CarbonImmutable $now = null): array
    {
        return $this->answer($filters, $now);
    }

    public function resolveMovieHint(string $candidate): ?string
    {
        $title = CinemaChatParser::normalize($candidate);
        if (strlen($title) < 7) return null;

        $catalog = $this->publicCatalog();
        $exact = $catalog->filter(fn ($movie) => CinemaChatParser::normalize($movie->ten_phim) === $title);
        $matches = $exact->isEmpty() ? $this->titleMatches($catalog, $title) : $exact;

        return $matches->count() === 1 ? $matches->first()->ten_phim : null;
    }

    private function publicCatalog(): Collection
    {
        return DB::table('phims')->whereIn('tinh_trang', [Phim::SAP_CHIEU, Phim::DANG_CHIEU])
            ->orderBy('ten_phim')->orderBy('id')->get(['id', 'ten_phim', 'the_loai', 'tinh_trang']);
    }

    private function titleMatches(Collection $catalog, string $title): Collection
    {
        $partial = $catalog->filter(fn ($movie) => str_contains(CinemaChatParser::normalize($movie->ten_phim), $title));

        return $partial->isEmpty() && strlen($title) >= 7 ? $this->similarTitles($catalog, $title) : $partial;
    }

    private function similarTitles(Collection $catalog, string $title): Collection
    {
        preg_match_all('/\d+/', $title, $requestedNumbers);

        return $catalog->filter(function ($movie) use ($title, $requestedNumbers) {
            [$mainTitle] = preg_split('/\s*:\s*|\s+[-–—]\s+/u', $movie->ten_phim, 2);
            foreach ([$movie->ten_phim, $mainTitle] as $candidate) {
                $name = CinemaChatParser::normalize($candidate);
                preg_match_all('/\d+/', $name, $candidateNumbers);

                // Keep installment numbers exact and only accept small changes in longer titles.
                if (strlen($name) >= 7 && $candidateNumbers[0] === $requestedNumbers[0] && levenshtein($title, $name) <= 2) {
                    return true;
                }
            }
            return false;
        });
    }

    private function movieResponse(Collection $catalog, string $intent, CarbonImmutable $now, ?string $intro = null): array
    {
        $movies = $this->publicMovies($catalog->take(6)->pluck('id')->all());
        $lines = $movies->map(function (array $movie) use ($intent) {
            $details = array_filter([
                (int) $movie['tinh_trang'] === Phim::SAP_CHIEU ? 'sắp chiếu' : 'đang chiếu',
                $movie['the_loai'],
                $movie['thoi_luong'] ? $movie['thoi_luong'].' phút' : null,
                $movie['ngay_phat_hanh'] ? 'khởi chiếu '.$movie['ngay_phat_hanh'] : null,
            ]);
            $line = '- '.$movie['ten_phim'].' — '.implode(', ', $details).'.';
            if ($intent === 'cinema_movie_detail') {
                foreach (['dao_dien' => 'Đạo diễn', 'dien_vien' => 'Diễn viên', 'quoc_gia' => 'Quốc gia', 'ngon_ngu' => 'Ngôn ngữ'] as $field => $label) {
                    $line .= "\n".$label.': '.($movie[$field] ?: 'chưa cập nhật').'.';
                }
                $line .= "\nNội dung: ".($movie['noi_dung'] ? Str::limit($movie['noi_dung'], 1200) : 'chưa cập nhật').'.';
            }
            return $line;
        });
        $intro ??= $intent === 'cinema_movie_detail' ? 'Thông tin phim trong hệ thống:' : 'Các phim phù hợp trong hệ thống:';
        return $this->response($intent, $intro."\n".$lines->implode("\n"), $now, 'movie-list', [
            'movies' => $movies->values()->all(), 'mode' => 'browse', 'truncated' => $catalog->count() > 6,
        ]);
    }

    private function showtimeResponse(Collection $catalog, array $filters, CarbonImmutable $now): array
    {
        $from = (string) ($filters['date_from'] ?? $now->toDateString());
        $to = (string) ($filters['date_to'] ?? (($filters['intent'] ?? '') === 'ticket_prices' ? $now->addDays(6)->toDateString() : $from));
        $nearestRequested = !empty($filters['nearest_requested']);
        $question = CinemaChatParser::withoutTitles(CinemaChatParser::normalize((string) ($filters['question'] ?? '')), $catalog->pluck('ten_phim')->all());
        if ($nearestRequested && ($filters['nearest_across_dates'] ?? str_contains($question, 'ngay gan nhat')) && !CinemaChatParser::hasDateExpression($question)) {
            $from = $now->toDateString();
            $to = $now->addDays(30)->toDateString();
        }
        $seatType = (string) ($filters['seat_type'] ?? '');
        $intent = ($filters['intent'] ?? '') === 'ticket_prices' ? 'cinema_prices' : 'cinema_showtimes';
        $tickets = $this->availableTickets($catalog, $filters, $from, $to, $now);
        $columns = ['shows.id', 'shows.id_phim', 'shows.ngay_chieu', 'shows.thoi_gian_bat_dau', 'shows.thoi_gian_ket_thuc', 'shows.tinh_trang', 'rooms.ten_phong'];
        $selectShows = fn (Builder $query) => (clone $query)->select($columns)
            ->selectRaw('MIN(ves.gia_ve) as price_min, MAX(ves.gia_ve) as price_max, COUNT(*) as available_seats')
            ->groupBy($columns)->havingRaw('COUNT(*) >= ?', [(int) ($filters['ticket_count'] ?? 1)]);
        $shows = $selectShows($tickets)->orderBy('shows.ngay_chieu')->orderBy('shows.thoi_gian_bat_dau')->orderBy('shows.id')->limit(9)->get();
        $nearbyTime = null;
        $requestedTime = $filters['time_from'] ?? '';
        $requiresExactTime = !empty($filters['exact_time']);
        if ($shows->isEmpty() && !$requiresExactTime && $from === $to && $requestedTime !== '' && $requestedTime === ($filters['time_to'] ?? '')) {
            // Exact requested minute is unavailable. Offer a labeled nearby start, never broaden a range.
            $clock = CarbonImmutable::parse($from.' '.$requestedTime, CinemaChatParser::TIMEZONE);
            $nearFilters = array_replace($filters, [
                'time_from' => $clock->subMinutes(90)->toDateString() === $from ? $clock->subMinutes(90)->format('H:i') : '00:00',
                'time_to' => $clock->addMinutes(90)->toDateString() === $from ? $clock->addMinutes(90)->format('H:i') : '23:59',
            ]);
            $nearTickets = $this->availableTickets($catalog, $nearFilters, $from, $to, $now);
            $candidates = $selectShows($nearTickets)->get();
            $nearest = $candidates->sortBy(fn ($show) => abs(CarbonImmutable::parse($from.' '.$show->thoi_gian_bat_dau, CinemaChatParser::TIMEZONE)->getTimestamp() - $clock->getTimestamp()))->first();
            if ($nearest) {
                $nearbyTime = substr($nearest->thoi_gian_bat_dau, 0, 5);
                $shows = $candidates->where('thoi_gian_bat_dau', $nearest->thoi_gian_bat_dau)->sortBy('id')->take(9)->values();
                $tickets = $nearTickets;
            }
        }
        if ($nearestRequested && $shows->isNotEmpty()) {
            // For an explicit nearest request, keep all rooms at the earliest eligible start.
            $first = $shows->first();
            $shows = $shows->filter(fn ($show) => $show->ngay_chieu === $first->ngay_chieu
                && $show->thoi_gian_bat_dau === $first->thoi_gian_bat_dau)->values();
            $from = $to = $first->ngay_chieu;
        }
        $truncated = $shows->count() > 8;
        $shows = $shows->take(8);
        $scope = $from === $to ? 'ngày '.$from : 'từ '.$from.' đến '.$to;
        if ($shows->isEmpty()) {
            $selectedMovies = $catalog->count() === 1 ? $this->publicMovies($catalog->pluck('id')->all())->all() : [];
            $subject = $selectedMovies ? ' cho phim '.$selectedMovies[0]['ten_phim'] : '';
            $clockScope = $requestedTime !== '' && $requestedTime === ($filters['time_to'] ?? '')
                ? ' lúc '.$requestedTime
                : (($filters['time_from'] ?? '') !== '' ? ' từ '.$filters['time_from'] : '');
            if (($filters['time_to'] ?? '') !== '' && $requestedTime !== $filters['time_to']) $clockScope .= ' đến '.$filters['time_to'];
            $reply = 'Mình chưa tìm thấy suất chiếu còn vé'.$subject.' '.$scope.$clockScope.'.';
            // An alternative is explicitly labeled and never masquerades as a match for the requested date/time.
            if ($selectedMovies && !$requiresExactTime && (($filters['time_from'] ?? '') === ($filters['time_to'] ?? ''))) {
                $alternativeFilters = array_replace($filters, ['time_from'=>'', 'time_to'=>'']);
                $alternativeFrom = max($from, $now->toDateString());
                $alternativeTo = $now->addDays(30)->toDateString();
                if ($alternativeFrom <= $alternativeTo) {
                    $alternative = $selectShows($this->availableTickets($catalog, $alternativeFilters, $alternativeFrom, $alternativeTo, $now))
                        ->orderBy('shows.ngay_chieu')->orderBy('shows.thoi_gian_bat_dau')->orderBy('shows.id')->first();
                    if ($alternative) $reply .= ' Lịch thay thế gần nhất còn vé: '.$alternative->ngay_chieu.' lúc '.substr($alternative->thoi_gian_bat_dau,0,5)
                        .' — '.$this->plain($alternative->ten_phong).'. Bạn có thể hỏi ngày gần nhất để xem chi tiết suất này.';
                }
            }
            if ($intent === 'cinema_prices') $reply .= ' Chưa có giá vé đang mở bán cho đúng lựa chọn này.';
            $response = $this->response($intent, $reply, $now, null, [
                'date_from' => $from, 'date_to' => $to, 'showtimes' => [], 'price_groups' => [], 'truncated' => false,
            ]);
            // Internal resolution metadata is removed by the conversation before the API response.
            $response['_resolved_movie'] = $selectedMovies[0]['ten_phim'] ?? null;
            return $response;
        }

        $movies = $this->publicMovies($shows->pluck('id_phim')->unique()->all())->keyBy('id');
        $items = $shows->map(function ($show) use ($movies) {
            $projection = (array) $show;
            foreach (['id', 'id_phim', 'tinh_trang', 'price_min', 'price_max', 'available_seats'] as $field) {
                $projection[$field] = (int) $projection[$field];
            }
            $projection['ten_phong'] = $this->plain($projection['ten_phong']);
            return ['movie' => $movies->get($show->id_phim), 'showtime' => $projection];
        })->values();
        $lines = $items->map(function (array $item) use ($seatType) {
            $show = $item['showtime'];
            $seat = match ($seatType) {
                'ghe_thuong' => 'ghế thường', 'ghe_vip' => 'ghế VIP', 'ghe_doi' => 'ghế đôi', default => 'vị trí ghế',
            };
            $price = $this->currency($show['price_min']);
            if ($show['price_min'] !== $show['price_max']) {
                $price .= ' - '.$this->currency($show['price_max']);
            }
            return '- '.$item['movie']['ten_phim'].' — '.$show['ngay_chieu'].' '.substr($show['thoi_gian_bat_dau'], 0, 5)
                .' — '.$show['ten_phong'].' — '.$price.' / '.$seat.', còn '.$show['available_seats'].' vị trí ghế.';
        });
        $data = ['showtimes' => $items->all(), 'date_from' => $from, 'date_to' => $to, 'truncated' => $truncated];
        if ($intent === 'cinema_prices') {
            $data['price_groups'] = (clone $tickets)->whereIn('shows.id', $shows->pluck('id')->all())
                ->select('ves.ma_loai_ghe as seat_type')
                ->selectRaw('MIN(ves.gia_ve) as min_price, MAX(ves.gia_ve) as max_price, COUNT(*) as available_seats')
                ->groupBy('ves.ma_loai_ghe')->orderBy('ves.ma_loai_ghe')->get()
                ->map(fn ($row) => ['seat_type' => $row->seat_type, 'min_price' => (int) $row->min_price, 'max_price' => (int) $row->max_price, 'available_seats' => (int) $row->available_seats])->all();
        }
        $intro = $nearbyTime !== null
            ? 'Không có suất còn vé bắt đầu đúng '.$requestedTime.' '.$scope.'. Suất gần nhất bắt đầu lúc '.$nearbyTime.':'
            : ($nearestRequested ? 'Suất chiếu gần nhất còn vé '.$scope.':' : 'Các suất chiếu còn vé '.$scope.':');
        $reply = $intro."\n".$lines->implode("\n")."\nGiá và ghế trống được kiểm tra khi trả lời; bạn kiểm tra lại trước khi xác nhận đặt vé.";
        if ($truncated) {
            $reply .= ' Đang hiển thị 8 suất đầu tiên; bạn có thể chọn ngày hoặc giờ cụ thể hơn.';
        }
        return $this->response($intent, $reply, $now, 'showtime-list', $data);
    }

    private function availableTickets(Collection $catalog, array $filters, string $from, string $to, CarbonImmutable $now): Builder
    {
        $query = DB::table('ves')->join('suat_chieus as shows', 'shows.id', '=', 'ves.id_suat_chieu')
            ->join('phong_chieus as rooms', 'rooms.id', '=', 'shows.id_phong_chieu')
            ->whereIn('shows.id_phim', $catalog->where('tinh_trang', Phim::DANG_CHIEU)->pluck('id')->all())
            ->where('shows.tinh_trang', 1)->where('rooms.is_active', 1)->where('rooms.tinh_trang', 1)
            ->whereBetween('shows.ngay_chieu', [$from, $to])
            ->where('ves.tinh_trang', Ve::CHUA_THANH_TOAN)->where('ves.id_don_hang', 0)->where('ves.gia_ve', '>=', 0)
            ->whereExists(function ($seat) {
                $seat->selectRaw('1')->from('ghes')->whereColumn('ghes.id_phong_chieu', 'shows.id_phong_chieu')
                    ->whereColumn('ghes.ten_ghe', 'ves.ten_ghe')->where('ghes.tinh_trang', 1);
            })
            ->where(function ($future) use ($now) {
                $future->where('shows.ngay_chieu', '>', $now->toDateString())
                    ->orWhere(function ($today) use ($now) {
                        $today->where('shows.ngay_chieu', $now->toDateString())->where('shows.thoi_gian_bat_dau', '>', $now->format('H:i:s'));
                    });
            });
        if (in_array($filters['seat_type'] ?? '', CinemaChatParser::SEAT_TYPES, true)) {
            $query->where('ves.ma_loai_ghe', $filters['seat_type']);
        }
        foreach (['time_from' => '>=', 'time_to' => '<='] as $field => $operator) {
            if (($filters[$field] ?? '') !== '') {
                $query->where('shows.thoi_gian_bat_dau', $operator, $filters[$field].($field === 'time_to' ? ':59' : ':00'));
            }
        }
        return $query;
    }

    private function publicMovies(array $ids): Collection
    {
        return DB::table('phims')->whereIn('id', $ids)->whereIn('tinh_trang', [Phim::SAP_CHIEU, Phim::DANG_CHIEU])
            ->orderBy('ten_phim')->orderBy('id')->get(self::MOVIE_FIELDS)->map(function ($movie) {
                $projection = (array) $movie;
                foreach ($projection as $field => $value) {
                    if (in_array($field, ['id', 'thoi_luong', 'tinh_trang'], true)) {
                        $projection[$field] = $value === null ? null : (int) $value;
                    } elseif (in_array($field, ['hinh_anh', 'trailer'], true)) {
                        $projection[$field] = $this->safeUrl((string) $value);
                    } else {
                        $projection[$field] = $this->plain((string) $value);
                    }
                }
                return $projection;
            });
    }

    private function response(string $intent, string $reply, CarbonImmutable $now, ?string $type = null, array $data = []): array
    {
        return [
            'status' => true, 'handled' => true, 'intent' => $intent, 'confidence' => 1,
            'reply' => $reply, 'type' => $type,
            'data' => $data + ['source' => 'database', 'captured_at' => $now->toIso8601String()], 'actions' => [],
        ];
    }

    private function plain(string $value): string
    {
        return Str::squish(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', strip_tags($value)) ?? '');
    }

    private function safeUrl(string $value): string
    {
        $value = trim($value);
        if (preg_match('#^/(?!/)[^\\\\\x00-\x20]*$#', $value)) {
            return $value;
        }
        return filter_var($value, FILTER_VALIDATE_URL) && in_array(strtolower((string) parse_url($value, PHP_URL_SCHEME)), ['http', 'https'], true) ? $value : '';
    }

    private function currency(int $amount): string
    {
        return number_format($amount, 0, ',', '.').'đ';
    }
}
