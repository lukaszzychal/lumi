<?php

declare(strict_types=1);

namespace Lumi\Booking\Tests\Wp;

use Lumi\Booking\Wp\HoursParser;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class HoursParserTest extends TestCase
{
    #[Test]
    public function parses_single_and_split_days(): void
    {
        self::assertSame([['09:00', '19:00']], HoursParser::parseDay('9:00-19:00'));
        self::assertSame([['09:00', '13:00'], ['14:00', '18:00']], HoursParser::parseDay('14:00-18:00, 09:00-13:00'));
        self::assertSame([], HoursParser::parseDay('  '));
    }

    /** @return array<string, array{0:string}> */
    public static function badDays(): array
    {
        return [
            'tekst' => ['rano'],
            'odwrócone' => ['19:00-09:00'],
            'zachodzące' => ['09:00-13:00, 12:00-18:00'],
            'minuty' => ['09:75-12:00'],
            'godzina 25' => ['09:00-25:00'],
        ];
    }

    #[Test]
    #[DataProvider('badDays')]
    public function rejects_bad_days(string $text): void
    {
        $this->expectException(\InvalidArgumentException::class);
        HoursParser::parseDay($text);
    }

    #[Test]
    public function week_skips_empty_days_and_keeps_iso_keys(): void
    {
        $week = HoursParser::parseWeek([1 => '09:00-19:00', 2 => '', 6 => '09:00-15:00']);
        self::assertSame([1, 6], array_keys($week));
    }

    #[Test]
    public function week_rejects_day_outside_range(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        HoursParser::parseWeek([8 => '09:00-10:00']);
    }

    #[Test]
    public function parses_days_off_single_and_range(): void
    {
        self::assertSame([['2026-11-06', '2026-11-06'], ['2026-11-10', '2026-11-12']], HoursParser::parseDaysOff("2026-11-06\n\n2026-11-10 do 2026-11-12\n"));
    }

    #[Test]
    public function rejects_impossible_dates_and_reversed_ranges(): void
    {
        foreach (['2026-02-30', '2026-11-12 do 2026-11-10', 'jutro'] as $bad) {
            try {
                HoursParser::parseDaysOff($bad);
                self::fail("Oczekiwano wyjątku dla: $bad");
            } catch (\InvalidArgumentException) {
                self::assertTrue(true);
            }
        }
    }

    #[Test]
    public function format_round_trips(): void
    {
        $windows = [['09:00', '13:00'], ['14:00', '18:00']];
        self::assertSame($windows, HoursParser::parseDay(HoursParser::formatDay($windows)));
        $off = [['2026-11-06', '2026-11-06'], ['2026-11-10', '2026-11-12']];
        self::assertSame($off, HoursParser::parseDaysOff(HoursParser::formatDaysOff($off)));
    }
}
