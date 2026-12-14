<?php

declare(strict_types=1);

namespace Lumi\Client\Domain\Loyalty;

final readonly class Reward
{
    public function __construct(public string $id, public string $name, public int $cost, public string $note)
    {
    }
}
