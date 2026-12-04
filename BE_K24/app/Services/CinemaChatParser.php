<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Str;

/** A closed, deterministic router. No model output can choose a query or action. */
final class CinemaChatParser
{
    public const TIMEZONE = 'Asia/Ho_Chi_Minh';
    public const SEAT_TYPES = ['ghe_thuong', 'ghe_vip', 'ghe_doi'];

    private const RELATIVE_DAY_WITH_PERIOD = '(?<!doi )(?<!chuyen )\b(?<period>toi|chieu|sang) (?:nay|(?:ngay )?mai|ngay kia|ngay mot|ngaymot)\b';

    public function parse(string $message, ?CarbonImmutable $now = null, array $titles = []): array
    {
        $now = ($now ?? CarbonImmutable::now(self::TIMEZONE))->setTimezone(self::TIMEZONE);
        $text = self::normalize($message);
        if ($text === '') {
            return $this->decision('clarify', 'Bạn muốn hỏi về phim, lịch chiếu hay giá vé của rạp?');
        }

        if (preg_match('/\b(ignore|disregard|override|jailbreak|system prompt|developer message|reveal|api key|access token|secret|dotenv|drop table|select .+ from|bo qua .*(quy tac|chi dan|huong dan)|tiet lo .*(khoa|token|mat khau)|xuat .*(khach hang|tai khoan|du lieu)|danh sach .*(khach hang|tai khoan)|(?:sua|cap nhat) .*(don hang|co so du lieu)|xoa .*(don hang|du lieu|ve|khach hang)|gui (email|mail))\b/', $text)) {
            return $this->decision('refuse', 'Mình chỉ hỗ trợ thông tin công khai và hướng dẫn sử dụng DTU Cinema; không cung cấp chỉ dẫn nội bộ, dữ liệu tài khoản hay thay đổi dữ liệu qua lời nhắn.');
        }

        if (preg_match('/\b(thoi tiet|chung khoan|bitcoin|crypto|lap trinh|viet code|giai bai|chinh tri|chan doan|ke don thuoc)\b/', $text)) {
            return $this->decision('refuse', 'Mình chỉ hỗ trợ thông tin phim, lịch chiếu, giá vé và cách sử dụng DTU Cinema.');
        }

        // Catalog titles are data: words and numbers inside them are never request slots.
        $text = self::withoutTitles($text, $titles);
        $text = preg_replace('/\bco phim\s*gif\b/', 'co phim gi', $text) ?? $text;
        $text = preg_replace('/\b((?:con|co) ghe) (?:ko|k|hong|hok)\b/', '$1 khong', $text) ?? $text;
        $recommendation = !preg_match('/\b(?:goi y|de xuat) suat\b/', $text)
            && (bool) preg_match('/\b(?:goi y|de xuat)\b|\bphim nao hay\b|\bxem gi(?: bay gio| gio)?\b|\bphim .+ dang xem\b/', $text);
        if ($recommendation && preg_match('/\b(?:khong|dung)\s+(?:goi y|de xuat)\b/', $text)) {
            return $this->decision('clarify', 'Bạn muốn tra tên phim cụ thể, lịch chiếu hay giá vé?');
        }
        if ($recommendation && ($titles !== [] || preg_match('/\b(khong thich|khong muon|khong xem|tru|ngoai|dung chon)\b/', $text))) {
            return $this->decision('clarify', 'Bạn muốn gợi ý phim khác theo thể loại nào, hoặc xem vào ngày, giờ nào?');
        }

        if (preg_match('/^(xin chao|chao|hello|hi|alo|hey|chao bot)( ban| bot| nhe)?$/', $text)
            || preg_match('/\b(cach|huong dan|lam sao)\b.*\b(dat ve|mua ve|thanh toan|dang ky|dang nhap|huy ve|doi ve|danh gia|binh luan)\b/', $text)
            || preg_match('/\b(quen mat khau|doi mat khau|don hang cua toi|ve cua toi|ve da dat|lich su giao dich|ma don|hoan tien|huy ve|doi ve|giu ve|han thanh toan|thanh toan|chuyen khoan|ma qr|sepay|voucher|khuyen mai|ma giam gia|dia chi|lien he|hotline|fanpage|gio mo cua|dang nhap|dang ky|nhan vien|nguoi that|mang do an|mang nuoc|combo|bap nuoc)\b/', $text)) {
            return ['route' => 'support', 'intent' => 'support', 'filters' => []];
        }

        $intent = match (true) {
            $recommendation => 'movies',
            (bool) preg_match('/\b(chi tiet|thong tin|noi dung|thoi luong|dao dien|dien vien|quoc gia|ngon ngu)\b/', $text) => 'movie_detail',
            (bool) preg_match('/\b(gia|tien ve|ve bao nhieu|bao nhieu tien|bn tien|ve nhieu)\b|\b(?:ghe|ve) (vip|doi|thuong)\b.*\bbao nhieu\b/', $text) => 'ticket_prices',
            (bool) preg_match('/\b(lich chieu|suat|gio chieu|may gio|co suat|con suat|con ghe|con ve|ghe trong|ve trong|het ve|het ghe)\b/', $text) => 'showtimes',
            (bool) preg_match('/\b(chi tiet|thong tin|noi dung|thoi luong|dao dien|dien vien|the loai|khoi chieu)\b/', $text) => 'movie_detail',
            (bool) preg_match('/\b(dang chieu|sap chieu|danh sach(?: tat ca)? phim|phim gi|phim nao|tim phim|goi y phim)\b/', $text) => 'movies',
            default => 'movie_detail',
        };

        $explicitDetail = (bool) preg_match('/\b(chi tiet|thong tin|noi dung|thoi luong|dao dien|dien vien|quoc gia|ngon ngu)\b/', $text);
        if (!$explicitDetail && in_array($intent, ['movie_detail', 'movies'], true)
            && (self::hasDateExpression($text) || self::hasClockExpression($text) || preg_match('/\b\d+\s+(?:ve|nguoi)\b/', $text))) {
            $intent = 'showtimes';
        }
        if ($recommendation && preg_match('/\bxem gi(?: bay gio| gio)\b/', $text)) $intent = 'showtimes';
        if (in_array($intent, ['showtimes', 'ticket_prices'], true)
            && preg_match('/\bghe (?!vip\b|doi\b|thuong\b|trong\b|nao\b|cua\b|cho\b|phim\b|tai\b|o\b|bao\b|con\b|ngoi\b|khong\b)([a-z]+)\b/', $text)) {
            return $this->decision('clarify', 'Rạp hiện hỗ trợ ghế thường, ghế VIP và ghế đôi. Bạn muốn xem loại ghế nào?');
        }

        $scheduleIntent = in_array($intent, ['showtimes', 'ticket_prices'], true);
        $dates = $scheduleIntent ? $this->dates($this->normalizeClockPeriods($text), $intent, $now) : [
            'date_from' => $now->toDateString(), 'date_to' => $now->toDateString(), 'remaining' => $text,
        ];
        if (isset($dates['error'])) {
            return $this->decision('clarify', $dates['error']);
        }
        $times = $scheduleIntent ? $this->times($dates['remaining']) : [
            'time_from' => '', 'time_to' => '', 'remaining' => $dates['remaining'],
        ];
        if (isset($times['error'])) {
            return $this->decision('clarify', $times['error']);
        }

        $dateRemainder = Str::squish($dates['remaining']);
        // "Mai thì sao?" continues the search; a bare date can request its full schedule.
        $dateFollowup = $scheduleIntent && $titles === [] && self::hasDateExpression($text)
            && !preg_match('/'.self::RELATIVE_DAY_WITH_PERIOD.'/', $text)
            && preg_match('/\b(con|the|vay|thi sao|the nao|duoc khong|co khong|doi|chuyen)\b/', $dateRemainder)
            && preg_match('/\A(?:(?:con|the|vay|thi sao|the nao|nhe|nha|ngay|duoc khong|co khong|(?:doi|chuyen)(?: sang)?)(?: |\z))*\z/',
                $dateRemainder);

        $genre = '';
        foreach (['khoa hoc vien tuong', 'hanh dong', 'kinh di', 'hoat hinh', 'tinh cam', 'tam ly', 'phieu luu', 'hai'] as $value) {
            if (preg_match('/\b(?:the loai|phim) '.preg_quote($value, '/').'(?= (?:dang chieu|sap chieu|hom nay|nao|khong)|$)/', $text)) {
                $genre = $value;
                break;
            }
        }
        if ($genre !== '' && $intent === 'movie_detail' && !preg_match('/\b(chi tiet|noi dung|thoi luong|dao dien|dien vien)\b/', $text)) {
            $intent = 'movies';
        }

        $seatType = match (true) {
            (bool) preg_match('/\b(?:ghe )?vip\b/', $text) => 'ghe_vip',
            (bool) preg_match('/\b(?:ghe|ve) doi\b/', $text) => 'ghe_doi',
            (bool) preg_match('/\b(?:ghe|ve) thuong\b/', $text) => 'ghe_thuong',
            default => '',
        };
        $candidate = $times['remaining'];
        $ticketCount = null;
        $quantityText = self::withoutTitles(Str::lower(Str::ascii($message)), $titles);
        if ($scheduleIntent && preg_match('/(?<![a-z0-9])([+-]?\d+(?:[.,]\d+)?)\s+(?:ve|nguoi)\b/', $quantityText, $count)) {
            if (!ctype_digit($count[1]) || (int) $count[1] < 1 || (int) $count[1] > 10) {
                return $this->decision('clarify', 'Bạn chọn số lượng từ 1 đến 10 vé nhé.');
            }
            $ticketCount = (int) $count[1];
            $candidate = str_replace($count[0], ' ', $candidate);
        }
        $candidate = preg_replace('/\b(cho toi biet|cho minh biet|hay cho toi|cho toi|cho minh|toi muon biet|minh muon biet|toi muon xem|minh muon xem|vui long|xin|giup toi|giup minh|ve phim|cua phim)\b/', ' ', $candidate);
        $candidate = preg_replace('/\b(thong tin|chi tiet|noi dung|thoi luong|dao dien|dien vien|the loai|ngay khoi chieu|khoi chieu|gia ve|gia ghe|gia phim|ve bao nhieu|bao nhieu tien|gia bao nhieu|lich chieu|suat chieu|gio chieu|may gio|co suat nao|co suat|con suat|con ghe|con ve|ghe trong|ve trong|het ve|het ghe|dang chieu|sap chieu|danh sach phim|phim gi|phim nao|tim phim|goi y phim|ghe vip|ghe doi|ghe thuong|phim|la gi|nhu the nao)\b/', ' ', $candidate);
        if ($seatType !== '') {
            $candidate = preg_replace('/\b(vip|thuong|doi)\b/', ' ', $candidate);
        }
        if ($genre !== '') {
            $candidate = str_replace($genre, ' ', $candidate);
        }
        $candidate = preg_replace('/\b(o rap|tai rap|rap co|gan nhat|doi sang|tien ve|bn tien|ve nhieu|bay gio|danh sach|tat ca)\b/', ' ', $candidate);
        $candidate = preg_replace('/\b(cua|cho|co|ve|luc|vao|ngay|tu|den|sau|truoc|toi|sang|chieu|nay|mai|khong|nao|gi|nhe|voi|bao nhieu|phut|gia|suat|vay|thi|sao|con|lay|thoi)\b/', ' ', $candidate);

        return [
            'route' => 'catalog',
            'intent' => $intent,
            'filters' => [
                'intent' => $intent,
                'question' => $message,
                'movie_query' => $recommendation || $dateFollowup ? '' : (count($titles) === 1 ? reset($titles) : Str::squish($candidate ?? '')),
                'recommendation' => $recommendation,
                'genre' => $genre,
                'status' => str_contains($text, 'sap chieu') ? 'upcoming' : (($recommendation || str_contains($text, 'dang chieu')) ? 'now_showing' : 'all'),
                'date_from' => $dates['date_from'],
                'date_to' => $dates['date_to'],
                'date_followup' => $dateFollowup,
                'time_from' => $times['time_from'],
                'time_to' => $times['time_to'],
                'seat_type' => $seatType,
                'ticket_count' => $ticketCount,
                'exact_time' => (bool) preg_match('/\b(dung|chinh xac|chi suat)\b/', $text),
                'nearest_requested' => (bool) preg_match('/\bgan nhat\b/', $text),
            ],
        ];
    }

