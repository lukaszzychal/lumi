<?php

declare(strict_types=1);

namespace App\Features\Billing;

use App\Domain\Billing\Plan;
use App\Domain\Billing\StripeKeyGuard;
use App\Domain\Billing\StripeSandboxState;

/** Reads the Stripe configuration through the test-mode guard. */
final class StripeSandbox
{
    public function state(): StripeSandboxState
    {
        return StripeKeyGuard::state(config('cashier.key'), config('cashier.secret'));
    }

    public function priceFor(Plan $plan): ?string
    {
        $price = config('lumi.stripe_prices.'.$plan->value);

        return is_string($price) && $price !== '' ? $price : null;
    }

    public function planForPrice(?string $priceId): ?Plan
    {
        foreach (Plan::cases() as $plan) {
            if ($priceId !== null && $this->priceFor($plan) === $priceId) {
                return $plan;
            }
        }

        return null;
    }
}
