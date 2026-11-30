<?php

declare(strict_types=1);

namespace Lumi\Booking\Domain;

/** Addresses that open a filled-in event in a web calendar; the client only confirms it there. */
final readonly class CalendarLinks
{
    public function __construct(private CalendarEvent $event)
    {
    }

    public function google(): string
    {
        $format = 'Ymd\THis\Z';
        return self::url('https://calendar.google.com/calendar/render', [
            'action' => 'TEMPLATE',
            'text' => $this->event->summary,
            'dates' => $this->event->visit->start->format($format) . '/' . $this->event->visit->end->format($format),
            'details' => $this->event->description,
            'location' => $this->event->location,
        ]);
    }

    public function outlook(): string
    {
        return $this->microsoft('outlook.live.com');
    }

    public function office365(): string
    {
        return $this->microsoft('outlook.office.com');
    }

    private function microsoft(string $host): string
    {
        $format = 'Y-m-d\TH:i:s\Z';
        return self::url("https://{$host}/calendar/0/deeplink/compose", [
            'path' => '/calendar/action/compose',
            'rru' => 'addevent',
            'subject' => $this->event->summary,
            'startdt' => $this->event->visit->start->format($format),
            'enddt' => $this->event->visit->end->format($format),
            'body' => $this->event->description,
            'location' => $this->event->location,
        ]);
    }

    /** @param array<string,string> $query */
    private static function url(string $base, array $query): string
    {
        return $base . '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986);
    }
}