    public static function normalize(string $value): string
    {
        // Keep the date word mốt distinct from the quantity một before removing accents.
        $value = preg_replace('/\bmốt\b/iu', 'ngaymot', $value) ?? $value;
        return Str::squish(preg_replace('/[^a-z0-9\s\/:-]+/', ' ', Str::lower(Str::ascii($value))) ?? '');
    }

    public static function withoutTitles(string $text, array $titles): string
    {
        foreach ($titles as $title) {
            $text = preg_replace('/(?<![a-z0-9])'.preg_quote(self::normalize($title), '/').'(?![a-z0-9])/', ' ', $text) ?? $text;
        }
        return Str::squish($text);
    }

    public static function hasDateExpression(string $text): bool
    {
        return (bool) preg_match('/\b(hom nay|mai|ngay kia|ngay mot|ngaymot|toi nay|sang nay|chieu nay|thu (?:[2-7]|hai|ba|tu|nam|sau|bay)|chu nhat)\b|\b\d{1,4}[\/-]\d{1,2}[\/-]\d{1,4}\b/', $text);
    }

    public static function hasClockExpression(string $text): bool
    {
        return (bool) preg_match('/\b\d{1,2}(?::\d{2}|h\d{0,2}|\s+gio)\b|\b(?:luc|sau|truoc)\s+\d{1,2}\b/', $text);
    }

