<?php

declare(strict_types=1);

namespace Lumi\Booking\Wp;

final class InvalidInput extends \InvalidArgumentException
{
    /** @param array<string,string> $errors pole => komunikat */
    public function __construct(public readonly array $errors)
    {
        parent::__construct('Dane rezerwacji są niepoprawne.');
    }
}
