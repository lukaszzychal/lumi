<?php

declare(strict_types=1);

namespace Lumi\Shop\Tests\Domain\Delivery;

use Lumi\Shop\Domain\Delivery\DeliveryMethod;
use Lumi\Shop\Domain\Delivery\DeliveryPrice;
use PHPUnit\Framework\TestCase;

/** Amounts are in grosze (1/100 zł) to avoid floating point errors. */
final class DeliveryPriceTest extends TestCase
{
    public function testRegularPricesBelowTheThreshold(): void
    {
        self::assertSame(1399, DeliveryPrice::for(DeliveryMethod::ParcelLocker, 15210));
        self::assertSame(1699, DeliveryPrice::for(DeliveryMethod::Courier, 15210));
        self::assertSame(0, DeliveryPrice::for(DeliveryMethod::SalonPickup, 15210));
    }

    public function testFreeFromExactlyTheThreshold(): void
    {
        self::assertSame(1399, DeliveryPrice::for(DeliveryMethod::ParcelLocker, 19899), 'one grosz short');
        self::assertSame(0, DeliveryPrice::for(DeliveryMethod::ParcelLocker, 19900));
        self::assertSame(0, DeliveryPrice::for(DeliveryMethod::Courier, 19900));
        self::assertSame(0, DeliveryPrice::for(DeliveryMethod::Courier, 50000));
    }

    public function testMissingAmountToFreeDelivery(): void
    {
        self::assertSame(4690, DeliveryPrice::missingForFree(15210));
        self::assertSame(0, DeliveryPrice::missingForFree(19900));
        self::assertSame(0, DeliveryPrice::missingForFree(25000));
    }

    public function testRejectsANegativeSubtotal(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        DeliveryPrice::for(DeliveryMethod::Courier, -1);
    }

    public function testKnowsWhichMethodsNeedAParcelPoint(): void
    {
        self::assertTrue(DeliveryMethod::ParcelLocker->needsParcelPoint());
        self::assertFalse(DeliveryMethod::Courier->needsParcelPoint());
        self::assertFalse(DeliveryMethod::SalonPickup->needsParcelPoint());
    }
}