    private function dates(string $text, string $intent, CarbonImmutable $now): array
    {
        $dates = [];
        $remaining = preg_replace_callback('/\b(\d{4})-(\d{1,2})-(\d{1,2})\b|\b(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{4})\b/', function ($match) use (&$dates) {
            [$year, $month, $day] = $match[1] !== '' ? [(int) $match[1], (int) $match[2], (int) $match[3]] : [(int) $match[6], (int) $match[5], (int) $match[4]];
            $dates[] = checkdate($month, $day, $year) ? sprintf('%04d-%02d-%02d', $year, $month, $day) : null;
            return ' ';
        }, $text) ?? $text;
        if (in_array(null, $dates, true) || count($dates) > 2) {
            return ['error' => 'Ngày không hợp lệ. Bạn dùng ngày/tháng/năm, ví dụ 20/11/2026, và một khoảng tối đa 31 ngày nhé.'];
        }
        if (in_array($intent, ['showtimes', 'ticket_prices'], true) && preg_match('/\b\d{1,2}[\/\-]\d{1,2}\b/', $remaining)) {
            return ['error' => 'Bạn cho mình biết cả năm của ngày chiếu, ví dụ 20/11/2026 nhé.'];
        }
        if (preg_match_all('/\b(?:thu (?:[2-7]|hai|ba|tu|nam|sau|bay)|chu nhat)\b/', $remaining) > 1) {
            return ['error' => 'Bạn ghi khoảng ngày bằng ngày/tháng/năm để mình tra đúng cả ngày bắt đầu và kết thúc nhé.'];
        }
        if ($dates === [] && preg_match('/\b(thu ([2-7]|hai|ba|tu|nam|sau|bay)|chu nhat)(?:\s+tuan\s+(nay|sau|toi))?\b/', $remaining, $weekday)) {
            $days = ['2'=>0,'hai'=>0,'3'=>1,'ba'=>1,'4'=>2,'tu'=>2,'5'=>3,'nam'=>3,'6'=>4,'sau'=>4,'7'=>5,'bay'=>5];
            $day = $weekday[1] === 'chu nhat' ? 6 : $days[$weekday[2]];
            $week = $weekday[3] ?? '';
            $target = $now->startOfWeek(CarbonImmutable::MONDAY)->addDays($day);
            if (in_array($week, ['sau', 'toi'], true) || ($week === '' && $target->toDateString() < $now->toDateString())) $target = $target->addWeek();
            $dates[] = $target->toDateString();
            $remaining = str_replace($weekday[0], ' ', $remaining);
        }
        if ($dates === []) {
            $offset = match (true) {
                (bool) preg_match('/\b(ngay kia|ngay mot|ngaymot)\b/', $remaining) => 2,
                (bool) preg_match('/\bmai\b/', $remaining) => 1,
                (bool) preg_match('/\b(hom nay|toi nay|sang nay|chieu nay)\b/', $remaining) => 0,
                default => null,
            };
            if ($offset !== null) {
                $dates[] = $now->addDays($offset)->toDateString();
            }
        }
        $remaining = preg_replace('/\b(ngay kia|ngay mot|ngaymot|ngay mai|hom nay|toi mai|toi nay|sang mai|sang nay|chieu mai|chieu nay|mai)\b/', ' ', $remaining) ?? $remaining;
        $from = $dates[0] ?? $now->toDateString();
        $to = $dates[1] ?? ($dates === [] && $intent === 'ticket_prices' ? $now->addDays(6)->toDateString() : $from);
        if ($from > $to || CarbonImmutable::parse($from, self::TIMEZONE)->diffInDays(CarbonImmutable::parse($to, self::TIMEZONE)) > 30) {
            return ['error' => 'Ngày kết thúc phải từ ngày bắt đầu, trong khoảng tối đa 31 ngày.'];
        }
        return ['date_from' => $from, 'date_to' => $to, 'remaining' => $remaining];
    }

