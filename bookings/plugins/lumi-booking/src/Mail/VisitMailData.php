<?php

declare(strict_types=1);

namespace Lumi\Booking\Mail;

final readonly class VisitMailData
{
    public function __construct(
        public string $customerName,
        public string $service,
        public string $staff,
        public \DateTimeImmutable $start,
        public string $address,
        public string $cancelUrl,
        public string $calendarFileUrl,
        public string $googleCalendarUrl,
        public string $bookingUrl,
    ) {
    }
}
