<?php

declare(strict_types=1);

namespace Lumi\Shop\Tests\Domain\Recommendation;

use Lumi\Shop\Domain\Recommendation\CartLine;
use Lumi\Shop\Domain\Recommendation\ProductSet;
use Lumi\Shop\Domain\Recommendation\SetDiscount;
use PHPUnit\Framework\TestCase;

/** Amounts in grosze. Each unit in the cart can count towards one set only. */
final class SetDiscountTest extends TestCase
{
    private static function sets(): array
    {
        return [
            new ProductSet('balayage', 'Zestaw po balayage', ['COOL', 'COND', 'OIL'], 10),
            new ProductSet('odbudowa', 'Zestaw po odbudowie', ['MASK', 'OIL'], 10),
        ];
    }

    /** @param array<string,array{int,int}> $lines sku => [quantity, unit price] */
    private static function cart(array $lines): array
    {
        return array_map(static fn (string $sku, array $l): CartLine => new CartLine($sku, $l[0], $l[1]), array_keys($lines), $lines);
    }

    public function testCompleteSetGetsTenPercentOffItsItems(): void
    {
        $applied = SetDiscount::apply(self::sets(), self::cart(['COOL' => [1, 5600], 'COND' => [1, 5400], 'OIL' => [1, 5900]]));
        self::assertCount(1, $applied);
        self::assertSame('balayage', $applied[0]->set->id);
        self::assertSame(1, $applied[0]->count);
        self::assertSame(1690, $applied[0]->amount);
    }

    public function testIncompleteSetGetsNothing(): void
    {
        self::assertSame([], SetDiscount::apply(self::sets(), self::cart(['COOL' => [1, 5600], 'OIL' => [1, 5900]])));
    }

    public function testCountsHowManyFullSetsTheCartHolds(): void
    {
        $applied = SetDiscount::apply(self::sets(), self::cart(['COOL' => [2, 5600], 'COND' => [3, 5400], 'OIL' => [2, 5900]]));
        self::assertSame(2, $applied[0]->count);
        self::assertSame(3380, $applied[0]->amount);
    }

    public function testASharedProductIsNotCountedTwice(): void
    {
        // One oil, both sets otherwise complete: only one set may use it, the more valuable one.
        $applied = SetDiscount::apply(self::sets(), self::cart(['COOL' => [1, 5600], 'COND' => [1, 5400], 'OIL' => [1, 5900], 'MASK' => [1, 6900]]));
        self::assertCount(1, $applied);
        self::assertSame('balayage', $applied[0]->set->id, 'balayage set is worth 169 zł, the other 128 zł');
        self::assertSame(1690, SetDiscount::total($applied));
    }

    public function testTwoOilsLetBothSetsApply(): void
    {
        $applied = SetDiscount::apply(self::sets(), self::cart(['COOL' => [1, 5600], 'COND' => [1, 5400], 'OIL' => [2, 5900], 'MASK' => [1, 6900]]));
        self::assertSame(['balayage', 'odbudowa'], array_map(static fn ($a) => $a->set->id, $applied));
        self::assertSame(1690 + 1280, SetDiscount::total($applied));
    }

    public function testRoundsHalfUpToWholeGrosze(): void
    {
        $set = new ProductSet('x', 'X', ['A', 'B'], 10);
        self::assertSame(1, SetDiscount::apply([$set], self::cart(['A' => [1, 3], 'B' => [1, 2]]))[0]->amount, '0.5 grosz rounds to 1');
    }

    public function testIgnoresLinesWithoutQuantityOrPrice(): void
    {
        self::assertSame([], SetDiscount::apply(self::sets(), self::cart(['COOL' => [0, 5600], 'COND' => [1, 5400], 'OIL' => [1, 5900]])));
    }

    public function testRejectsAnInvalidSet(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new ProductSet('x', 'X', ['A'], 10);
    }

    public function testRejectsAPercentOutsideOneToFifty(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new ProductSet('x', 'X', ['A', 'B'], 80);
    }
}
