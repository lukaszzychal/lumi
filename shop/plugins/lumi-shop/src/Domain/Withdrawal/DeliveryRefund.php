<?php

declare(strict_types=1);

namespace Lumi\Shop\Domain\Withdrawal;

/**
 * Delivery cost given back on withdrawal: only when the customer withdraws from the whole contract, and not more than
 * the cheapest standard delivery the shop offered (a pricier choice is the customer's own). Amounts in grosze.
 */
final class DeliveryRefund
{
    public static function amount(bool $wholeOrder, int $paidDelivery, int $cheapestStandard): int
    {
        return $wholeOrder ? max(0, min($paidDelivery, $cheapestStandard)) : 0;
    }
}
