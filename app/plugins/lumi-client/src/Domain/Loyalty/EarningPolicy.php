<?php

declare(strict_types=1);

namespace Lumi\Client\Domain\Loyalty;

use Lumi\Client\Domain\Visits\BookingStatus;

/** Points are earned only for a visit that took place: confirmed (not cancelled) and already over. */
final class EarningPolicy
{
    public static function earns(string $status, \DateTimeImmutable $visitEnd, \DateTimeImmutable $now): bool
    {
        return $status === BookingStatus::CONFIRMED && $visitEnd <= $now;
    }

    /** What a visit gives now: the service price in points once it took place, otherwise nothing. */
    public static function pointsFor(string $status, \DateTimeImmutable $visitEnd, \DateTimeImmutable $now, string $priceText): int
    {
        return self::earns($status, $visitEnd, $now) ? PointsForPrice::fromPriceText($priceText) : 0;
    }
}
