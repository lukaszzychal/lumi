<?php

declare(strict_types=1);

namespace Lumi\Shop\Tests\Domain\GiftCard;

use Lumi\Shop\Domain\GiftCard\GiftCardRejected;
use Lumi\Shop\Domain\GiftCard\Ledger;
use Lumi\Shop\Domain\GiftCard\Operation;
use Lumi\Shop\Domain\GiftCard\OperationType;
use Lumi\Shop\Domain\GiftCard\RejectionReason;
use PHPUnit\Framework\TestCase;

/** Amounts in grosze. A visit is identified by its booking reference. */
final class LedgerTest extends TestCase
{
    private static function card(int $amount = 20000): Ledger
    {
        return new Ledger([Operation::issue($amount)]);
    }

    private static function after(Ledger $ledger, ?Operation ...$ops): Ledger
    {
        return $ledger->with(...array_filter($ops));
    }

    private static function assertRejected(RejectionReason $reason, callable $action): void
    {
        try {
            $action();
            self::fail('expected ' . $reason->name);
        } catch (GiftCardRejected $e) {
            self::assertSame($reason, $e->reason);
        }
    }

    public function testFreshCardHasItsValueAvailable(): void
    {
        self::assertSame(20000, self::card()->available());
    }

    public function testHoldReservesTheServicePriceForAVisit(): void
    {
        $card = self::card();
        $hold = $card->hold('b1', 12000);
        self::assertSame(OperationType::Hold, $hold->type);
        self::assertSame(12000, $hold->amount);
        self::assertSame(8000, self::after($card, $hold)->available());
    }

    public function testHoldTakesAtMostWhatIsAvailable(): void
    {
        $card = self::card(5000);
        self::assertSame(5000, $card->hold('b1', 12000)->amount);
    }

    public function testOneHoldPerVisit(): void
    {
        $card = self::after(self::card(), self::card()->hold('b1', 12000));
        self::assertRejected(RejectionReason::AlreadyUsedForVisit, static fn () => $card->hold('b1', 1000));
    }

    public function testEmptyCardCannotHold(): void
    {
        $card = self::after(self::card(10000), self::card(10000)->hold('b1', 10000));
        self::assertRejected(RejectionReason::NoBalance, static fn () => $card->hold('b2', 5000));
    }

    public function testHoldNeedsAPositiveAmount(): void
    {
        self::assertRejected(RejectionReason::InvalidAmount, static fn () => self::card()->hold('b1', 0));
    }

    public function testReleaseGivesTheHoldBackOnce(): void
    {
        $card = self::after(self::card(), self::card()->hold('b1', 12000));
        $release = $card->release('b1');
        self::assertSame(12000, $release?->amount);
        $card = self::after($card, $release);
        self::assertSame(20000, $card->available());
        self::assertNull($card->release('b1'), 'releasing again does nothing');
    }

    public function testReleaseWithoutAHoldDoesNothing(): void
    {
        self::assertNull(self::card()->release('b9'));
    }

    public function testSettleTakesTheFinalPriceAndFreesTheHold(): void
    {
        // Mock-up: card 200 zł, 120 zł held, the visit finally cost 140 zł.
        $card = self::after(self::card(), self::card()->hold('b1', 12000));
        $settlement = $card->settle('b1', 14000);
        self::assertSame(14000, $settlement->fromCard);
        self::assertSame(0, $settlement->toPay);
        $card = self::after($card, $settlement->operation);
        self::assertSame(6000, $card->available(), '60 zł stays on the card');
    }

    public function testSettleChargesTheRestWhenTheCardIsShort(): void
    {
        $card = self::after(self::card(10000), self::card(10000)->hold('b1', 10000));
        $settlement = $card->settle('b1', 14000);
        self::assertSame(10000, $settlement->fromCard);
        self::assertSame(4000, $settlement->toPay);
        self::assertSame(0, self::after($card, $settlement->operation)->available());
    }

    public function testSettleCannotUseMoneyHeldForAnotherVisit(): void
    {
        $card = self::card(20000);
        $card = self::after($card, $card->hold('b1', 15000));
        $card = self::after($card, $card->hold('b2', 5000));
        $settlement = $card->settle('b2', 9000);
        self::assertSame(5000, $settlement->fromCard, 'only its own hold, the rest is held for b1');
        self::assertSame(4000, $settlement->toPay);
    }

    public function testSettleWorksWithoutAnEarlierHold(): void
    {
        $settlement = self::card()->settle('walk-in', 8000);
        self::assertSame(8000, $settlement->fromCard);
    }

    public function testAVisitIsSettledOnlyOnce(): void
    {
        $card = self::card();
        $card = self::after($card, $card->settle('b1', 5000)->operation);
        self::assertRejected(RejectionReason::AlreadySettled, static fn () => $card->settle('b1', 5000));
        self::assertRejected(RejectionReason::AlreadySettled, static fn () => $card->hold('b1', 5000));
        self::assertNull($card->release('b1'), 'a settled visit has nothing to release');
    }

    public function testSettleNeedsAPositivePrice(): void
    {
        self::assertRejected(RejectionReason::InvalidAmount, static fn () => self::card()->settle('b1', -1));
    }

    public function testBalanceNeverGoesBelowZero(): void
    {
        $card = self::card(3000);
        $card = self::after($card, $card->settle('b1', 50000)->operation);
        self::assertSame(0, $card->available());
        self::assertRejected(RejectionReason::NoBalance, static fn () => $card->settle('b2', 100));
    }

    public function testHistoryReadsInOrder(): void
    {
        $card = self::card();
        $card = self::after($card, $card->hold('b1', 12000));
        $card = self::after($card, $card->settle('b1', 14000)->operation);
        self::assertSame(['issue', 'hold', 'settle'], array_map(static fn (Operation $o): string => $o->type->value, $card->operations()));
    }

    public function testALedgerMustStartWithIssue(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new Ledger([Operation::hold('b1', 100)]);
    }
}
