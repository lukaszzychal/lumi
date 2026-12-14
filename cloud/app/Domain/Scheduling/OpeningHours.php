<?php

declare(strict_types=1);

namespace App\Domain\Scheduling;

use DateTimeImmutable;
use InvalidArgumentException;

/**
 * Weekly opening hours of one salon, e.g. [1 => ['09:00', '20:00'], ..., 7 => null].
 * Keys are ISO weekdays (1 = Monday). A missing or null day means closed.
 */
final readonly class OpeningHours
{
    /** @param array<int|string, array{0: string, 1: string}|null> $week */
    public function __construct(private array $week)
    {
        foreach ($week as $day => $hours) {
            if ($hours === null) {
                continue;
            }
            if (! preg_match('/^\d{2}:\d{2}$/', $hours[0]) || ! preg_match('/^\d{2}:\d{2}$/', $hours[1]) || $hours[0] >= $hours[1]) {
                throw new InvalidArgumentException("Invalid opening hours for day {$day}.");
            }
        }
    }

    /** @return array{0: string, 1: string}|null */
    public function forDay(DateTimeImmutable $day): ?array
    {
        return $this->week[(int) $day->format('N')] ?? $this->week[$day->format('N')] ?? null;
    }

    public function isOpenOn(DateTimeImmutable $day): bool
    {
        return $this->forDay($day) !== null;
    }

    /** True when the whole visit fits between opening and closing time of its day. */
    public function covers(TimeRange $visit): bool
    {
        $hours = $this->forDay($visit->start);
        if ($hours === null || $visit->start->format('Y-m-d') !== $visit->end->modify('-1 second')->format('Y-m-d')) {
            return false;
        }

        return $visit->start->format('H:i') >= $hours[0] && $visit->end->format('H:i') <= $hours[1];
    }

    /** Minutes the salon is open on a given day; 0 when closed. */
    public function minutesOn(DateTimeImmutable $day): int
    {
        $hours = $this->forDay($day);
        if ($hours === null) {
            return 0;
        }
        [$openH, $openM] = array_map('intval', explode(':', $hours[0]));
        [$closeH, $closeM] = array_map('intval', explode(':', $hours[1]));

        return ($closeH * 60 + $closeM) - ($openH * 60 + $openM);
    }

    /** @return array<int, array{0: string, 1: string}|null> */
    public function toArray(): array
    {
        $out = [];
        for ($d = 1; $d <= 7; $d++) {
            $out[$d] = $this->week[$d] ?? $this->week[(string) $d] ?? null;
        }

        return $out;
    }
}
