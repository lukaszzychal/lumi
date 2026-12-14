<?php

declare(strict_types=1);

namespace App\Domain\Inventory;

use DomainException;

final class InsufficientStock extends DomainException
{
    public static function for(int $available, int $requested): self
    {
        return new self("Za mało na stanie: dostępne {$available}, potrzebne {$requested}.");
    }
}
