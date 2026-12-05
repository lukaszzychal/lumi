<?php

declare(strict_types=1);

namespace Lumi\Shop\Domain\Recommendation;

/**
 * Finds complete sets in the cart. Each unit counts towards one set only; when sets compete for the same
 * product, the more valuable set (by full price) takes it first, so the customer gets the larger discount.
 */
final class SetDiscount
{
    /**
     * @param list<ProductSet> $sets
     * @param list<CartLine> $lines
     * @return list<AppliedSet>
     */
    public static function apply(array $sets, array $lines): array
    {
        $stock = [];
        $price = [];
        foreach ($lines as $line) {
            if ($line->quantity > 0 && $line->unitPrice > 0) {
                $stock[$line->sku] = ($stock[$line->sku] ?? 0) + $line->quantity;
                $price[$line->sku] = $line->unitPrice;
            }
        }
        $value = static fn (ProductSet $s): int => array_sum(array_map(static fn (string $sku): int => $price[$sku] ?? 0, $s->skus));
        usort($sets, static fn (ProductSet $a, ProductSet $b): int => $value($b) <=> $value($a));

        $applied = [];
        foreach ($sets as $set) {
            $count = min(array_map(static fn (string $sku): int => $stock[$sku] ?? 0, $set->skus));
            if ($count < 1) {
                continue;
            }
            foreach ($set->skus as $sku) {
                $stock[$sku] -= $count;
            }
            $applied[] = new AppliedSet($set, $count, intdiv($value($set) * $set->percent * $count + 50, 100));
        }
        return $applied;
    }

    /** @param list<AppliedSet> $applied */
    public static function total(array $applied): int
    {
        return array_sum(array_map(static fn (AppliedSet $a): int => $a->amount, $applied));
    }
}
