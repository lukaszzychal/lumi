<?php

declare(strict_types=1);

namespace Lumi\Shop\Tests\Domain\Withdrawal;

use Lumi\Shop\Domain\Withdrawal\DeliveryRefund;
use PHPUnit\Framework\TestCase;

/**
 * Withdrawing from the whole contract gives back the delivery cost too, but not more than the cheapest standard
 * delivery the shop offered (Directive 2011/83/EU art. 13, Polish consumer rights act art. 32). A partial
 * withdrawal keeps the delivery, which was still needed for what the customer kept.
 */
final class DeliveryRefundTest extends TestCase
{
    private const CHEAPEST = 1399; // parcel locker

    public function testWholeOrderGetsTheDeliveryBack(): void
    {
        self::assertSame(1399, DeliveryRefund::amount(true, 1399, self::CHEAPEST));
    }

    public function testAMoreExpensiveDeliveryIsReturnedOnlyUpToTheCheapestStandardOne(): void
    {
        self::assertSame(1399, DeliveryRefund::amount(true, 1699, self::CHEAPEST), 'courier 16,99 zł: 13,99 zł back');
    }

    public function testPartialWithdrawalKeepsTheDelivery(): void
    {
        self::assertSame(0, DeliveryRefund::amount(false, 1399, self::CHEAPEST));
    }

    public function testTheCheapestStandardDeliveryIsTheParcelLockerNotThePickUp(): void
    {
        self::assertSame(1399, \Lumi\Shop\Domain\Delivery\DeliveryPrice::cheapestShipped());
    }

    public function testFreeDeliveryHasNothingToReturn(): void
    {
        self::assertSame(0, DeliveryRefund::amount(true, 0, self::CHEAPEST));
    }
}
