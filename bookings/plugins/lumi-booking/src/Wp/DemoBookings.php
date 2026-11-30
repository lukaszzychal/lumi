<?php

declare(strict_types=1);

namespace Lumi\Booking\Wp;

/** How seeded sample visits are told apart from visits booked by people. */
final class DemoBookings
{
    private const EMAIL_PATTERN = '/^demo\d+@example\.invalid$/D';
    public const EMAIL_LIKE = 'demo%@example.invalid';
    public const NOTES = ['', '', 'Pierwsza wizyta.', '', 'Proszę o kawę bez mleka.', '', 'Wrażliwa skóra głowy.'];

    public static function isSample(string $email): bool
    {
        return preg_match(self::EMAIL_PATTERN, $email) === 1;
    }

    public static function email(int $n): string
    {
        return "demo{$n}@example.invalid";
    }

    /** No Polish number starts with 000, so nobody can be called by mistake. */
    public static function phone(int $n): string
    {
        return sprintf('+48 000 000 %03d', $n % 1000);
    }
}
