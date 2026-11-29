<?php

declare(strict_types=1);

namespace Lumi\Booking\Domain;

/** What a client's calendar should show for one visit. */
final readonly class CalendarEvent
{
    public function __construct(
        public string $uid,
        public TimeRange $visit,
        public \DateTimeImmutable $createdAt,
        public string $summary,
        public string $location,
        public string $description,
    ) {
    }
}
