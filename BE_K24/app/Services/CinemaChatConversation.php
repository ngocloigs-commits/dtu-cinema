<?php

namespace App\Services;

use App\Contracts\ChatIntentProvider;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/** Model interpretations are proposals; only validated slots reach fixed business queries. */
final class CinemaChatConversation
{
    public function __construct(
        private ChatIntentProvider $interpreter,
        private ChatIntentPlan $validator,
        private ChatInputGuard $input,
        private ChatConversationContext $context,
        private CinemaChatParser $fallback,
        private CinemaChatDataService $catalog,
        private ChatbotSupportService $support,
        private GuardedChatResponse $presentation,
    ) {
    }

    public function answer(string $message, ?string $token, bool $loggedIn, string $owner): array
    {
        $now = CarbonImmutable::now(CinemaChatParser::TIMEZONE);
        $previous = $this->context->read($token, $owner, $now);
        $inspection = $this->input->inspect($message);
        if (!$inspection['allowed']) {
            return $this->notice('cinema_scope', 'Mình chỉ hỗ trợ thông tin rạp. Bạn bỏ thông tin cá nhân, mật khẩu hoặc yêu cầu thay đổi dữ liệu khỏi câu hỏi nhé.');
        }
        $message = $inspection['message'];
        $explicitTitles = $this->explicitTitles($message);
        $deterministic = $this->fallback->parse($message, $now, $explicitTitles);
        if ($deterministic['route'] === 'refuse') return $this->notice('cinema_scope', $deterministic['reply']);
        if ($deterministic['route'] === 'clarify') return $this->notice('clarify_support', $deterministic['reply']);

        $directNearestLookup = $this->isDirectNearestLookup($message, $deterministic['filters'], $explicitTitles);
        try {
            $proposal = $this->dateOnlyFollowup($deterministic['filters'], $previous);
            if ($proposal === null && !$directNearestLookup && empty($deterministic['filters']['recommendation'])) {
                $proposal = $this->interpreter->plan($message, $previous);
            }
            // Check again here even if a provider already validated its JSON.
            $plan = $this->validator->validate($proposal, $now);
        } catch (\Throwable) {
            $plan = null;
        }

        $plan = $this->seatPriceFollowup($deterministic['filters'], $previous, $message) ?? $plan;
        if ($plan !== null) {
            if ($plan['intent'] === 'unknown') return $this->notice('cinema_scope', 'Mình chỉ hỗ trợ phim, lịch chiếu, giá vé, ghế và hướng dẫn sử dụng DTU Cinema.');
            $plan = $this->recoverMovieHint($plan, $deterministic['filters'], $explicitTitles, $message);
            if ($plan['needs_clarification']) return $this->notice('clarify_support', 'Bạn nói rõ tên phim, ngày hoặc loại ghế muốn hỏi nhé.');
            if ($explicitTitles !== [] && $plan['movie_query'] !== null
                && !in_array(CinemaChatParser::normalize($plan['movie_query']), array_map([CinemaChatParser::class, 'normalize'], $explicitTitles), true)) {
                return $this->notice('clarify_support', 'Mình chưa chắc tên phim cần tra. Bạn xác nhận lại tên phim nhé.');
            }
            $plan = $this->constrainExplicitSlots($plan, $deterministic, $message);
            $plan = $this->preserveExplicitFollowup($plan, $deterministic, $previous, $message, $now);
            if ($plan['intent'] === 'movies' && ($plan['date_offset'] !== null || $plan['date_from'] !== null
                || $plan['time_from'] !== null || $plan['time_to'] !== null)) {
                $plan['intent'] = 'showtimes';
            }
            $slots = $this->mergeSlots($plan, $previous, $now);
            if ($slots === null) return $this->notice('clarify_support', 'Bạn đang hỏi về phim nào? Hãy gửi tên phim để mình tra đúng thông tin.');
            if (str_ends_with($slots['intent'], '_help')) {
                $questions = ['booking_help' => 'Cách đặt vé', 'payment_help' => 'Hướng dẫn thanh toán',
                    'voucher_help' => 'Cách dùng voucher', 'account_help' => 'Cách đăng nhập',
                    'refund_help' => 'Chính sách hủy vé hoàn tiền', 'contact_help' => 'Liên hệ rạp'];
                return $this->withContext($this->support->reply($questions[$slots['intent']], $loggedIn), [], $owner, $now);
            }
            $filters = $this->filters($slots);
            $filters['question'] = $message;
            $filters['status'] = $deterministic['filters']['status'] ?? 'all';
            $filters['exact_time'] = $deterministic['filters']['exact_time'] ?? false;
            $filters['nearest_requested'] = $deterministic['filters']['nearest_requested'] ?? false;
        } else {
            if ($deterministic['route'] === 'support') {
                $reply = $this->support->reply($message, $loggedIn);
                return $reply['handled'] ? $this->withContext($reply, [], $owner, $now)
                    : $this->notice('clarify_support', 'Bạn muốn tra thông tin nào trong hệ thống rạp?');
            }
            if ($deterministic['route'] !== 'catalog') return $this->notice('clarify_support', $deterministic['reply']);
            $filters = $deterministic['filters'];
            if (!empty($filters['recommendation']) && str_contains(CinemaChatParser::normalize($message), 'khac')) {
                $filters['exclude_movie_query'] = $previous['movie_query'] ?? null;
            }
            $slots = $this->fallbackSlots($filters, $previous, $message, $now);
            if ($slots === null) return $this->notice('clarify_support', 'Bạn đang hỏi về phim nào? Hãy gửi tên phim để mình tra đúng thông tin.');
            $status = $filters['status'] ?? 'all';
            $filters = array_replace($filters, $this->filters($slots));
            $filters['status'] = $status;
            $filters['question'] = $message;
        }

        if (!empty($filters['nearest_requested'])) {
            $searchText = CinemaChatParser::withoutTitles(CinemaChatParser::normalize($message), $explicitTitles);
            $filters['nearest_across_dates'] = !CinemaChatParser::hasDateExpression($searchText)
                && (str_contains($searchText, 'ngay gan nhat') || empty($previous['date_from'])
                    || ($directNearestLookup && $explicitTitles !== []));
        }

        // Keep model-suggested titles separate from arbitrary user instructions.
        $result = $this->catalog->answer($filters, $now);
        $movies = $result['data']['movies'] ?? array_map(fn ($row) => $row['movie'], $result['data']['showtimes'] ?? []);
        $titles = array_values(array_unique(array_column($movies, 'ten_phim')));
        if ($titles === [] && is_string($result['_resolved_movie'] ?? null)) $titles = [$result['_resolved_movie']];
        unset($result['_resolved_movie']);
        if (count($titles) === 1 && !in_array($result['intent'], ['clarify_support', 'cinema_scope'], true)) {
            // One matching show does not narrow an open search to that film.
            if (!empty($slots['movie_query']) || $explicitTitles !== [] || isset($result['data']['movies'])) {
                $slots['movie_query'] = $titles[0];
            }
            if (!empty($filters['nearest_across_dates'])
                && !empty($result['data']['showtimes'])) {
                $firstShow = $result['data']['showtimes'][0]['showtime'];
                $slots['date_from'] = $slots['date_to'] = $firstShow['ngay_chieu'];
                $slots['time_from'] = $slots['time_to'] = substr($firstShow['thoi_gian_bat_dau'], 0, 5);
            }
        } elseif (!empty($slots['movie_query']) || in_array($result['intent'], ['clarify_support', 'cinema_scope'], true)) {
            // Do not remember a hallucinated or ambiguous title as a selected movie.
            $slots = [];
        }

        return $this->withContext($this->presentation->apply($result), $slots, $owner, $now);
    }

