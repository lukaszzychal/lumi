<?php

declare(strict_types=1);

namespace Lumi\Shop\Domain\GiftCard;

enum RejectionReason: string
{
    case NoBalance = 'no_balance';
    case InvalidAmount = 'invalid_amount';
    case AlreadyUsedForVisit = 'already_used_for_visit';
    case AlreadySettled = 'already_settled';

    /** Message for the client or the salon, in the product language. */
    public function message(): string
    {
        return match ($this) {
            self::NoBalance => 'Na karcie nie ma już środków.',
            self::InvalidAmount => 'Kwota musi być większa od zera.',
            self::AlreadyUsedForVisit => 'Ta karta jest już użyta do tej wizyty.',
            self::AlreadySettled => 'Ta wizyta jest już rozliczona kartą.',
        };
    }
}
