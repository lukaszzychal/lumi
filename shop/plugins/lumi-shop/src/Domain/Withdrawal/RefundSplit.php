<?php

declare(strict_types=1);

namespace Lumi\Shop\Domain\Withdrawal;

/**
 * What each order line was really paid, once order-wide discounts (set discounts, codes recorded as negative fees)
 * are shared in proportion to the line totals. Largest-remainder rounding: the shares add up to the grosz.
 */
final class RefundSplit
{
    /**
     * @param array<int,int> $lineTotals line id => total in grosze
     * @param int $orderDiscount sum of negative fees in grosze (0 or less)
     * @return array<int,int> line id => paid in grosze
     */
    public static function of(array $lineTotals, int $orderDiscount): array
    {
        $sum = array_sum($lineTotals);
        if ($sum <= 0) {
            return array_map(static fn (): int => 0, $lineTotals);
        }
        $paid = max(0, $sum + min(0, $orderDiscount));
        $shares = [];
        $remainders = [];
        foreach ($lineTotals as $id => $total) {
            $exact = $total * $paid / $sum;
            $shares[$id] = (int) floor($exact);
            $remainders[$id] = $exact - $shares[$id];
        }
        arsort($remainders);
        $missing = $paid - array_sum($shares);
        foreach (array_keys($remainders) as $id) {
            if ($missing-- <= 0) {
                break;
            }
            $shares[$id]++;
        }
        return $shares;
    }
}
