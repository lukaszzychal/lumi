<?php

declare(strict_types=1);

namespace Lumi\Shop\Domain;

/**
 * The demo must never take real money: Stripe is enabled only with a pair of test-mode keys.
 * Stripe marks the mode in the key prefix, so the check needs no network call.
 */
final class StripeTestMode
{
    public static function allows(string $publishableKey, string $secretKey): bool
    {
        return self::hasPrefix($publishableKey, ['pk_test_'])
            && self::hasPrefix($secretKey, ['sk_test_', 'rk_test_']);
    }

    public static function isWebhookSecret(string $secret): bool
    {
        return self::hasPrefix($secret, ['whsec_']);
    }

    /** @param list<string> $prefixes */
    private static function hasPrefix(string $key, array $prefixes): bool
    {
        foreach ($prefixes as $prefix) {
            if (str_starts_with($key, $prefix) && preg_match('/^[A-Za-z0-9_]+$/', $key) === 1 && strlen($key) > strlen($prefix)) {
                return true;
            }
        }
        return false;
    }
}
