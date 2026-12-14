<?php

declare(strict_types=1);

namespace Lumi\Client\Domain;

/**
 * The salon's wall clock: weeks, expiry dates and message times are counted in Warsaw time, whatever the server zone.
 * The app has its own copy for formatting (app/web/app/utils/format.ts, ZONE).
 */
final class SalonTime
{
    public const ZONE = 'Europe/Warsaw';

    public static function zone(): \DateTimeZone
    {
        return new \DateTimeZone(self::ZONE);
    }
}
