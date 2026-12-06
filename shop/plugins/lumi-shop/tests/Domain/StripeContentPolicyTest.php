<?php

declare(strict_types=1);

namespace Lumi\Shop\Tests\Domain;

use Lumi\Shop\Domain\StripeContentPolicy;
use PHPUnit\Framework\TestCase;

final class StripeContentPolicyTest extends TestCase
{
    private const BASE = "default-src 'self'; script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline'; "
        . "img-src 'self' data:; font-src 'self'; connect-src 'self'; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'self'";

    /** @return array<string,string> */
    private static function directives(string $csp): array
    {
        $out = [];
        foreach (array_filter(array_map('trim', explode(';', $csp))) as $part) {
            [$name, $value] = array_pad(explode(' ', $part, 2), 2, '');
            $out[$name] = $value;
        }
        return $out;
    }

    public function testAddsStripeSourcesOnlyWhereStripeNeedsThem(): void
    {
        $headers = StripeContentPolicy::extend(['Content-Security-Policy' => self::BASE, 'X-Frame-Options' => 'SAMEORIGIN']);
        $d = self::directives($headers['Content-Security-Policy']);

        self::assertStringContainsString('https://js.stripe.com', $d['script-src']);
        self::assertStringContainsString('https://api.stripe.com', $d['connect-src']);
        self::assertStringContainsString('https://js.stripe.com', $d['frame-src']);
        self::assertStringContainsString('https://hooks.stripe.com', $d['frame-src']);
        self::assertSame("'self'", $d['default-src'], 'default stays strict');
        self::assertSame("'none'", $d['object-src']);
        self::assertSame("'self'", $d['frame-ancestors'], 'nobody may frame the shop');
        self::assertSame('SAMEORIGIN', $headers['X-Frame-Options']);
    }

    public function testKeepsEveryOriginalSource(): void
    {
        $d = self::directives(StripeContentPolicy::extend(['Content-Security-Policy' => self::BASE])['Content-Security-Policy']);
        self::assertStringStartsWith("'self' 'unsafe-inline'", $d['script-src']);
        self::assertStringStartsWith("'self'", $d['connect-src']);
        self::assertStringStartsWith("'self' data:", $d['img-src']);
    }

    public function testIsIdempotent(): void
    {
        $once = StripeContentPolicy::extend(['Content-Security-Policy' => self::BASE]);
        self::assertSame($once, StripeContentPolicy::extend($once));
    }

    public function testAllowsPaymentRequestForStripeInPermissionsPolicy(): void
    {
        $h = StripeContentPolicy::extend(['Permissions-Policy' => 'camera=(), payment=(), usb=()']);
        self::assertStringContainsString('payment=(self "https://js.stripe.com")', $h['Permissions-Policy']);
        self::assertStringContainsString('camera=()', $h['Permissions-Policy']);
    }

    public function testLeavesHeadersWithoutAPolicyUntouched(): void
    {
        self::assertSame(['X-Frame-Options' => 'SAMEORIGIN'], StripeContentPolicy::extend(['X-Frame-Options' => 'SAMEORIGIN']));
    }
}
