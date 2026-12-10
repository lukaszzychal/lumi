<?php

declare(strict_types=1);

namespace Lumi\Client\Tests\Domain\Visits;

use Lumi\Client\Domain\Visits\VisitState;
use PHPUnit\Framework\TestCase;

final class VisitStateTest extends TestCase
{
    public function test_states_follow_the_clock_and_the_status(): void
    {
        $start = new \DateTimeImmutable('2026-12-10 10:00Z');
        $end = new \DateTimeImmutable('2026-12-10 11:00Z');

        self::assertSame(VisitState::Upcoming, VisitState::of('confirmed', $start, $end, new \DateTimeImmutable('2026-12-10 09:59Z')));
        self::assertSame(VisitState::InProgress, VisitState::of('confirmed', $start, $end, new \DateTimeImmutable('2026-12-10 10:00Z')));
        self::assertSame(VisitState::Completed, VisitState::of('confirmed', $start, $end, new \DateTimeImmutable('2026-12-10 11:00Z')));
        self::assertSame(VisitState::Cancelled, VisitState::of('cancelled', $start, $end, new \DateTimeImmutable('2026-12-09 10:00Z')));
    }
}
