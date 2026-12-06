<?php

declare(strict_types=1);

namespace Lumi\Shop\Domain\GiftCard;

final class GiftCardRejected extends \DomainException
{
    public function __construct(public readonly RejectionReason $reason)
    {
        parent::__construct($reason->message());
    }
}
