<?php

declare(strict_types=1);

namespace Lumi\Booking\Domain;

/** The client's cancellation deadline, shared by the REST API, e-mails, reminders and the customer app (A4). */
final class CancellationPolicy
{
    public const MIN_HOURS = 12;

    public static function allows(\DateTimeImmutable $visitStart, \DateTimeImmutable $now): bool
    {
        return $visitStart->getTimestamp() - $now->getTimestamp() >= self::MIN_HOURS * 3600;
    }
}
