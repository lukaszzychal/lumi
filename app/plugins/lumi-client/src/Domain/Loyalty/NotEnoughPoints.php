<?php

declare(strict_types=1);

namespace Lumi\Client\Domain\Loyalty;

final class NotEnoughPoints extends \DomainException
{
    public function __construct(public readonly int $balance, public readonly int $cost)
    {
        parent::__construct("Balance {$balance} is lower than {$cost}.");
    }
}
