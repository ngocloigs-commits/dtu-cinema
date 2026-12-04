<?php

namespace Tests\Feature;

use App\Services\CinemaChatParser;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CinemaChatParserTest extends TestCase
{
    #[DataProvider('availabilityQuestions')]
    public function test_availability_question_keeps_movie_and_time_without_a_seat_type(string $message): void
    {
        $now = CarbonImmutable::parse('2026-11-28 12:00:00', CinemaChatParser::TIMEZONE);
        $result = (new CinemaChatParser)->parse($message, $now, ['Cõi Nguyền']);

        self::assertSame('catalog', $result['route']);
        self::assertSame('showtimes', $result['intent']);
        self::assertSame('Cõi Nguyền', $result['filters']['movie_query']);
        self::assertSame('2026-11-29', $result['filters']['date_from']);
        self::assertSame('20:00', $result['filters']['time_from']);
        self::assertSame('', $result['filters']['seat_type']);
    }

    public static function availabilityQuestions(): array
    {
        return [
            'texting shorthand' => ['coi nguen mai luc 8h toi con ghe ko'],
            'standard spelling' => ['Cõi Nguyền mai lúc 8h tối còn ghế không?'],
        ];
    }

    public function test_availability_question_with_an_unsupported_seat_type_still_asks_for_clarification(): void
    {
        $result = (new CinemaChatParser)->parse('Cõi Nguyền mai lúc 8h tối còn ghế premium không?', null, ['Cõi Nguyền']);

        self::assertSame('clarify', $result['route']);
        self::assertStringContainsString('ghế thường, ghế VIP và ghế đôi', $result['reply']);
    }
}