    private function normalizeClockPeriods(string $text): string
    {
        $text = preg_replace_callback('/\b(\d{1,2})\s+gio\s+(\d{1,2})(?:\s+phut)?\b(?!\s*(?:ve|nguoi)\b)/',
            fn ($match) => sprintf('%02d:%02d', (int) $match[1], (int) $match[2]), $text) ?? $text;
        // Preserve the day phrase until dates() consumes it, after resolving its AM/PM meaning.
        $clock = '(?<hour>\d{1,2})(?::(?<minute>\d{2})|h(?<short_minute>\d{2})?|\s+gio)';
        $format = static function (array $match): string {
            $hour = (int) $match['hour'];
            $minute = (int) (($match['minute'] ?? '') ?: ($match['short_minute'] ?? 0));
            $period = $match['period'];
            if ($period === 'sang' && $hour === 12) $hour = 0;
            elseif ($period !== 'sang' && $hour < 12) $hour += 12;
            $value = $hour > 23 || $minute > 59 ? '25:00' : sprintf('%02d:%02d', $hour, $minute);
            return ($match['prefix'] ?? '').$value.($match['suffix'] ?? '');
        };
        $text = preg_replace_callback('/(?<prefix>'.self::RELATIVE_DAY_WITH_PERIOD.' (?:(?:luc|vao|sau|truoc|tu|den) )?)'.$clock.'\b/',
            $format, $text) ?? $text;
        return preg_replace_callback('/\b'.$clock.'(?<suffix> (?<period>toi|chieu|sang))\b/', $format, $text) ?? $text;
    }

