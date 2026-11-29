<?php

declare(strict_types=1);

namespace Lumi\Booking\Tests\Support;

use Lumi\Booking\Domain\Service;
use Lumi\Booking\Domain\Staff;
use Lumi\Booking\Domain\WorkingSchedule;

/** Dane testowe zgodne z demo (A1): salon pn-pt 9-19, sob 9-15; Jakub robi strzyżenia. */
final class Fixtures
{
    public static function haircut(): Service
    {
        return new Service(1, 'Strzyżenie damskie z modelowaniem', 60);
    }

    public static function balayage(): Service
    {
        return new Service(2, 'Balayage i airtouch', 210, 15);
    }

    public static function jakub(): Staff
    {
        return new Staff(10, 'Jakub', [1]);
    }

    public static function marta(): Staff
    {
        return new Staff(11, 'Marta', [1, 2]);
    }

    public static function weekSchedule(array $daysOff = []): WorkingSchedule
    {
        $day = [['09:00', '19:00']];
        return new WorkingSchedule([1 => $day, 2 => $day, 3 => $day, 4 => $day, 5 => $day, 6 => [['09:00', '15:00']]], $daysOff);
    }

    /** UTC z czasu lokalnego Warszawy, np. utc('2026-11-05 10:30'). */
    public static function utc(string $local): \DateTimeImmutable
    {
        return (new \DateTimeImmutable($local, new \DateTimeZone('Europe/Warsaw')))->setTimezone(new \DateTimeZone('UTC'));
    }
}
