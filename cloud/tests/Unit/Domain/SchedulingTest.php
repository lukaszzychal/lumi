<?php

use App\Domain\Scheduling\AppointmentStatus;
use App\Domain\Scheduling\BookingRules;
use App\Domain\Scheduling\OpeningHours;
use App\Domain\Scheduling\TimeRange;

function weekdayHours(): OpeningHours
{
    return new OpeningHours([
        1 => ['09:00', '20:00'], 2 => ['09:00', '20:00'], 3 => ['09:00', '20:00'],
        4 => ['09:00', '20:00'], 5 => ['09:00', '20:00'], 6 => ['09:00', '15:00'], 7 => null,
    ]);
}

function at(string $time): DateTimeImmutable
{
    return new DateTimeImmutable($time, new DateTimeZone('Europe/Warsaw'));
}

it('treats ranges as half-open, so back-to-back visits do not overlap', function () {
    $first = TimeRange::startingAt(at('2026-12-14 10:00'), 60);
    $next = TimeRange::startingAt(at('2026-12-14 11:00'), 30);
    $clash = TimeRange::startingAt(at('2026-12-14 10:45'), 30);

    expect($first->overlaps($next))->toBeFalse()
        ->and($first->overlaps($clash))->toBeTrue()
        ->and($first->minutes())->toBe(60);
});

it('refuses an empty or reversed range', function () {
    new TimeRange(at('2026-12-14 10:00'), at('2026-12-14 10:00'));
})->throws(InvalidArgumentException::class);

it('accepts a visit inside opening hours', function () {
    $visit = TimeRange::startingAt(at('2026-12-14 18:30'), 90);

    expect(BookingRules::problems($visit, weekdayHours(), at('2026-12-10 12:00')))->toBe([]);
});

it('explains why a visit cannot be booked', function (string $start, int $minutes, string $problem) {
    $visit = TimeRange::startingAt(at($start), $minutes);

    expect(BookingRules::problems($visit, weekdayHours(), at('2026-12-10 12:00')))->toContain($problem);
})->with([
    'past' => ['2026-12-09 10:00', 60, 'Nie można umówić wizyty w przeszłości.'],
    'off grid' => ['2026-12-14 10:10', 60, 'Wizyta zaczyna się o pełnym kwadransie.'],
    'sunday' => ['2026-12-13 10:00', 60, 'Salon jest tego dnia zamknięty.'],
    'after closing' => ['2026-12-19 14:30', 60, 'Wizyta musi się zmieścić w godzinach otwarcia salonu.'],
    'before opening' => ['2026-12-14 08:30', 60, 'Wizyta musi się zmieścić w godzinach otwarcia salonu.'],
]);

it('counts open minutes per day and handles daylight saving dates by wall clock', function () {
    expect(weekdayHours()->minutesOn(at('2026-12-14')))->toBe(660)
        ->and(weekdayHours()->minutesOn(at('2026-12-19')))->toBe(360)
        ->and(weekdayHours()->minutesOn(at('2026-12-13')))->toBe(0)
        // 2027-03-28 is the spring change in Poland; a Sunday, closed anyway. Monday after is a normal day.
        ->and(weekdayHours()->minutesOn(at('2027-03-29')))->toBe(660);
});

it('keeps a visit that crosses the spring clock change within one wall-clock day', function () {
    $hours = new OpeningHours([6 => ['09:00', '15:00'], 7 => ['00:00', '23:00']]);
    $visit = TimeRange::startingAt(at('2027-03-28 01:30'), 60);

    expect($visit->minutes())->toBe(60)
        ->and($hours->covers($visit))->toBeTrue();
});

it('rejects malformed opening hours', function () {
    new OpeningHours([1 => ['20:00', '09:00']]);
})->throws(InvalidArgumentException::class);

it('moves a visit only from booked to a final status', function () {
    expect(AppointmentStatus::Booked->canMoveTo(AppointmentStatus::Completed))->toBeTrue()
        ->and(AppointmentStatus::Completed->canMoveTo(AppointmentStatus::Cancelled))->toBeFalse()
        ->and(AppointmentStatus::Cancelled->occupiesChair())->toBeFalse()
        ->and(AppointmentStatus::NoShow->occupiesChair())->toBeTrue();
});
