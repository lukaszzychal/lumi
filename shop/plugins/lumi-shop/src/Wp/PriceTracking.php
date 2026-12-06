<?php

declare(strict_types=1);

namespace Lumi\Shop\Wp;

use Lumi\Shop\Domain\GiftCard\ServicePrice;
use Lumi\Shop\Domain\Pricing\PriceHistory;
use Lumi\Shop\Domain\Pricing\UnitPrice;

/**
 * Omnibus price information: every price change of a product or variation is recorded (also scheduled sales, which
 * WooCommerce applies by saving the product), and a reduced price shows the lowest price of the 30 days before the
 * reduction started.
 */
final class PriceTracking
{
    public const META = '_lumi_price_history';
    private const KEEP_DAYS = 400; // long enough for a promotion of a year plus its 30-day window

    public static function register(): void
    {
        add_action('woocommerce_after_product_object_save', [self::class, 'record']);
        add_filter('woocommerce_get_price_html', [self::class, 'withUnitPrice'], 15, 2);
        add_filter('woocommerce_get_price_html', [self::class, 'withLowestPrice'], 20, 2);
    }

    /** "15,80 zł / 100 ml" under the price; a range for a variable product (e.g. in the shop grid). */
    public static function withUnitPrice(string $html, \WC_Product $product): string
    {
        if ($html === '') {
            return $html;
        }
        $products = $product instanceof \WC_Product_Variable ? array_filter(array_map('wc_get_product', $product->get_visible_children())) : [$product];
        $units = [];
        foreach ($products as $item) {
            $ml = (int) $item->get_meta('_lumi_ml');
            $unit = $item->get_price() === '' ? null : UnitPrice::per100Ml((int) round((float) $item->get_price() * 100), $ml);
            if ($unit !== null) {
                $units[] = $unit;
            }
        }
        if ($units === []) {
            return $html;
        }
        $text = min($units) === max($units) ? ServicePrice::format(min($units)) : ServicePrice::format(min($units)) . '–' . ServicePrice::format(max($units));
        return $html . '<span class="lumi-unit-price">' . esc_html($text) . ' / 100 ml</span>';
    }

    public static function history(\WC_Product $product): PriceHistory
    {
        $stored = get_post_meta($product->get_id(), self::META, true);
        return PriceHistory::fromArray(is_array($stored) ? $stored : []);
    }

    public static function record(\WC_Product $product): void
    {
        if ($product->is_type('variable') || $product->get_id() === 0 || $product->get_price() === '') {
            return; // a variable product's price lives in its variations
        }
        $price = (int) round((float) $product->get_price() * 100);
        try {
            $history = self::history($product)->with(time(), $price)->trimmed(time(), self::KEEP_DAYS);
        } catch (\InvalidArgumentException) {
            return; // clock went back: keep the stored history as it is
        }
        update_post_meta($product->get_id(), self::META, $history->entries());
    }

    public static function withLowestPrice(string $html, \WC_Product $product): string
    {
        if (!$product->is_on_sale() || $html === '') {
            return $html;
        }
        if ($product instanceof \WC_Product_Variable) {
            // A price range (e.g. in the shop grid): one line per reduced variation, named by its options.
            $lines = '';
            foreach ($product->get_children() as $childId) {
                $child = wc_get_product($childId);
                if ($child instanceof \WC_Product_Variation && $child->is_on_sale()) {
                    $lines .= '<span class="lumi-omnibus">' . esc_html(implode(', ', array_values($child->get_variation_attributes()))) . ': najniższa cena z 30 dni przed obniżką ' . esc_html(ServicePrice::format(self::lowest($child))) . '</span>';
                }
            }
            return $html . $lines;
        }
        return $html . '<span class="lumi-omnibus">Najniższa cena z 30 dni przed obniżką: ' . esc_html(ServicePrice::format(self::lowest($product))) . '</span>';
    }

    /** Without a recorded history (e.g. a product imported with a sale), the regular price is the honest reference. */
    private static function lowest(\WC_Product $product): int
    {
        return self::history($product)->lowestBeforeReduction() ?? (int) round((float) $product->get_regular_price() * 100);
    }
}
