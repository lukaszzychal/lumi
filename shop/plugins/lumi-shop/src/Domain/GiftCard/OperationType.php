<?php

declare(strict_types=1);

namespace Lumi\Shop\Domain\GiftCard;

enum OperationType: string
{
    case Issue = 'issue';
    case Hold = 'hold';
    case Release = 'release';
    case Settle = 'settle';
}
