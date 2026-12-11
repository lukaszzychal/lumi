<?php

declare(strict_types=1);

namespace Lumi\Client\Domain\Visits;

/**
 * Status values of an A2 booking row as this plugin reads them. Same value as Lumi\Booking\Wp\BookingStore::CONFIRMED;
 * kept here so the domain does not depend on an A2 adapter (an integration test would catch a rename in A2).
 */
final class BookingStatus
{
    public const CONFIRMED = 'confirmed';

    public static function tookPlaceOrPlanned(string $status): bool
    {
        return $status === self::CONFIRMED;
    }
}
