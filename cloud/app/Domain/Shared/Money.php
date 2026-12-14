<?php

declare(strict_types=1);

namespace App\Domain\Shared;

/**
 * Amounts are kept in grosze (integers) everywhere; this formats them for people and reads form input.
 */
final class Money
{
    public static function format(int $grosze): string
    {
        $sign = $grosze < 0 ? '-' : '';
        $abs = abs($grosze);
        $zloty = intdiv($abs, 100);
        $rest = $abs % 100;
        // Polish style: space as thousands separator (non-breaking), comma for decimals, "zł" after the amount.
        $whole = number_format($zloty, 0, ',', "\u{00A0}");

        return $sign.$whole.($rest === 0 ? '' : ','.str_pad((string) $rest, 2, '0', STR_PAD_LEFT))."\u{00A0}zł";
    }

    /** A validated złoty amount from a form ("12.5", 12.5) in grosze, rounded to the nearest grosz. */
    public static function groszeFromZloty(int|float|string $zloty): int
    {
        return (int) round(((float) $zloty) * 100);
    }
}
