<?php

declare(strict_types=1);

namespace Lumi\Booking\Wp;

use Lumi\Booking\Domain\CalendarEvent;
use Lumi\Booking\Domain\CalendarLinks;
use Lumi\Booking\Domain\TimeRange;
use Lumi\Booking\Mail\VisitMailData;

/** Turns a booking row into what calendars and e-mails need. */
final class VisitContext
{
    private const ADDRESS = 'ul. Przykładowa 12, Warszawa';

    /** @param array<string,mixed> $row booking table row */
    public static function calendarEvent(array $row): CalendarEvent
    {
        $utc = new \DateTimeZone('UTC');
        return new CalendarEvent(
            'visit-' . $row['id'] . '@' . wp_parse_url(home_url(), PHP_URL_HOST), // never the token: calendars get shared
            new TimeRange(new \DateTimeImmutable((string) $row['start_utc'], $utc), new \DateTimeImmutable((string) $row['end_utc'], $utc)),
            new \DateTimeImmutable((string) $row['created_utc'], $utc),
            'Studio Lumi (demo): ' . self::title((int) $row['service_id']),
            self::ADDRESS,
            'Osoba: ' . self::title((int) $row['staff_id']) . "\nOdwołanie: link w wiadomości z potwierdzeniem.",
        );
    }

    /** @param array<string,mixed> $row booking table row */
    public static function mailData(array $row): VisitMailData
    {
        $token = (string) $row['token'];
        return new VisitMailData(
            (string) $row['customer_name'],
            self::title((int) $row['service_id']),
            self::title((int) $row['staff_id']),
            new \DateTimeImmutable((string) $row['start_utc'], new \DateTimeZone('UTC')),
            self::ADDRESS,
            self::cancelUrl($token),
            self::calendarUrl($token),
            (new CalendarLinks(self::calendarEvent($row)))->google(),
            home_url('/rezerwacja/'),
        );
    }

    public static function calendarUrl(string $token): string
    {
        return rest_url("lumi/v1/bookings/{$token}/calendar");
    }

    public static function cancelUrl(string $token): string
    {
        return home_url('/odwolanie/?token=' . rawurlencode($token));
    }

    private static function title(int $postId): string
    {
        return (string) get_post_field('post_title', $postId, 'raw');
    }
}
