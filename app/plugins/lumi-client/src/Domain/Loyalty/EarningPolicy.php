<?php

declare(strict_types=1);

namespace Lumi\Client\Domain\Loyalty;

/** Points are earned only for a visit that took place: confirmed (not cancelled) and already over. */
final class EarningPolicy
{
    public const STATUS_CONFIRMED = 'confirmed';

    public static function earns(string $status, \DateTimeImmutable $visitEnd, \DateTimeImmutable $now): bool
    {
        return $status === self::STATUS_CONFIRMED && $visitEnd <= $now;
    }
}
