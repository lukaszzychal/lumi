<?php

declare(strict_types=1);

namespace Lumi\Booking\Tests\Domain;

use Lumi\Booking\Domain\CancellationPolicy;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CancellationPolicyTest extends TestCase
{
    /** @return iterable<string,array{string,bool}> */
    public static function moments(): iterable
    {
        // visit: 2026-11-05 10:00 UTC
        yield 'a day before' => ['2026-11-04 10:00', true];
        yield 'exactly 12 hours before' => ['2026-11-04 22:00', true];
        yield 'one second too late' => ['2026-11-04 22:00:01', false];
        yield 'after the visit' => ['2026-11-05 11:00', false];
    }

    #[DataProvider('moments')]
    public function test_the_client_cancels_up_to_twelve_hours_before(string $now, bool $allowed): void
    {
        $start = new \DateTimeImmutable('2026-11-05 10:00', new \DateTimeZone('UTC'));

        self::assertSame($allowed, CancellationPolicy::allows($start, new \DateTimeImmutable($now, new \DateTimeZone('UTC'))));
    }
}
