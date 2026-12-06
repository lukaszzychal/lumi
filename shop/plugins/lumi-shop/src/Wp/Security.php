<?php

declare(strict_types=1);

namespace Lumi\Shop\Wp;

use Lumi\Shop\Domain\StripeContentPolicy;

/** Extends the booking plugin's security headers with Stripe's sources (cart and checkout need them). */
final class Security
{
    public static function register(): void
    {
        add_filter('lumi_security_headers', static fn (array $headers): array => StripeContentPolicy::extend($headers));
    }
}
