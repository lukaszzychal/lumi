<?php

declare(strict_types=1);

namespace Lumi\Shop\Domain\Delivery;

/**
 * Delivery prices in grosze (1/100 zł). Single source for the shipping rates, the cart hint and the tests.
 * Free delivery is measured on the goods after discounts, without the delivery itself.
 */
final class DeliveryPrice
{
    public const FREE_FROM = 19900;

    private const REGULAR = [
        'lumi_parcel_locker' => 1399,
        'flat_rate' => 1699,
        'local_pickup' => 0,
    ];

    public static function for(DeliveryMethod $method, int $goodsTotal): int
    {
        self::assertAmount($goodsTotal);
        return $goodsTotal >= self::FREE_FROM ? 0 : self::REGULAR[$method->value];
    }

    /** The cheapest standard delivery the shop ships with (pick-up at the salon is not a delivery). */
    public static function cheapestShipped(): int
    {
        return min(array_filter(self::REGULAR));
    }

    public static function missingForFree(int $goodsTotal): int
    {
        self::assertAmount($goodsTotal);
        return max(0, self::FREE_FROM - $goodsTotal);
    }

    private static function assertAmount(int $goodsTotal): void
    {
        if ($goodsTotal < 0) {
            throw new \InvalidArgumentException('Goods total cannot be negative.');
        }
    }
}
