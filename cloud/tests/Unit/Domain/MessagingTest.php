<?php

use App\Domain\Messaging\PhoneNumber;
use App\Domain\Messaging\ReminderPolicy;
use App\Domain\Messaging\SmsMessage;

it('normalises Polish mobile numbers', function (string $raw) {
    expect(PhoneNumber::fromInput($raw)->e164)->toBe('+48601234567');
})->with(['601 234 567', '+48 601-234-567', '0048601234567', '48601234567']);

it('rejects numbers that are not Polish mobiles', function (string $raw) {
    expect(PhoneNumber::isValid($raw))->toBeFalse();
})->with(['12345', '060123456', '+49 1512 3456789', '']);

it('masks the middle of a number for lists', function () {
    expect(PhoneNumber::fromInput('601234567')->masked())->toBe('+48 601 *** 567')
        ->and(PhoneNumber::fromInput('601234567')->display())->toBe('+48 601 234 567');
});

it('sends a reminder within a day before the visit', function () {
    $visit = new DateTimeImmutable('2026-12-15 10:00');
    $booked = new DateTimeImmutable('2026-12-01 09:00');

    expect(ReminderPolicy::isDue($visit, $booked, new DateTimeImmutable('2026-12-14 11:00')))->toBeTrue()
        ->and(ReminderPolicy::isDue($visit, $booked, new DateTimeImmutable('2026-12-14 09:00')))->toBeFalse()
        ->and(ReminderPolicy::isDue($visit, $booked, new DateTimeImmutable('2026-12-15 10:30')))->toBeFalse();
});

it('skips reminders for visits booked a moment ago', function () {
    $visit = new DateTimeImmutable('2026-12-15 10:00');

    expect(ReminderPolicy::isDue($visit, new DateTimeImmutable('2026-12-15 08:00'), new DateTimeImmutable('2026-12-15 08:01')))->toBeFalse();
});

it('writes a short reminder with day, time and service', function () {
    $text = ReminderPolicy::text('Studio Lumi Mokotów', new DateTimeImmutable('2026-12-15 10:00'), 'Strzyżenie damskie');

    expect($text)->toBe('Studio Lumi Mokotów: przypominamy o wizycie wt. 15.12 o 10:00 (Strzyżenie damskie). Zmiana terminu: zadzwoń do salonu.');
});

it('counts SMS parts, shorter for Polish letters', function () {
    $to = PhoneNumber::fromInput('601234567');

    expect((new SmsMessage($to, str_repeat('a', 160)))->parts())->toBe(1)
        ->and((new SmsMessage($to, str_repeat('a', 161)))->parts())->toBe(2)
        ->and((new SmsMessage($to, str_repeat('ą', 70)))->parts())->toBe(1)
        ->and((new SmsMessage($to, str_repeat('ą', 71)))->parts())->toBe(2);
});

it('reads a landline with its area code and a mobile in threes', function () {
    expect(PhoneNumber::fromInput('22 412 30 10')->display())->toBe('+48 22 412 30 10')
        ->and(PhoneNumber::fromInput('601234567')->display())->toBe('+48 601 234 567');
});
