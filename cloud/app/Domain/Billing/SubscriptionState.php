<?php

declare(strict_types=1);

namespace App\Domain\Billing;

/** Where a chain stands with its subscription, as the platform operator counts it. */
enum SubscriptionState: string
{
    case Trialing = 'trialing';
    case Active = 'active';
    case PastDue = 'past_due';
    case Canceled = 'canceled';
    /** No subscription: a trial that ended without paying. */
    case None = 'none';

    /** Stripe's subscription status, or a chain with no subscription that may still be on its free trial. */
    public static function fromStripe(?string $stripeStatus, bool $onTrial): self
    {
        return match ($stripeStatus) {
            'active' => self::Active,
            'trialing' => self::Trialing,
            'past_due', 'unpaid', 'incomplete' => self::PastDue,
            'canceled', 'incomplete_expired' => self::Canceled,
            default => $onTrial ? self::Trialing : self::None,
        };
    }

    /** Paying customers count in MRR; past due still owes the money and is not lost yet. */
    public function isPaying(): bool
    {
        return $this === self::Active || $this === self::PastDue;
    }

    public function label(): string
    {
        return match ($this) {
            self::Trialing => 'okres próbny',
            self::Active => 'aktywna',
            self::PastDue => 'zaległa płatność',
            self::Canceled => 'anulowana',
            self::None => 'bez abonamentu',
        };
    }
}
