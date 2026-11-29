<?php

declare(strict_types=1);

namespace Lumi\Booking\Tests\Wp;

use Lumi\Booking\Wp\AdminRest;
use Lumi\Booking\Wp\Hardening;
use PHPUnit\Framework\TestCase;

final class HardeningTest extends TestCase
{
    public function testPublicPagesGetBaselineHeaders(): void
    {
        $h = Hardening::headers(false);
        self::assertSame('nosniff', $h['X-Content-Type-Options']);
        self::assertSame('strict-origin-when-cross-origin', $h['Referrer-Policy']);
        self::assertStringContainsString("frame-ancestors 'self'", $h['Content-Security-Policy']);
        self::assertStringContainsString("object-src 'none'", $h['Content-Security-Policy']);
        self::assertArrayNotHasKey('Cache-Control', $h);
    }

    public function testCancelPageHidesTokenFromReferrerAndCache(): void
    {
        $h = Hardening::headers(true);
        self::assertSame('no-referrer', $h['Referrer-Policy']);
        self::assertStringContainsString('no-store', $h['Cache-Control']);
    }

    public function testAdminDateValidationRejectsImpossibleDates(): void
    {
        self::assertTrue(AdminRest::isValidDate('2026-11-09'));
        self::assertTrue(AdminRest::isValidDate('2028-02-29'));
        foreach (['2026-13-45', '2026-02-30', '2027-02-29', '2026-1-1', '', '2026-11-09 00:00', "2026-11-09\n"] as $bad) {
            self::assertFalse(AdminRest::isValidDate($bad), $bad);
        }
    }
}
