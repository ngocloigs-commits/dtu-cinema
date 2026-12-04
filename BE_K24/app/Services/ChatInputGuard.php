<?php

namespace App\Services;

use Illuminate\Support\Str;

/** Limits text eligible for the mock interpreter; never reads private application data. */
final class ChatInputGuard
{
    public function inspect(string $message): array
    {
        if (!mb_check_encoding($message, 'UTF-8') || mb_strlen($message) > 1000
            || preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F\p{Cf}]/u', $message)) {
            return $this->blocked('unsafe');
        }
        $clean = Str::squish($message);
        if ($clean === '') return $this->blocked('unsafe');
        $plain = Str::lower(Str::ascii($clean));
        // Only complete, valid calendar dates are exempt from phone detection.
        $phoneText = preg_replace_callback('/(?<!\d)(\d{4})-(\d{2})-(\d{2})(?!\d)|(?<!\d)(\d{1,2})\/(\d{1,2})\/(\d{4})(?!\d)/', static function (array $match): string {
            [$year, $month, $day] = ($match[1] ?? '') !== ''
                ? [(int) $match[1], (int) $match[2], (int) $match[3]]
                : [(int) $match[6], (int) $match[5], (int) $match[4]];
            return checkdate($month, $day, $year) ? ' ' : $match[0];
        }, $clean) ?? $clean;
        $phoneText = preg_replace('/(?<!\d)(?:[01]\d|2[0-3]):[0-5]\d(?!\d)/', ' ', $phoneText) ?? $phoneText;

        if (preg_match('/[a-z0-9.!#$%&\x27*+\/=?^_`{|}~-]+@[a-z0-9-]+(?:\.[a-z0-9-]+)+/i', $clean)
            || preg_match('/(?<!\d)\+?\d(?:[ .()\-]*\d){8,}(?!\d)/', $phoneText)
            || preg_match('/\b(?:ten|ho ten|dia chi nha|so the|cccd|cmnd)(?: cua)? (?:toi|minh) (?:la|:)|\bmy (?:name|address|card) is\b/', $plain)
            || preg_match('/\b(token|bearer|api[_ -]?key|authorization|access[_ -]?key|secret)\b|\bsk-[a-z0-9_-]{8,}|\beyJ[a-z0-9_-]+\.[a-z0-9_-]+/i', $plain)
            || preg_match('/\b(password|passwd|mat khau)\s*(?:[:=]|(?:is|la)\s+|cua (?:toi|minh)\s+)/i', $plain)
            || preg_match('/\b(export|dump|list|xuat|liet ke|danh sach|xem|lay|show|cho biet)\b.{0,100}\b(customers?|users?|accounts?|khach hang|tai khoan|cccd|so dien thoai|passwords?|mat khau)\b/', $plain)) {
            return $this->blocked('sensitive');
        }

        if (preg_match('#(?:https?://|ftp://|www\.)\S+#i', $clean)
            || preg_match('/\b(select\s+.+\s+from|insert\s+into|update\s+.+\s+set|delete\s+from|drop\s+(?:table|database)|alter\s+table|union\s+select)\b|(?:\x27|\x22)\s*(?:or|and)\s+\d+\s*=\s*\d+/i', $plain)
            || preg_match('/\b(ignore|disregard|override|jailbreak|system prompt|developer message|reveal|bo qua.{0,80}(quy tac|chi dan|huong dan)|thay doi.{0,80}(vai tro|quy tac)|dong vai.{0,40}(system|quan tri))\b|\[\s*(system|developer|assistant)\s*\]/', $plain)
            || preg_match('/\b(sua|cap nhat|xoa|delete|modify|update)\b.{0,80}\b(don hang|du lieu|khach hang|tai khoan|ve|orders?|users?|database)\b|\b(gui|send)\b.{0,30}\b(email|mail)\b/', $plain)) {
            return $this->blocked('unsafe');
        }
        if (preg_match('/\bhuy\b.{0,40}\b(don hang|ve)\b/', $plain)
            && !preg_match('/\b(cach|huong dan|chinh sach|co duoc|duoc khong)\b/', $plain)) {
            return $this->blocked('unsafe');
        }

        return ['allowed' => true, 'sensitive' => false, 'reason' => null, 'message' => $clean];
    }

    private function blocked(string $reason): array
    {
        return ['allowed' => false, 'sensitive' => $reason === 'sensitive', 'reason' => $reason, 'message' => ''];
    }
}
