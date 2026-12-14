<?php

declare(strict_types=1);

namespace App\Domain\Billing;

/**
 * The demo may only ever talk to Stripe in test mode. A live key switches billing off instead of charging anyone.
 */
final class StripeKeyGuard
{
    private const TEST_PREFIXES = ['sk_test_', 'pk_test_', 'rk_test_'];

    public static function state(?string $publishableKey, ?string $secretKey): StripeSandboxState
    {
        $publishableKey = trim((string) $publishableKey);
        $secretKey = trim((string) $secretKey);

        if ($publishableKey === '' && $secretKey === '') {
            return StripeSandboxState::NotConfigured;
        }
        if ($publishableKey === '' || $secretKey === '') {
            return StripeSandboxState::Incomplete;
        }
        if (! self::isTestKey($publishableKey) || ! self::isTestKey($secretKey)) {
            return StripeSandboxState::RefusedLiveKey;
        }

        return StripeSandboxState::Ready;
    }

    private static function isTestKey(string $key): bool
    {
        foreach (self::TEST_PREFIXES as $prefix) {
            if (str_starts_with($key, $prefix)) {
                return true;
            }
        }

        return false;
    }
}
