<?php

declare(strict_types=1);

namespace Lumi\Booking\Tests\Domain;

use Lumi\Booking\Domain\CalendarEvent;
use Lumi\Booking\Domain\CalendarLinks;
use Lumi\Booking\Domain\TimeRange;
use Lumi\Booking\Tests\Support\Fixtures;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class CalendarLinksTest extends TestCase
{
    private function links(string $summary = 'Strzyżenie & mycie'): CalendarLinks
    {
        return new CalendarLinks(new CalendarEvent(
            'visit-1@lumi',
            new TimeRange(Fixtures::utc('2026-11-05 10:30'), Fixtures::utc('2026-11-05 11:30')),
            Fixtures::utc('2026-11-01 12:00'),
            $summary,
            'ul. Przykładowa 12, Warszawa',
            "Osoba: Jakub\nOdwołanie: link w wiadomości",
        ));
    }

    /** @return array<string,string> */
    private static function query(string $url): array
    {
        parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
        return $query;
    }

    #[Test]
    public function google_link_opens_a_filled_in_event_in_utc(): void
    {
        $url = $this->links()->google();
        self::assertStringStartsWith('https://calendar.google.com/calendar/render?', $url);
        $q = self::query($url);
        self::assertSame('TEMPLATE', $q['action']);
        self::assertSame('20261105T093000Z/20261105T103000Z', $q['dates']);
        self::assertSame('Strzyżenie & mycie', $q['text']);
        self::assertSame('ul. Przykładowa 12, Warszawa', $q['location']);
        self::assertSame("Osoba: Jakub\nOdwołanie: link w wiadomości", $q['details']);
    }

    #[Test]
    public function outlook_links_differ_only_by_host(): void
    {
        $personal = $this->links()->outlook();
        $work = $this->links()->office365();
        self::assertStringStartsWith('https://outlook.live.com/calendar/0/deeplink/compose?', $personal);
        self::assertStringStartsWith('https://outlook.office.com/calendar/0/deeplink/compose?', $work);
        self::assertSame(self::query($personal), self::query($work));
        $q = self::query($personal);
        self::assertSame('addevent', $q['rru']);
        self::assertSame('2026-11-05T09:30:00Z', $q['startdt']);
        self::assertSame('2026-11-05T10:30:00Z', $q['enddt']);
        self::assertSame('Strzyżenie & mycie', $q['subject']);
    }

    #[Test]
    public function text_cannot_add_parameters_to_the_address(): void
    {
        $q = self::query($this->links('x&action=EVIL#frag')->google());
        self::assertSame('TEMPLATE', $q['action']);
        self::assertSame('x&action=EVIL#frag', $q['text']);
    }
}
