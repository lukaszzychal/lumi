<?php

declare(strict_types=1);

namespace Lumi\Shop\Tests\Domain\Withdrawal;

use Lumi\Shop\Domain\Withdrawal\RefundSplit;
use Lumi\Shop\Domain\Withdrawal\WithdrawalDeadline;
use Lumi\Shop\Domain\Withdrawal\WithdrawalLink;
use PHPUnit\Framework\TestCase;

final class WithdrawalTest extends TestCase
{
    private static function warsaw(string $local): \DateTimeImmutable
    {
        return new \DateTimeImmutable($local, new \DateTimeZone('Europe/Warsaw'));
    }

    public function testFourteenDaysFromReceiptUntilTheEndOfTheDay(): void
    {
        $deadline = WithdrawalDeadline::from(self::warsaw('2026-12-03 18:40'));
        self::assertSame('2026-12-17 23:59:59', $deadline->end()->setTimezone(new \DateTimeZone('Europe/Warsaw'))->format('Y-m-d H:i:s'));
        self::assertTrue($deadline->isOpen(self::warsaw('2026-12-17 23:59')));
        self::assertFalse($deadline->isOpen(self::warsaw('2026-12-18 00:00')));
    }

    public function testCountsCalendarDaysAcrossTheClockChange(): void
    {
        // Received on 20 October (summer time), last day 3 November (winter time): still the end of the local day.
        $deadline = WithdrawalDeadline::from(self::warsaw('2026-10-20 10:00'));
        self::assertSame('2026-11-03 23:59:59', $deadline->end()->setTimezone(new \DateTimeZone('Europe/Warsaw'))->format('Y-m-d H:i:s'));
    }

    public function testDaysLeftForPeople(): void
    {
        $deadline = WithdrawalDeadline::from(self::warsaw('2026-12-03 18:40'));
        // The receipt day itself does not start the 14 days (they count from the next day), but one can withdraw on it:
        // 3 December plus 4–17 December = 15 days on which a withdrawal is still possible.
        self::assertSame(15, $deadline->daysLeft(self::warsaw('2026-12-03 20:00')));
        self::assertSame(1, $deadline->daysLeft(self::warsaw('2026-12-17 09:00')), 'the last day still counts');
        self::assertSame(0, $deadline->daysLeft(self::warsaw('2026-12-18 09:00')));
    }

    public function testSignedLinkWorksUntilItExpires(): void
    {
        $now = 1_800_000_000;
        $link = WithdrawalLink::sign(1042, 'anna@example.com', $now, 'secret');
        self::assertTrue(WithdrawalLink::verify(1042, 'anna@example.com', $link['expires'], $link['signature'], $now + 3600, 'secret'));
        self::assertTrue(WithdrawalLink::verify(1042, 'ANNA@example.com ', $link['expires'], $link['signature'], $now, 'secret'), 'e-mail case and spaces do not matter');
        self::assertFalse(WithdrawalLink::verify(1042, 'anna@example.com', $link['expires'], $link['signature'], $link['expires'] + 1, 'secret'), 'expired');
    }

    public function testSignedLinkCannotBeMovedOrForged(): void
    {
        $now = 1_800_000_000;
        $link = WithdrawalLink::sign(1042, 'anna@example.com', $now, 'secret');
        self::assertFalse(WithdrawalLink::verify(1043, 'anna@example.com', $link['expires'], $link['signature'], $now, 'secret'), 'another order');
        self::assertFalse(WithdrawalLink::verify(1042, 'ola@example.com', $link['expires'], $link['signature'], $now, 'secret'), 'another e-mail');
        self::assertFalse(WithdrawalLink::verify(1042, 'anna@example.com', $link['expires'] + 86400, $link['signature'], $now, 'secret'), 'longer validity typed in');
        self::assertFalse(WithdrawalLink::verify(1042, 'anna@example.com', $link['expires'], $link['signature'], $now, 'other-secret'), 'other key');
        self::assertFalse(WithdrawalLink::verify(1042, 'anna@example.com', $link['expires'], 'abc', $now, 'secret'), 'garbage');
        self::assertSame(24 * 3600, $link['expires'] - $now, 'valid for a day');
    }

    public function testALinkCanLastUntilAGivenMoment(): void
    {
        $until = 1_800_000_000 + 40 * 86400;
        $link = WithdrawalLink::signUntil(7, 'a@example.com', $until, 'secret');
        self::assertTrue(WithdrawalLink::verify(7, 'a@example.com', $link['expires'], $link['signature'], $until, 'secret'));
        self::assertFalse(WithdrawalLink::verify(7, 'a@example.com', $link['expires'], $link['signature'], $until + 1, 'secret'));
    }

    public function testRefundSharesTheOrderDiscountsInProportion(): void
    {
        // Balayage set: 56 + 54 + 59 = 169 zł, set discount −16,90 zł. Returning only the oil (59 zł) gives back 53,10 zł.
        $split = RefundSplit::of([1 => 5600, 2 => 5400, 3 => 5900], -1690);
        self::assertSame(5310, $split[3]);
        self::assertSame(15210, array_sum($split), 'the shares add up to what was paid, to the grosz');
    }

    public function testRefundRoundingNeverLosesAGrosz(): void
    {
        $split = RefundSplit::of([1 => 3333, 2 => 3333, 3 => 3334], -1000);
        self::assertSame(9000, array_sum($split));
        self::assertSame([1 => 3000, 2 => 3000, 3 => 3000], $split);
    }

    public function testRefundWithoutDiscountsIsThePrice(): void
    {
        self::assertSame([7 => 4500], RefundSplit::of([7 => 4500], 0));
    }
}
