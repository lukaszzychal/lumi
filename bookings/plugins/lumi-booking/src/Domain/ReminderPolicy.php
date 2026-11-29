<?php

declare(strict_types=1);

namespace Lumi\Booking\Domain;

/**
 * When a reminder makes sense: from 24 hours before the visit until the cancellation deadline.
 * Bookings made later than that get no reminder, because their confirmation has just been sent.
 */
final readonly class ReminderPolicy
{
    public const LEAD_HOURS = 24;

    public function isDue(\DateTimeImmutable $visitStart, \DateTimeImmutable $bookedAt, \DateTimeImmutable $now): bool
    {
        $opens = $visitStart->getTimestamp() - self::LEAD_HOURS * 3600;
        $closes = $visitStart->getTimestamp() - CancellationPolicy::MIN_HOURS * 3600;
        $t = $now->getTimestamp();
        return $t >= $opens && $t < $closes && $bookedAt->getTimestamp() <= $opens;
    }

    /** Visits that may be due at $now: start is after the range start and not after its end. */
    public function visitWindow(\DateTimeImmutable $now): TimeRange
    {
        $utc = $now->setTimezone(new \DateTimeZone('UTC'));
        return new TimeRange($utc->modify('+' . CancellationPolicy::MIN_HOURS . ' hours'), $utc->modify('+' . self::LEAD_HOURS . ' hours'));
    }
}
