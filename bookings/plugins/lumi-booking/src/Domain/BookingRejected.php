<?php

declare(strict_types=1);

namespace Lumi\Booking\Domain;

/** Rezerwacja odrzucona przez regułę domenową (przed próbą zajęcia slotów). */
final class BookingRejected extends \DomainException
{
    public function __construct(public readonly RejectionReason $reason)
    {
        parent::__construct($reason->value);
    }
}
