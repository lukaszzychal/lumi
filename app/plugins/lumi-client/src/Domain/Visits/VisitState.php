<?php

declare(strict_types=1);

namespace Lumi\Client\Domain\Visits;

/** How the customer sees a booking at a given moment. */
enum VisitState: string
{
    case Upcoming = 'upcoming';
    case InProgress = 'in_progress';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public static function of(string $status, \DateTimeImmutable $start, \DateTimeImmutable $end, \DateTimeImmutable $now): self
    {
        return match (true) {
            $status !== BookingStatus::CONFIRMED => self::Cancelled,
            $end <= $now => self::Completed,
            $start <= $now => self::InProgress,
            default => self::Upcoming,
        };
    }
}
