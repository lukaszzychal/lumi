<?php

declare(strict_types=1);

namespace Lumi\Booking\Domain;

/**
 * Siatka slotów: kalendarz dzielimy na sloty po 30 minut (zgodnie z ADR 0002, tabela zajętości slotów).
 */
final class SlotGrid
{
    public const INTERVAL_MINUTES = 30;

    public static function isAligned(\DateTimeImmutable $moment): bool
    {
        $ts = $moment->getTimestamp();
        return $ts % (self::INTERVAL_MINUTES * 60) === 0;
    }

    /** Ile slotów zajmuje podany czas (zaokrąglenie w górę: 75 min = 3 sloty). */
    public static function slotCount(int $minutes): int
    {
        return intdiv($minutes + self::INTERVAL_MINUTES - 1, self::INTERVAL_MINUTES);
    }

    /**
     * Początki slotów zajętych przez rezerwację zaczynającą się w $start i trwającą $minutes.
     *
     * @return list<\DateTimeImmutable> w UTC
     */
    public static function slotsFor(\DateTimeImmutable $start, int $minutes): array
    {
        $utc = $start->setTimezone(new \DateTimeZone('UTC'));
        $slots = [];
        for ($i = 0, $n = self::slotCount($minutes); $i < $n; $i++) {
            $slots[] = $utc->modify('+' . ($i * self::INTERVAL_MINUTES) . ' minutes');
        }
        return $slots;
    }
}