    private function isDirectNearestLookup(string $message, array $filters, array $titles): bool
    {
        if (($filters['intent'] ?? null) !== 'showtimes' || empty($filters['nearest_requested']) || count($titles) > 1) {
            return false;
        }

        $text = CinemaChatParser::withoutTitles(CinemaChatParser::normalize($message), $titles);
        $suffix = $titles === [] ? '' : '(?: cua phim)?(?: ngay \d{4}-\d{2}-\d{2})?';

        return (bool) preg_match('/\A(?:con )?suat(?: chieu)? gan nhat'.$suffix.'\z/', $text);
    }

    private function dateOnlyFollowup(array $filters, array $previous): ?array
    {
        if (empty($filters['date_followup']) || !in_array($previous['intent'] ?? null, ['showtimes', 'ticket_prices', 'seat_availability'], true)) {
            return null;
        }

        // Only the date changed, so the previous time range and seat filters still apply.
        return array_replace($previous, [
            'date_from' => $filters['date_from'],
            'date_to' => $filters['date_to'],
            'date_offset' => null,
            'mode' => 'continue',
            'needs_clarification' => false,
        ]);
    }

    private function seatPriceFollowup(array $filters, array $previous, string $message): ?array
    {
        if (($previous['intent'] ?? null) !== 'ticket_prices' || empty($filters['seat_type'])) {
            return null;
        }

        $text = CinemaChatParser::normalize($message);
        if (!preg_match('/\A(?:(?:con|doi sang|chuyen sang) )?(?:ghe|ve) (?:thuong|vip|doi)(?: (?:thi sao|the nao|nhe|nha))?\z/', $text)) {
            return null;
        }

        return array_replace($previous, [
            'seat_type' => $filters['seat_type'],
            'date_offset' => null,
            'mode' => 'continue',
            'needs_clarification' => false,
        ]);
    }

