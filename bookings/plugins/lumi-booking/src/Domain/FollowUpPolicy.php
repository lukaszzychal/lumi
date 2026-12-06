<?php

declare(strict_types=1);

namespace Lumi\Booking\Domain;

/**
 * When to thank a client after the visit: once, from two hours after it ends. A thank-you that would arrive
 * more than two days later (the job was down) is skipped rather than sent out of context.
 */
final readonly class FollowUpPolicy
{
    public const DELAY_HOURS = 2;
    public const LAST_HOURS = 48;

    public function isDue(\DateTimeImmutable $visitEnd, \DateTimeImmutable $now): bool
    {
        $elapsed = $now->getTimestamp() - $visitEnd->getTimestamp();
        return $elapsed >= self::DELAY_HOURS * 3600 && $elapsed < self::LAST_HOURS * 3600;
    }

    /** Visits whose end lies in this range may be due at $now. */
    public function visitWindow(\DateTimeImmutable $now): TimeRange
    {
        $utc = $now->setTimezone(new \DateTimeZone('UTC'));
        return new TimeRange($utc->modify('-' . self::LAST_HOURS . ' hours'), $utc->modify('-' . self::DELAY_HOURS . ' hours'));
    }
}
