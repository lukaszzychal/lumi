<?php

declare(strict_types=1);

namespace Lumi\Client\Tests\Domain\Stats;

use Lumi\Client\Domain\Stats\OwnerStats;
use Lumi\Client\Domain\Stats\VisitRecord;
use PHPUnit\Framework\TestCase;

final class OwnerStatsTest extends TestCase
{
    /** Thursday 2026-12-10, 12:00 Warsaw. */
    private static function now(): \DateTimeImmutable
    {
        return new \DateTimeImmutable('2026-12-10 11:00', new \DateTimeZone('UTC'));
    }

    private static function visit(string $warsawStart, string $client, string $service = 'Strzyżenie', int $price = 120, bool $cancelled = false, int $minutes = 60): VisitRecord
    {
        $start = new \DateTimeImmutable($warsawStart, new \DateTimeZone('Europe/Warsaw'));
        return new VisitRecord($start, $start->modify("+{$minutes} minutes"), $cancelled, $service, $price, $client);
    }

    public function test_an_empty_salon_has_zero_counts_and_no_rates(): void
    {
        $stats = OwnerStats::compute([], 2, self::now());

        self::assertSame('2026-11-30', $stats['from']);
        self::assertSame('2026-12-13', $stats['to']);
        self::assertSame([['week' => '2026-11-30', 'visits' => 0], ['week' => '2026-12-07', 'visits' => 0]], $stats['weeks']);
        self::assertSame(0, $stats['visits']);
        self::assertNull($stats['returning_rate']);
        self::assertNull($stats['cancellation_rate']);
        self::assertSame([], $stats['hours']);
    }

    public function test_visits_per_week_count_held_visits_by_warsaw_week(): void
    {
        // Arrange: Sunday 23:30 Warsaw is already Sunday 22:30 UTC, still the first week.
        $records = [
            self::visit('2026-12-06 23:30', 'a'),
            self::visit('2026-12-07 09:00', 'b'),
            self::visit('2026-12-08 10:00', 'c', cancelled: true),
            self::visit('2026-11-20 10:00', 'd'), // before the range
        ];

        // Act
        $stats = OwnerStats::compute($records, 2, self::now());

        // Assert
        self::assertSame([['week' => '2026-11-30', 'visits' => 1], ['week' => '2026-12-07', 'visits' => 1]], $stats['weeks']);
        self::assertSame(2, $stats['visits']);
    }

    public function test_revenue_counts_only_held_visits_that_already_ended(): void
    {
        $records = [
            self::visit('2026-12-09 10:00', 'a', price: 120),
            self::visit('2026-12-09 12:00', 'b', price: 260, cancelled: true),
            self::visit('2026-12-11 10:00', 'c', price: 420), // tomorrow
        ];

        self::assertSame(120, OwnerStats::compute($records, 1, self::now())['revenue']);
    }

    public function test_cancellation_rate_is_cancelled_out_of_all_visits_in_the_range(): void
    {
        $records = [self::visit('2026-12-08 10:00', 'a'), self::visit('2026-12-08 11:00', 'b'), self::visit('2026-12-08 12:00', 'c'), self::visit('2026-12-08 13:00', 'd', cancelled: true)];

        self::assertSame(0.25, OwnerStats::compute($records, 1, self::now())['cancellation_rate']);
    }

    public function test_a_client_returns_after_an_earlier_held_visit_or_with_two_visits_in_the_range(): void
    {
        $records = [
            self::visit('2026-10-01 10:00', 'a'),                  // a came before the range
            self::visit('2026-12-08 10:00', 'a'),
            self::visit('2026-10-01 10:00', 'b', cancelled: true), // b's earlier visit was cancelled: not returning
            self::visit('2026-12-08 11:00', 'b'),
            self::visit('2026-12-01 10:00', 'c'),                  // c twice in the range
            self::visit('2026-12-09 10:00', 'c'),
            self::visit('2026-12-09 12:00', 'd'),
        ];

        self::assertSame(0.5, OwnerStats::compute($records, 2, self::now())['returning_rate']);
    }

    public function test_top_services_are_sorted_by_visits_then_name_and_skip_cancelled(): void
    {
        $records = [
            self::visit('2026-12-08 10:00', 'a', 'Manicure'),
            self::visit('2026-12-08 11:00', 'b', 'Balayage'),
            self::visit('2026-12-08 12:00', 'c', 'Manicure'),
            self::visit('2026-12-08 13:00', 'd', 'Brwi'),
            self::visit('2026-12-08 14:00', 'e', 'Brwi', cancelled: true),
        ];

        self::assertSame([
            ['service' => 'Manicure', 'visits' => 2],
            ['service' => 'Balayage', 'visits' => 1],
            ['service' => 'Brwi', 'visits' => 1],
        ], OwnerStats::compute($records, 1, self::now())['top_services']);
    }

    public function test_busiest_hours_use_the_warsaw_clock_and_fill_gaps(): void
    {
        $records = [self::visit('2026-12-08 09:30', 'a'), self::visit('2026-12-08 09:00', 'b'), self::visit('2026-12-08 11:00', 'c')];

        self::assertSame([['hour' => 9, 'visits' => 2], ['hour' => 10, 'visits' => 0], ['hour' => 11, 'visits' => 1]], OwnerStats::compute($records, 1, self::now())['hours']);
    }

    public function test_the_range_is_limited(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        OwnerStats::compute([], 53, self::now());
    }
}
