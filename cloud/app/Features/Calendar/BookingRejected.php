<?php

declare(strict_types=1);

namespace App\Features\Calendar;

use RuntimeException;

final class BookingRejected extends RuntimeException
{
    /** @param list<string> $problems */
    public function __construct(public readonly array $problems)
    {
        parent::__construct(implode(' ', $problems));
    }
}
