<?php

use App\Domain\Scheduling\FreeSlots;
use App\Domain\Scheduling\OpeningHours;
use App\Domain\Scheduling\TimeRange;

function shortDay(): OpeningHours
{
    return new OpeningHours([1 => ['09:00', '11:00'], 7 => null]);
}

function warsaw(string $time): DateTimeImmutable
{
    return new DateTimeImmutable($time, new DateTimeZone('Europe/Warsaw'));
}

/** @param list<DateTimeImmutable> $slots */
function times(array $slots): array
{
    return array_map(fn (DateTimeImmutable $s) => $s->format('H:i'), $slots);
}

it('offers every quarter-hour start where the whole visit fits before closing', function () {
    $slots = FreeSlots::on(warsaw('2026-12-14'), shortDay(), 60, [], warsaw('2026-12-10 12:00'));

    expect(times($slots))->toBe(['09:00', '09:15', '09:30', '09:45', '10:00']);
});

it('skips starts that would overlap a visit, but allows back-to-back', function () {
    $busy = [TimeRange::startingAt(warsaw('2026-12-14 09:30'), 30)];

    $slots = FreeSlots::on(warsaw('2026-12-14'), shortDay(), 30, $busy, warsaw('2026-12-10 12:00'));

    expect(times($slots))->toBe(['09:00', '10:00', '10:15', '10:30']);
});

it('offers nothing in the past and starts today from the next free quarter', function () {
    $slots = FreeSlots::on(warsaw('2026-12-14'), shortDay(), 30, [], warsaw('2026-12-14 09:50'));

    expect(times($slots))->toBe(['10:00', '10:15', '10:30']);
});

it('offers nothing on a closed day or for a past day', function () {
    expect(FreeSlots::on(warsaw('2026-12-13'), shortDay(), 30, [], warsaw('2026-12-10 12:00')))->toBe([])
        ->and(FreeSlots::on(warsaw('2026-12-14'), shortDay(), 30, [], warsaw('2026-12-15 08:00')))->toBe([]);
});

it('offers nothing when the visit is longer than the opening hours', function () {
    expect(FreeSlots::on(warsaw('2026-12-14'), shortDay(), 150, [], warsaw('2026-12-10 12:00')))->toBe([]);
});

it('starts on the grid when the salon opens off the quarter', function () {
    $hours = new OpeningHours([1 => ['09:10', '10:00']]);

    expect(times(FreeSlots::on(warsaw('2026-12-14'), $hours, 30, [], warsaw('2026-12-10 12:00'))))->toBe(['09:15', '09:30']);
});