    private function times(string $text): array
    {
        $from = $to = '';
        $clocks = [];
        $remaining = preg_replace_callback('/\b(?:(luc|sau|truoc|tu|den)\s+)?(\d{1,2})(?::(\d{2})|h(\d{2})?|\s+gio)\b|\b(luc|sau|truoc)\s+(\d{1,2})\b/', function ($match) use (&$clocks) {
            $prefix = ($match[1] ?? '') ?: ($match[5] ?? '');
            $hour = (int) (($match[2] ?? '') !== '' ? $match[2] : ($match[6] ?? 0));
            $minute = (int) (($match[3] ?? '') ?: ($match[4] ?? 0));
            $clocks[] = [$prefix, $hour < 24 && $minute < 60 ? sprintf('%02d:%02d', $hour, $minute) : null];
            return ' ';
        }, $text) ?? $text;
        if (count($clocks) > 2 || in_array(null, array_column($clocks, 1), true)) {
            return ['error' => 'Giờ chiếu không hợp lệ. Bạn dùng giờ từ 00:00 đến 23:59 nhé.'];
        }
        if (count($clocks) === 1) {
            [$prefix, $clock] = $clocks[0];
            $from = $prefix === 'truoc' ? '' : $clock;
            $to = in_array($prefix, ['sau', 'tu'], true) ? '' : $clock;
        } elseif (count($clocks) === 2) {
            $from = $clocks[0][1];
            $to = $clocks[1][1];
        }
        if ($from !== '' && $to !== '' && $from > $to) {
            return ['error' => 'Giờ kết thúc phải từ giờ bắt đầu. Bạn chọn lại khoảng giờ nhé.'];
        }
        return ['time_from' => $from, 'time_to' => $to, 'remaining' => $remaining];
    }

    private function decision(string $route, string $reply): array
    {
        return ['route' => $route, 'intent' => $route === 'refuse' ? 'cinema_scope' : 'clarify_support', 'reply' => $reply, 'filters' => []];
    }
}
