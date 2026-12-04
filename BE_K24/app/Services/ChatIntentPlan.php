<?php

namespace App\Services;

use Carbon\CarbonImmutable;

/** Closed schema for interpretation only: no fact, identifier, URL or tool field exists. */
final class ChatIntentPlan
{
    public const INTENTS = ['movies', 'movie_detail', 'showtimes', 'ticket_prices', 'seat_availability', 'booking_help', 'payment_help', 'voucher_help', 'account_help', 'refund_help', 'contact_help', 'unknown'];
    public const GENRES = ['hanh dong', 'kinh di', 'hoat hinh', 'tinh cam', 'tam ly', 'phieu luu', 'hai', 'khoa hoc vien tuong', 'gia dinh'];
    public const KEYS = ['intent', 'movie_query', 'genre', 'date_from', 'date_to', 'date_offset', 'time_from', 'time_to', 'ticket_count', 'seat_type', 'mode', 'needs_clarification'];
    public const CONTEXT_KEYS = ['intent', 'movie_query', 'genre', 'date_from', 'date_to', 'time_from', 'time_to', 'ticket_count', 'seat_type'];

    public function validate(mixed $plan, CarbonImmutable $now): ?array
    {
        if (!is_array($plan) || count($plan) !== count(self::KEYS)
            || array_diff(self::KEYS, array_keys($plan)) !== []
            || array_diff(array_keys($plan), self::KEYS) !== []) return null;
        if (!is_string($plan['intent']) || !in_array($plan['intent'], self::INTENTS, true)
            || !is_string($plan['mode']) || !in_array($plan['mode'], ['replace', 'continue', 'reset'], true)
            || !is_bool($plan['needs_clarification'])) return null;

        if ($plan['movie_query'] !== null) {
            if (!is_string($plan['movie_query']) || mb_strlen($plan['movie_query']) > 120) return null;
            $inspection = (new ChatInputGuard)->inspect($plan['movie_query']);
            if (!$inspection['allowed']) return null;
            $plan['movie_query'] = $inspection['message'];
        }
        if ($plan['genre'] !== null && (!is_string($plan['genre']) || !in_array($plan['genre'], self::GENRES, true))) return null;
        if ($plan['seat_type'] !== null && (!is_string($plan['seat_type']) || !in_array($plan['seat_type'], CinemaChatParser::SEAT_TYPES, true))) return null;
        if ($plan['ticket_count'] !== null && (!is_int($plan['ticket_count']) || $plan['ticket_count'] < 1 || $plan['ticket_count'] > 10)) return null;
        if ($plan['date_offset'] !== null && (!is_int($plan['date_offset']) || $plan['date_offset'] < 0 || $plan['date_offset'] > 30)) return null;
        if ($plan['date_offset'] !== null && ($plan['date_from'] !== null || $plan['date_to'] !== null)) return null;

        $today = $now->setTimezone(CinemaChatParser::TIMEZONE)->startOfDay();
        foreach (['date_from', 'date_to'] as $field) {
            $value = $plan[$field];
            if ($value === null) continue;
            if (!is_string($value) || !preg_match('/\A(\d{4})-(\d{2})-(\d{2})\z/D', $value, $match)
                || !checkdate((int) $match[2], (int) $match[3], (int) $match[1])) return null;
            if ($value < $today->toDateString() || $value > $today->addDays(30)->toDateString()) return null;
        }
        if ($plan['date_to'] !== null && $plan['date_from'] === null) return null;
        if ($plan['date_from'] !== null && $plan['date_to'] !== null && $plan['date_from'] > $plan['date_to']) return null;

        foreach (['time_from', 'time_to'] as $field) {
            if ($plan[$field] !== null && (!is_string($plan[$field]) || !preg_match('/\A(?:[01]\d|2[0-3]):[0-5]\d\z/D', $plan[$field]))) return null;
        }
        if ($plan['time_from'] !== null && $plan['time_to'] !== null && $plan['time_from'] > $plan['time_to']) return null;
        return $plan;
    }

    public function schema(): array
    {
        return [
            'type' => 'object', 'additionalProperties' => false, 'required' => self::KEYS,
            'properties' => [
                'intent' => ['type' => 'string', 'enum' => self::INTENTS],
                'movie_query' => ['type' => ['string', 'null'], 'maxLength' => 120],
                'genre' => ['type' => ['string', 'null'], 'enum' => [...self::GENRES, null]],
                'date_from' => ['type' => ['string', 'null'], 'pattern' => '^\\d{4}-\\d{2}-\\d{2}$'],
                'date_to' => ['type' => ['string', 'null'], 'pattern' => '^\\d{4}-\\d{2}-\\d{2}$'],
                'date_offset' => ['type' => ['integer', 'null'], 'minimum' => 0, 'maximum' => 30],
                'time_from' => ['type' => ['string', 'null'], 'pattern' => '^(?:[01]\\d|2[0-3]):[0-5]\\d$'],
                'time_to' => ['type' => ['string', 'null'], 'pattern' => '^(?:[01]\\d|2[0-3]):[0-5]\\d$'],
                'ticket_count' => ['type' => ['integer', 'null'], 'minimum' => 1, 'maximum' => 10],
                'seat_type' => ['type' => ['string', 'null'], 'enum' => [...CinemaChatParser::SEAT_TYPES, null]],
                'mode' => ['type' => 'string', 'enum' => ['replace', 'continue', 'reset']],
                'needs_clarification' => ['type' => 'boolean'],
            ],
        ];
    }
}
