<?php

declare(strict_types=1);

namespace Lumi\Client\Tests\Domain\Booking;

use Lumi\Client\Domain\Booking\FreeSlots;
use PHPUnit\Framework\TestCase;

final class FreeSlotsTest extends TestCase
{
    private static function at(string $utc): \DateTimeImmutable
    {
        return new \DateTimeImmutable($utc, new \DateTimeZone('UTC'));
    }

    public function test_one_person_gives_her_hours_in_order(): void
    {
        $slots = FreeSlots::merge([7 => [self::at('2026-12-11 10:00'), self::at('2026-12-11 08:00')]]);

        self::assertSame(['2026-12-11 08:00', '2026-12-11 10:00'], array_map(static fn ($s) => $s['start']->format('Y-m-d H:i'), $slots));
        self::assertSame([7], $slots[0]['staff']);
    }

    public function test_any_person_shows_each_hour_once_with_everyone_free_then(): void
    {
        $slots = FreeSlots::merge([
            7 => [self::at('2026-12-11 08:00'), self::at('2026-12-11 09:00')],
            9 => [self::at('2026-12-11 09:00'), self::at('2026-12-11 11:30')],
        ]);

        self::assertCount(3, $slots);
        self::assertSame([7], $slots[0]['staff']);
        self::assertSame([7, 9], $slots[1]['staff']);
        self::assertSame([9], $slots[2]['staff']);
    }

    public function test_the_same_moment_in_another_zone_is_the_same_hour(): void
    {
        $slots = FreeSlots::merge([
            7 => [self::at('2026-12-11 09:00')],
            9 => [new \DateTimeImmutable('2026-12-11 10:00', new \DateTimeZone('Europe/Warsaw'))],
        ]);

        self::assertCount(1, $slots);
        self::assertSame([7, 9], $slots[0]['staff']);
    }

    public function test_nobody_free_gives_no_hours(): void
    {
        self::assertSame([], FreeSlots::merge([7 => [], 9 => []]));
        self::assertSame([], FreeSlots::merge([]));
    }
}
