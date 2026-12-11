<?php

declare(strict_types=1);

namespace App\Domain\Messaging;

use InvalidArgumentException;

/** Polish phone number (mobile or landline) normalised to E.164: +48 and nine digits. Stored that way, displayed on read. */
final readonly class PhoneNumber
{
    private function __construct(public string $e164) {}

    public static function fromInput(string $raw): self
    {
        $digits = preg_replace('/\D+/', '', $raw) ?? '';
        if (str_starts_with($digits, '0048')) {
            $digits = substr($digits, 4);
        } elseif (strlen($digits) === 11 && str_starts_with($digits, '48')) {
            $digits = substr($digits, 2);
        }
        if (strlen($digits) !== 9 || $digits[0] === '0') {
            throw new InvalidArgumentException('Podaj polski numer telefonu (9 cyfr).');
        }

        return new self('+48'.$digits);
    }

    public static function isValid(string $raw): bool
    {
        try {
            self::fromInput($raw);

            return true;
        } catch (InvalidArgumentException) {
            return false;
        }
    }

    /** How people read it: mobiles "+48 601 234 567", landlines with the area code "+48 22 412 30 10". */
    public function display(): string
    {
        $n = substr($this->e164, 3);
        if (! $this->isMobile()) {
            return '+48 '.substr($n, 0, 2).' '.substr($n, 2, 3).' '.substr($n, 5, 2).' '.substr($n, 7, 2);
        }

        return '+48 '.substr($n, 0, 3).' '.substr($n, 3, 3).' '.substr($n, 6, 3);
    }

    /** Polish mobile numbers start with 4–8 after the country code; others are landlines with a two-digit area code. */
    private function isMobile(): bool
    {
        return in_array($this->e164[3], ['4', '5', '6', '7', '8'], true);
    }

    /** Masked for lists, the full number stays on the client's card. */
    public function masked(): string
    {
        $n = substr($this->e164, 3);

        return '+48 '.substr($n, 0, 3).' *** '.substr($n, 6, 3);
    }
}
