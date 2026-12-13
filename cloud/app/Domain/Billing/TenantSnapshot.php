<?php

declare(strict_types=1);

namespace App\Domain\Billing;

use DateTimeImmutable;

/** One chain as the platform metrics see it. */
final readonly class TenantSnapshot
{
    public function __construct(
        public Plan $plan,
        public SubscriptionState $state,
        public DateTimeImmutable $createdAt,
        public ?DateTimeImmutable $trialEndsAt = null,
        /** When a cancelled subscription stopped. */
        public ?DateTimeImmutable $endedAt = null,
    ) {}
}