    private function recoverMovieHint(array $plan, array $filters, array $titles, string $message): array
    {
        if ($plan['mode'] !== 'replace' || $plan['movie_query'] !== null || $titles !== []
            || !in_array($plan['intent'], ['movie_detail', 'showtimes', 'ticket_prices', 'seat_availability'], true)) {
            return $plan;
        }

        $plan['movie_query'] = $this->catalog->resolveMovieHint($filters['movie_query'] ?? '');
        $lookup = $plan['intent'] === 'seat_availability' ? 'showtimes' : $plan['intent'];

        // A unique title and independently parsed day and time complete a schedule request.
        if ($plan['movie_query'] !== null && ($filters['intent'] ?? null) === $lookup && !empty($filters['time_from'])
            && CinemaChatParser::hasDateExpression(CinemaChatParser::normalize($message))) {
            $plan['needs_clarification'] = false;
        }

        return $plan;
    }

    private function mergeSlots(array $plan, array $previous, CarbonImmutable $now): ?array
    {
        if ($plan['mode'] === 'continue' && $previous === []) return null;
        $slots = $plan['mode'] === 'continue' ? $previous : array_fill_keys(ChatIntentPlan::CONTEXT_KEYS, null);
        if ($plan['movie_query'] !== null && $plan['movie_query'] !== ($previous['movie_query'] ?? null)) {
            $slots = array_fill_keys(ChatIntentPlan::CONTEXT_KEYS, null);
        }
        foreach (ChatIntentPlan::CONTEXT_KEYS as $key) {
            if ($plan[$key] !== null) $slots[$key] = $plan[$key];
        }
        if ($plan['date_offset'] !== null || $plan['date_from'] !== null) {
            $slots['date_from'] = $plan['date_offset'] !== null ? $now->addDays($plan['date_offset'])->toDateString() : $plan['date_from'];
            $slots['date_to'] = $plan['date_to'] ?? $slots['date_from'];
            $slots['time_from'] = $plan['time_from'];
            $slots['time_to'] = $plan['time_to'];
        }
        if ($this->validator->validate(array_replace(array_fill_keys(ChatIntentPlan::KEYS, null), $slots, [
            'mode' => 'continue', 'needs_clarification' => false,
        ]), $now) === null) return null;

        return $slots;
    }

    private function preserveExplicitFollowup(array $plan, array $parsed, array $previous, string $message, CarbonImmutable $now): array
    {
        if ($plan['mode'] !== 'replace' || empty($previous['movie_query']) || $plan['movie_query'] !== null
            || !in_array($plan['intent'], ['showtimes', 'ticket_prices', 'seat_availability'], true)
            || ($parsed['route'] ?? '') !== 'catalog' || $this->explicitTitles($message) !== []
            || trim($parsed['filters']['movie_query'] ?? '') !== '') return $plan;

        $text = CinemaChatParser::normalize($message);
        if (preg_match('/\b(bo qua|bat dau lai|tat ca|danh sach|khong lay|doi phim)\b/', $text)
            || !preg_match('/\b(vay|con|phim do|phim nay|suat do|doi sang)\b/', $text)) return $plan;

        // A clearly referential slot change cannot silently discard the selected movie.
        $inferred = $this->fallbackSlots($parsed['filters'], $previous, $message, $now);
        if (($inferred['movie_query'] ?? null) === $previous['movie_query']) $plan['mode'] = 'continue';
        return $plan;
    }

    private function filters(array $slots): array
    {
        return [
            'intent' => $slots['intent'] === 'seat_availability' ? 'showtimes' : $slots['intent'],
            'question' => '', 'movie_query' => $slots['movie_query'] ?? '', 'genre' => $slots['genre'] ?? '',
            'status' => 'all', 'date_from' => $slots['date_from'] ?? null, 'date_to' => $slots['date_to'] ?? null,
            'time_from' => $slots['time_from'] ?? '', 'time_to' => $slots['time_to'] ?? '',
            'seat_type' => $slots['seat_type'] ?? '', 'ticket_count' => $slots['ticket_count'] ?? null,
        ];
    }

