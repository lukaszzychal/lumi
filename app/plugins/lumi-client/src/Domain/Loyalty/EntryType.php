<?php

declare(strict_types=1);

namespace Lumi\Client\Domain\Loyalty;

enum EntryType: string
{
    case Earn = 'earn';
    case Redeem = 'redeem';
}
