<?php

declare(strict_types=1);

namespace Lumi\Client\Tests\Domain\Loyalty;

use Lumi\Client\Domain\Loyalty\EntryType;
use Lumi\Client\Domain\Loyalty\LedgerEntry;
use Lumi\Client\Domain\Loyalty\NotEnoughPoints;
use Lumi\Client\Domain\Loyalty\PointsLedger;
use PHPUnit\Framework\TestCase;

final class PointsLedgerTest extends TestCase
{
    private static function utc(string $time): \DateTimeImmutable
    {
        return new \DateTimeImmutable($time, new \DateTimeZone('UTC'));
    }

    private static function earn(int $points, string $at, int $bookingId = 1): LedgerEntry
    {
        return new LedgerEntry(EntryType::Earn, $points, self::utc($at), $bookingId);
    }

    private static function redeem(int $points, string $at): LedgerEntry
    {
        return new LedgerEntry(EntryType::Redeem, $points, self::utc($at));
    }

    public function test_an_empty_ledger_has_no_points(): void
    {
        self::assertSame(0, (new PointsLedger([]))->balance(self::utc('2026-12-10 12:00')));
    }

    public function test_balance_is_earned_minus_redeemed(): void
    {
        // Arrange
        $ledger = new PointsLedger([self::earn(120, '2026-10-01 10:00', 1), self::earn(260, '2026-11-01 10:00', 2), self::redeem(300, '2026-11-02 10:00')]);

        // Act, Assert
        self::assertSame(80, $ledger->balance(self::utc('2026-12-10 12:00')));
    }

    public function test_points_earned_in_the_future_do_not_count_yet(): void
    {
        $ledger = new PointsLedger([self::earn(120, '2026-12-11 10:00')]);

        self::assertSame(0, $ledger->balance(self::utc('2026-12-10 12:00')));
    }

    public function test_points_expire_exactly_twelve_months_after_the_visit(): void
    {
        // Visit ended 2025-12-10 11:00 Warsaw (10:00 UTC, winter time on both dates).
        $ledger = new PointsLedger([self::earn(120, '2025-12-10 10:00')]);

        self::assertSame(120, $ledger->balance(self::utc('2026-12-10 09:59:59')), 'a second before the boundary');
        self::assertSame(0, $ledger->balance(self::utc('2026-12-10 10:00')), 'at the boundary the points are gone');
    }

    public function test_expiry_keeps_the_warsaw_wall_clock_across_a_daylight_saving_change(): void
    {
        // Ends 2026-03-28 12:00 Warsaw (CET, 11:00 UTC). Expiry 2027-03-28 12:00 Warsaw, which is summer time (10:00 UTC).
        $ledger = new PointsLedger([self::earn(100, '2026-03-28 11:00')]);

        self::assertEquals(self::utc('2027-03-28 10:00'), PointsLedger::expiresAt(self::utc('2026-03-28 11:00')));
        self::assertSame(100, $ledger->balance(self::utc('2027-03-28 09:59')));
        self::assertSame(0, $ledger->balance(self::utc('2027-03-28 10:30')), 'a naive UTC year would still show the points here');
    }

    public function test_redemption_uses_the_oldest_points_first_so_only_the_rest_of_them_expires(): void
    {
        // Arrange: 200 from January, 200 from June; 300 redeemed in July uses all of January and 100 of June.
        $ledger = new PointsLedger([
            self::earn(200, '2026-01-15 10:00', 1),
            self::earn(200, '2026-06-15 10:00', 2),
            self::redeem(300, '2026-07-01 10:00'),
        ]);

        // Act, Assert: January's expiry in 2027 takes nothing more, June's 100 remain until June 2027.
        self::assertSame(100, $ledger->balance(self::utc('2027-02-01 10:00')));
        self::assertSame(0, $ledger->balance(self::utc('2027-06-16 10:00')));
    }

    public function test_expired_points_cannot_be_redeemed(): void
    {
        $ledger = new PointsLedger([self::earn(500, '2025-01-10 10:00')]);

        $this->expectException(NotEnoughPoints::class);
        $ledger->redeem(300, self::utc('2026-02-01 10:00'));
    }

    public function test_redeeming_more_than_the_balance_is_refused_and_the_balance_never_goes_negative(): void
    {
        $ledger = new PointsLedger([self::earn(299, '2026-11-01 10:00')]);

        try {
            $ledger->redeem(300, self::utc('2026-12-01 10:00'));
            self::fail('expected NotEnoughPoints');
        } catch (NotEnoughPoints $e) {
            self::assertSame(299, $e->balance);
        }
        self::assertSame(299, $ledger->balance(self::utc('2026-12-01 10:00')));
    }

    public function test_redeeming_the_exact_balance_is_allowed(): void
    {
        $ledger = new PointsLedger([self::earn(300, '2026-11-01 10:00')]);

        $entry = $ledger->redeem(300, self::utc('2026-12-01 10:00'));

        self::assertSame(EntryType::Redeem, $entry->type);
        self::assertSame(300, $entry->points);
        self::assertSame(0, (new PointsLedger([self::earn(300, '2026-11-01 10:00'), $entry]))->balance(self::utc('2026-12-01 10:00')));
    }

    public function test_the_redemption_must_be_a_positive_number_of_points(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new PointsLedger([]))->redeem(0, self::utc('2026-12-01 10:00'));
    }

    public function test_next_expiry_names_the_oldest_remaining_points(): void
    {
        $ledger = new PointsLedger([
            self::earn(200, '2026-01-15 10:00', 1),
            self::earn(200, '2026-06-15 10:00', 2),
            self::redeem(150, '2026-07-01 10:00'),
        ]);

        $next = $ledger->nextExpiry(self::utc('2026-12-10 10:00'));

        self::assertNotNull($next);
        self::assertSame(50, $next['points']);
        self::assertEquals(self::utc('2027-01-15 10:00'), $next['at']);
    }

    public function test_no_next_expiry_without_points(): void
    {
        self::assertNull((new PointsLedger([]))->nextExpiry(self::utc('2026-12-10 10:00')));
    }

    public function test_a_ledger_that_redeems_more_than_was_available_is_rejected_as_corrupt(): void
    {
        $this->expectException(\LogicException::class);
        (new PointsLedger([self::earn(100, '2026-11-01 10:00'), self::redeem(200, '2026-11-02 10:00')]))->balance(self::utc('2026-12-01 10:00'));
    }
}