    private function fallbackSlots(array $filters, array $previous, string $message, CarbonImmutable $now): ?array
    {
        $slots = array_fill_keys(ChatIntentPlan::CONTEXT_KEYS, null);
        foreach ($slots as $key => $_) if (isset($filters[$key]) && $filters[$key] !== '') $slots[$key] = $filters[$key];
        $text = CinemaChatParser::normalize($message);
        $explicitTitles = $this->explicitTitles($message);
        $reference = (bool) preg_match('/\b(con(?! (?:ghe|ve|suat)\b)|phim do|phim nay|suat do|doi sang|vay|gia hien tai)\b/', $text);
        $slotOnly = trim((string) ($filters['movie_query'] ?? '')) === '';
        $generalList = ($filters['intent'] ?? '') === 'movies' || !empty($filters['recommendation']);
        $followup = !$generalList && $explicitTitles === [] && ($slotOnly || $reference);
        // An unknown explicit title must never be replaced by the previous selection.
        if (preg_match('/\bphim\s+(?!do\b|nay\b)/', $text) && !$slotOnly) $followup = false;
        $subjectlessPrice = $slots['intent'] === 'ticket_prices' && $slotOnly
            && !preg_match('/\b(?:gia ve|gia ghe|gia phim|tien ve|ve (?:thuong|vip|doi))\b/', $text);
        if ($followup && empty($previous['movie_query']) && ($reference || $subjectlessPrice)) return null;
        if ($followup && !empty($previous['movie_query'])) {
            $slots['movie_query'] = $previous['movie_query'] ?? null;
            $newDay = CinemaChatParser::hasDateExpression($text);
            $newClock = CinemaChatParser::hasClockExpression($text);
            if (!preg_match('/\b(noi dung|chi tiet|dao dien|dien vien|thoi luong|gia|tien|lich)\b/', $text)) {
                $slots['intent'] = in_array($previous['intent'], ['showtimes', 'ticket_prices', 'seat_availability'], true)
                    ? $previous['intent'] : (($newDay || $newClock || isset($slots['seat_type']) || str_contains($text, 'suat')) ? 'showtimes' : $slots['intent']);
            }
            if (!$newDay) {
                $slots['date_from'] = $previous['date_from'];
                $slots['date_to'] = $previous['date_to'];
            }
            if (!$newDay && !$newClock) {
                $slots['time_from'] ??= $previous['time_from'];
                $slots['time_to'] ??= $previous['time_to'];
            }
            $slots['seat_type'] ??= $previous['seat_type'];
            $slots['ticket_count'] ??= $previous['ticket_count'];
        }
        return $slots;
    }

    private function explicitTitles(string $message): array
    {
        $text = ' '.CinemaChatParser::normalize($message).' ';
        $titles = DB::table('phims')->whereIn('tinh_trang', [1, 2])->pluck('ten_phim')
            ->filter(function ($title) use ($text) {
                $name = CinemaChatParser::normalize($title);
                $search = $text;
                if ($name === 'mai') {
                    // A one-word title must not consume the day in "ngày mai" or "tối mai".
                    $search = preg_replace('/\b(?:ngay|toi|sang|chieu) mai\b/', ' ', $search) ?? $search;
                    if (preg_match('/^\s*(?:con )?mai\s+\S/', $search)) return false;
                }
                return str_contains($search, ' '.$name.' ');
            })->unique()->all();
        return array_values(array_filter($titles, static function ($title) use ($titles) {
            foreach ($titles as $other) {
                if ($title !== $other && str_contains(' '.CinemaChatParser::normalize($other).' ', ' '.CinemaChatParser::normalize($title).' ')) return false;
            }
            return true;
        }));
    }

    private function constrainExplicitSlots(array $plan, array $parsed, string $message): array
    {
        if (($parsed['route'] ?? '') !== 'catalog') return $plan;
        $text = CinemaChatParser::withoutTitles(CinemaChatParser::normalize($message), $this->explicitTitles($message));
        $filters = $parsed['filters'];
        if (CinemaChatParser::hasDateExpression($text)) {
            $plan['date_offset'] = null;
            $plan['date_from'] = $filters['date_from'];
            $plan['date_to'] = $filters['date_to'];
        }
        if (($filters['time_from'] ?? '') !== '' || ($filters['time_to'] ?? '') !== '') {
            $plan['time_from'] = $filters['time_from'] ?: null;
            $plan['time_to'] = $filters['time_to'] ?: null;
        }
        if (($filters['seat_type'] ?? '') !== '') $plan['seat_type'] = $filters['seat_type'];
        if (($filters['ticket_count'] ?? null) !== null) $plan['ticket_count'] = $filters['ticket_count'];
        return $plan;
    }

    private function withContext(array $response, array $slots, string $owner, CarbonImmutable $now): array
    {
        $response['context'] = $slots === [] ? null : $this->context->issue($slots, $owner, $now);
        return $response;
    }

    private function notice(string $intent, string $reply): array
    {
        return ['status' => true, 'handled' => true, 'intent' => $intent, 'confidence' => 0,
            'reply' => $reply, 'type' => null, 'data' => [], 'actions' => [], 'context' => null];
    }
}
