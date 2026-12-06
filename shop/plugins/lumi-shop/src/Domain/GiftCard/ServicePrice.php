<?php

declare(strict_types=1);

namespace Lumi\Shop\Domain\GiftCard;

/** Amounts around a visit, in grosze: the service's price label ("od 120 zł") and the price the salon types in. */
final class ServicePrice
{
    private const MAX = 9_999_99; // 9 999,99 zł: anything above is a typo for a hair salon

    /** First amount in a price label; null when there is none (the hold then takes what the card has). */
    public static function fromLabel(string $label): ?int
    {
        $compact = str_replace(["\u{00A0}", ' '], '', $label);
        if (preg_match('/(\d+)(?:[,.](\d{1,2}))?/', $compact, $m) !== 1) {
            return null;
        }
        $grosze = (int) $m[1] * 100 + (int) str_pad($m[2] ?? '0', 2, '0');
        return $grosze > 0 ? $grosze : null;
    }

    /** Final price typed in the settlement form: "140", "140,50", "140.5 zł". */
    public static function fromTyped(string $typed): ?int
    {
        $clean = trim(str_ireplace(['zł', "\u{00A0}"], ['', ' '], $typed));
        if (preg_match('/^(\d{1,4})(?:[,.](\d{1,2}))?$/', str_replace(' ', '', $clean), $m) !== 1) {
            return null;
        }
        $grosze = (int) $m[1] * 100 + (int) str_pad($m[2] ?? '0', 2, '0');
        return $grosze > 0 && $grosze <= self::MAX ? $grosze : null;
    }

    public static function format(int $grosze): string
    {
        return number_format($grosze / 100, 2, ',', "\u{00A0}") . "\u{00A0}zł";
    }
}
