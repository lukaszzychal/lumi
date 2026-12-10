<?php

declare(strict_types=1);

namespace App\Domain\Scheduling;

enum AppointmentStatus: string
{
    case Booked = 'booked';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
    case NoShow = 'no_show';

    public function label(): string
    {
        return match ($this) {
            self::Booked => 'Umówiona',
            self::Completed => 'Zakończona',
            self::Cancelled => 'Odwołana',
            self::NoShow => 'Nieobecność',
        };
    }

    /** A cancelled visit frees the chair; every other status still occupies it. */
    public function occupiesChair(): bool
    {
        return $this !== self::Cancelled;
    }

    public function canMoveTo(self $next): bool
    {
        return $this === self::Booked && $next !== self::Booked;
    }
}
