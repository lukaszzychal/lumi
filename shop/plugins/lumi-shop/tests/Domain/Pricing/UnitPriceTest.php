<?php

declare(strict_types=1);

namespace Lumi\Shop\Tests\Domain\Pricing;

use Lumi\Shop\Domain\Pricing\UnitPrice;
use PHPUnit\Framework\TestCase;

/** Unit price required next to the price of a liquid product (price information act): per 100 ml, rounded to the grosz. */
final class UnitPriceTest extends TestCase
{
    public function testPer100MlFromALargerBottle(): void
    {
        self::assertSame(1580, UnitPrice::per100Ml(7900, 500)); // 79 zł / 500 ml
    }

    public function testPer100MlFromASmallerBottle(): void
    {
        self::assertSame(5800, UnitPrice::per100Ml(2900, 50)); // 29 zł / 50 ml
    }

    public function testRoundsHalfUpToTheGrosz(): void
    {
        self::assertSame(1666, UnitPrice::per100Ml(4165, 250)); // 41,65 zł / 250 ml = 16,66 zł exactly
        self::assertSame(1967, UnitPrice::per100Ml(5900, 300)); // 19,666… → 19,67
    }

    public function testNoUnitPriceWithoutAVolume(): void
    {
        self::assertNull(UnitPrice::per100Ml(4500, 0));
    }
}
