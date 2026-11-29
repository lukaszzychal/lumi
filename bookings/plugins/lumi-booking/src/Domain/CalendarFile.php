<?php

declare(strict_types=1);

namespace Lumi\Booking\Domain;

/** A single visit as an iCalendar file (RFC 5545), importable in Google, Apple and Outlook calendars. */
final readonly class CalendarFile
{
    private const MAX_LINE_BYTES = 75;

    public function __construct(private CalendarEvent $event)
    {
    }

    public function toString(): string
    {
        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//Studio Lumi demo//Booking//PL',
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
            'BEGIN:VEVENT',
            'UID:' . self::escape($this->event->uid),
            'DTSTAMP:' . self::utc($this->event->createdAt),
            'DTSTART:' . self::utc($this->event->visit->start),
            'DTEND:' . self::utc($this->event->visit->end),
            'SUMMARY:' . self::escape($this->event->summary),
            'LOCATION:' . self::escape($this->event->location),
            'DESCRIPTION:' . self::escape($this->event->description),
            'END:VEVENT',
            'END:VCALENDAR',
        ];
        return implode("\r\n", array_map(self::fold(...), $lines)) . "\r\n";
    }

    private static function utc(\DateTimeImmutable $time): string
    {
        return $time->setTimezone(new \DateTimeZone('UTC'))->format('Ymd\THis\Z');
    }

    private static function escape(string $text): string
    {
        $text = str_replace(["\r\n", "\r"], "\n", $text);
        return str_replace(['\\', ';', ',', "\n"], ['\\\\', '\;', '\,', '\n'], $text);
    }

    /** Continuation lines start with a space, which counts towards their length. */
    private static function fold(string $line): string
    {
        $folded = '';
        $length = 0;
        foreach (mb_str_split($line, 1, 'UTF-8') as $char) {
            if ($length + strlen($char) > self::MAX_LINE_BYTES) {
                $folded .= "\r\n ";
                $length = 1;
            }
            $folded .= $char;
            $length += strlen($char);
        }
        return $folded;
    }
}
