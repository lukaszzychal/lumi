<?php

declare(strict_types=1);

namespace Lumi\Shop\Domain\Delivery;

/**
 * What the customer typed in the parcel locker search: a Polish postcode or a locker code.
 * Anything else is rejected here, so nothing unchecked reaches the carrier's API.
 */
final class PointQuery
{
    private function __construct(
        public readonly string $value,
        private readonly bool $postcode,
    ) {
    }

    public static function parse(string $input): ?self
    {
        $input = strtoupper(trim($input));
        if (preg_match('/^(\d{2})-?(\d{3})$/', $input, $m) === 1) {
            return new self($m[1] . '-' . $m[2], true);
        }
        if (preg_match('/^[A-Z]{2,6}\d{1,5}[A-Z]{0,3}$/', $input) === 1 && strlen($input) <= 12) {
            return new self($input, false);
        }
        return null;
    }

    public static function code(string $input): ?self
    {
        $query = self::parse($input);
        return $query !== null && !$query->postcode ? $query : null;
    }

    public function isPostcode(): bool
    {
        return $this->postcode;
    }
}
