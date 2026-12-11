<?php

declare(strict_types=1);

namespace Lumi\Client\Tests\Domain\Loyalty;

use Lumi\Client\Domain\Loyalty\EarningPolicy;
use PHPUnit\Framework\TestCase;

final class EarningPolicyTest extends TestCase
{
    private function at(string $utc): \DateTimeImmutable
    {
        return new \DateTimeImmutable($utc, new \DateTimeZone('UTC'));
    }

    public function test_a_confirmed_visit_that_has_ended_earns_points(): void
    {
        self::assertTrue(EarningPolicy::earns('confirmed', $this->at('2026-12-01 10:00'), $this->at('2026-12-01 10:01')));
    }

    public function test_a_visit_earns_at_the_minute_it_ends(): void
    {
        self::assertTrue(EarningPolicy::earns('confirmed', $this->at('2026-12-01 10:00'), $this->at('2026-12-01 10:00')));
    }

    public function test_a_visit_still_in_progress_earns_nothing(): void
    {
        self::assertFalse(EarningPolicy::earns('confirmed', $this->at('2026-12-01 10:00'), $this->at('2026-12-01 09:59')));
    }

    public function test_a_cancelled_visit_earns_nothing_even_in_the_past(): void
    {
        self::assertFalse(EarningPolicy::earns('cancelled', $this->at('2026-11-01 10:00'), $this->at('2026-12-01 10:00')));
    }

    public function test_points_for_a_visit_follow_the_price_once_it_took_place(): void
    {
        $end = $this->at('2026-12-01 10:00');

        self::assertSame(120, EarningPolicy::pointsFor('confirmed', $end, $this->at('2026-12-01 10:00'), 'od 120 zł'));
        self::assertSame(0, EarningPolicy::pointsFor('confirmed', $end, $this->at('2026-12-01 09:59'), 'od 120 zł'));
        self::assertSame(0, EarningPolicy::pointsFor('cancelled', $end, $this->at('2026-12-02 10:00'), 'od 120 zł'));
    }
}
