<?php

declare(strict_types=1);

namespace Lumi\Shop\Tests\Domain;

use Lumi\Shop\Domain\StripeTestMode;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class StripeTestModeTest extends TestCase
{
    public function testAcceptsATestKeyPair(): void
    {
        self::assertTrue(StripeTestMode::allows('pk_test_abc123', 'sk_test_def456'));
        self::assertTrue(StripeTestMode::allows('pk_test_abc123', 'rk_test_def456'), 'restricted test key');
    }

    /** @return iterable<string,array{string,string}> */
    public static function rejectedPairs(): iterable
    {
        yield 'live secret' => ['pk_test_abc', 'sk_live_abc'];
        yield 'live publishable' => ['pk_live_abc', 'sk_test_abc'];
        yield 'restricted live' => ['pk_test_abc', 'rk_live_abc'];
        yield 'empty secret' => ['pk_test_abc', ''];
        yield 'empty publishable' => ['', 'sk_test_abc'];
        yield 'prefix only' => ['pk_test_', 'sk_test_'];
        yield 'secret in publishable slot' => ['sk_test_abc', 'sk_test_abc'];
        yield 'whitespace' => [' pk_test_abc', 'sk_test_abc'];
        yield 'unknown' => ['abc', 'def'];
    }

    #[DataProvider('rejectedPairs')]
    public function testRejectsAnythingThatIsNotAPairOfTestKeys(string $publishable, string $secret): void
    {
        self::assertFalse(StripeTestMode::allows($publishable, $secret));
    }

    public function testWebhookSecretMustLookLikeOneOrBeAbsent(): void
    {
        self::assertTrue(StripeTestMode::isWebhookSecret('whsec_abc123'));
        self::assertFalse(StripeTestMode::isWebhookSecret('sk_test_abc'));
        self::assertFalse(StripeTestMode::isWebhookSecret(''));
    }
}
