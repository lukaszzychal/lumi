<?php

declare(strict_types=1);

namespace Lumi\Booking\Tests\Domain;

use Lumi\Booking\Domain\CalendarEvent;
use Lumi\Booking\Domain\CalendarFile;
use Lumi\Booking\Domain\TimeRange;
use Lumi\Booking\Tests\Support\Fixtures;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class CalendarFileTest extends TestCase
{
    private function file(string $summary = 'Strzyżenie', string $description = 'Osoba: Jakub'): string
    {
        $visit = new TimeRange(Fixtures::utc('2026-11-05 10:30'), Fixtures::utc('2026-11-05 11:30'));
        return (new CalendarFile(new CalendarEvent('abc@lumi', $visit, Fixtures::utc('2026-11-01 12:00'), $summary, 'ul. Przykładowa 12, Warszawa', $description)))->toString();
    }

    private static function unfold(string $ics): string
    {
        return str_replace("\r\n ", '', $ics);
    }

    #[Test]
    public function writes_the_visit_in_utc(): void
    {
        self::assertStringContainsString("DTSTART:20261105T093000Z\r\nDTEND:20261105T103000Z\r\n", $this->file());
        self::assertStringContainsString("DTSTAMP:20261101T110000Z\r\n", $this->file());
        self::assertStringContainsString("UID:abc@lumi\r\n", $this->file());
    }

    #[Test]
    public function is_one_complete_calendar_with_crlf_line_endings(): void
    {
        $ics = $this->file();
        self::assertStringStartsWith("BEGIN:VCALENDAR\r\nVERSION:2.0\r\nPRODID:", $ics);
        self::assertStringEndsWith("END:VEVENT\r\nEND:VCALENDAR\r\n", $ics);
        self::assertSame(0, preg_match('/(?<!\r)\n/', $ics));
    }

    #[Test]
    public function escapes_special_characters_so_text_cannot_add_properties(): void
    {
        $ics = self::unfold($this->file("Cut; wash, \\ dry\r\nATTENDEE:mailto:x@example.com"));
        self::assertStringContainsString('SUMMARY:Cut\; wash\, \\\\ dry\nATTENDEE:mailto:x@example.com' . "\r\n", $ics);
        self::assertDoesNotMatchRegularExpression('/^ATTENDEE/m', $ics);
    }

    #[Test]
    public function folds_long_lines_to_75_bytes_without_breaking_polish_letters(): void
    {
        $text = str_repeat('zażółć gęślą jaźń ', 12);
        $ics = $this->file('Strzyżenie', $text);
        foreach (explode("\r\n", $ics) as $line) {
            self::assertLessThanOrEqual(75, strlen($line));
            self::assertTrue(mb_check_encoding($line, 'UTF-8'));
        }
        self::assertStringContainsString('DESCRIPTION:' . $text, self::unfold($ics));
    }
}
