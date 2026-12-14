<?php

declare(strict_types=1);

namespace App\Domain\Access;

/**
 * Who someone is inside a salon chain. Owners see the whole chain; everybody else works in one salon.
 */
enum Role: string
{
    case Owner = 'owner';
    case Manager = 'manager';
    case Stylist = 'stylist';
    case Reception = 'reception';

    public function label(): string
    {
        return match ($this) {
            self::Owner => 'Właścicielka sieci',
            self::Manager => 'Kierowniczka salonu',
            self::Stylist => 'Stylistka',
            self::Reception => 'Recepcja',
        };
    }

    public function isChainWide(): bool
    {
        return $this === self::Owner;
    }

    /** Roles that run a salon's day: the calendar, clients and the SMS outbox. */
    public function managesFrontDesk(): bool
    {
        return $this !== self::Stylist;
    }

    /** The back office of a salon: services, team, salon details, stock and reports. Owners and managers. */
    public function runsSalon(): bool
    {
        return $this === self::Owner || $this === self::Manager;
    }

    public function managesStock(): bool
    {
        return $this->runsSalon();
    }

    public function seesReports(): bool
    {
        return $this->runsSalon();
    }

    /** Only stylists take appointments in the calendar. */
    public function takesAppointments(): bool
    {
        return $this === self::Stylist;
    }
}
