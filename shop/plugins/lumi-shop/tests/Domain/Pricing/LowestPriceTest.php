<?php

declare(strict_types=1);

namespace Lumi\Shop\Tests\Domain\Pricing;

use Lumi\Shop\Domain\Pricing\PriceHistory;
use PHPUnit\Framework\TestCase;

/**
 * Omnibus rule (art. 6a of the Polish price information act): next to a reduced price, show the lowest price of the
 * 30 days before the reduction started. Prices in grosze, times as Unix timestamps (days below are counted from 0).
 */
final class LowestPriceTest extends TestCase
{
    private const DAY = 86400;
    private const NOW = 1_800_000_000;

    private static function at(int $daysAgo): int
    {
        return self::NOW - $daysAgo * self::DAY;
    }

    public function testNoReductionNoInformation(): void
    {
        $history = (new PriceHistory())->with(self::at(90), 4900);
        self::assertNull($history->lowestBeforeReduction());
    }

    public function testLowestOfTheThirtyDaysBeforeTheReduction(): void
    {
        $history = (new PriceHistory())
            ->with(self::at(90), 4900)
            ->with(self::at(20), 4500)   // short promotion
            ->with(self::at(15), 4900)   // back to normal
            ->with(self::at(3), 4165);   // current reduction started 3 days ago
        self::assertSame(4500, $history->lowestBeforeReduction());
    }

    public function testPricesOlderThanThirtyDaysBeforeTheReductionDoNotCount(): void
    {
        $history = (new PriceHistory())
            ->with(self::at(120), 3900)  // cheap long ago
            ->with(self::at(100), 4900)
            ->with(self::at(3), 4165);
        self::assertSame(4900, $history->lowestBeforeReduction(), 'the 39 zł price ended 97 days before the reduction');
    }

    public function testThePriceInForceAtTheStartOfTheWindowCounts(): void
    {
        // 45 zł was set 50 days before the reduction and stayed until 10 days before it: inside the window.
        $history = (new PriceHistory())
            ->with(self::at(53), 4500)
            ->with(self::at(13), 4900)
            ->with(self::at(3), 4165);
        self::assertSame(4500, $history->lowestBeforeReduction());
    }

    public function testAProductSoldForLessThanThirtyDaysUsesItsWholeHistory(): void
    {
        $history = (new PriceHistory())
            ->with(self::at(10), 5200)
            ->with(self::at(2), 4700);
        self::assertSame(5200, $history->lowestBeforeReduction());
    }

    public function testAFurtherCutDuringThePromotionKeepsTheReferenceFromBeforeTheFirstCut(): void
    {
        $history = (new PriceHistory())
            ->with(self::at(90), 4900)
            ->with(self::at(10), 4400)   // promotion starts
            ->with(self::at(2), 3900);   // deeper cut, same promotion
        self::assertSame(4900, $history->lowestBeforeReduction());
    }

    public function testAPriceRiseIsNotAReduction(): void
    {
        $history = (new PriceHistory())
            ->with(self::at(90), 4900)
            ->with(self::at(5), 5400);
        self::assertNull($history->lowestBeforeReduction());
    }

    public function testRecordsOnlyRealChangesAndKeepsOrder(): void
    {
        $history = (new PriceHistory())
            ->with(self::at(10), 4900)
            ->with(self::at(9), 4900)    // same price saved again
            ->with(self::at(5), 4500);
        self::assertSame([[self::at(10), 4900], [self::at(5), 4500]], $history->entries());
    }

    public function testRejectsGoingBackInTime(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new PriceHistory())->with(self::at(5), 4900)->with(self::at(10), 4500);
    }

    public function testDropsWhatIsNoLongerNeeded(): void
    {
        $history = (new PriceHistory())
            ->with(self::at(400), 3000)
            ->with(self::at(300), 4000)
            ->with(self::at(100), 4900);
        self::assertSame([[self::at(100), 4900]], $history->trimmed(self::NOW, 60)->entries(), 'older entries are not needed when the current price is older than the window');
    }

    public function testRoundTripsThroughStorage(): void
    {
        $history = (new PriceHistory())->with(self::at(10), 4900)->with(self::at(3), 4165);
        self::assertEquals($history, PriceHistory::fromArray($history->entries()));
        self::assertEquals(new PriceHistory(), PriceHistory::fromArray(['broken', [1, 'x']]));
    }
}
