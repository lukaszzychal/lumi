<?php

declare(strict_types=1);

namespace Lumi\Shop\Wp;

use Lumi\Shop\Domain\Recommendation\CartLine;
use Lumi\Shop\Domain\Recommendation\ProductSet;
use Lumi\Shop\Domain\Recommendation\SetDiscount;

/**
 * "After the visit" notes on the shop page (variant A from gate 1) and the set discount in the cart.
 * Works without JavaScript: the visit is chosen with ?wizyta=…, and a whole set is added with a plain form.
 */
final class AfterVisit
{
    private const ACTION = 'lumi_add_set';

    public static function register(): void
    {
        add_action('init', static function (): void {
            register_block_type('lumi-shop/after-visit', [
                'api_version' => 3,
                'title' => 'Polecane po wizycie',
                'category' => 'woocommerce',
                'render_callback' => [AfterVisitView::class, 'render'],
                'supports' => ['html' => false],
            ]);
        });
        add_action('template_redirect', [self::class, 'handleAddSet']);
        add_action('wp_enqueue_scripts', static function (): void {
            if (function_exists('is_shop') && is_shop()) {
                $file = dirname(__DIR__, 2) . '/assets/js/after-visit.js';
                wp_enqueue_script('lumi-after-visit', plugins_url('assets/js/after-visit.js', LUMI_SHOP_FILE), [], (string) (is_file($file) ? md5_file($file) : '1'), ['in_footer' => true, 'strategy' => 'defer']);
            }
        });
        add_action('woocommerce_cart_calculate_fees', [self::class, 'addSetDiscounts']);
    }

    /** @return list<array<string,mixed>> */
    public static function notes(): array
    {
        static $notes = null;
        return $notes ??= require dirname(__DIR__) . '/Catalog/after-visit.php';
    }

    /** @return array<string,mixed>|null */
    public static function note(string $id): ?array
    {
        foreach (self::notes() as $note) {
            if ($note['id'] === $id) {
                return $note;
            }
        }
        return null;
    }

    /** @return list<ProductSet> */
    public static function sets(): array
    {
        $sets = [];
        foreach (self::notes() as $note) {
            if ($note['set']) {
                $sets[] = new ProductSet($note['id'], 'Zestaw ' . mb_strtolower($note['title']), $note['skus'], $note['percent']);
            }
        }
        return $sets;
    }

    /**
     * Cart contents (cart or shipping package) as domain lines, priced after coupons.
     * @param array<string,array<string,mixed>> $contents
     * @return list<CartLine>
     */
    public static function lines(array $contents): array
    {
        $lines = [];
        foreach ($contents as $item) {
            $product = $item['data'] ?? null;
            $quantity = (int) ($item['quantity'] ?? 0);
            if (!$product instanceof \WC_Product || $quantity < 1) {
                continue;
            }
            $unit = (int) round(((float) ($item['line_subtotal'] ?? 0) + (float) ($item['line_subtotal_tax'] ?? 0)) * 100 / $quantity);
            $lines[] = new CartLine((string) $product->get_sku(), $quantity, $unit);
        }
        return $lines;
    }

    /** Set discount in grosze for the given cart contents (also used for the free delivery threshold). @param array<string,array<string,mixed>> $contents */
    public static function discountFor(array $contents): int
    {
        return SetDiscount::total(SetDiscount::apply(self::sets(), self::lines($contents)));
    }

    public static function addSetDiscounts(\WC_Cart $cart): void
    {
        foreach (SetDiscount::apply(self::sets(), self::lines($cart->get_cart())) as $applied) {
            $label = $applied->set->title . ' (−' . $applied->set->percent . '%)' . ($applied->count > 1 ? ' × ' . $applied->count : '');
            $cart->add_fee($label, -$applied->amount / 100, false);
        }
    }

    /** POST from the note: adds every product of the visit's note and goes to the cart. */
    public static function handleAddSet(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !isset($_POST[self::ACTION])) {
            return;
        }
        $note = self::note(sanitize_key(wp_unslash((string) $_POST[self::ACTION])));
        if ($note === null || !wp_verify_nonce((string) ($_POST['_lumi_nonce'] ?? ''), self::ACTION) || !function_exists('WC') || !WC()->cart) {
            wc_add_notice('Nie udało się dodać zestawu. Odśwież stronę i spróbuj ponownie.', 'error');
            return;
        }
        foreach ($note['skus'] as $sku) {
            $product = wc_get_product(wc_get_product_id_by_sku($sku));
            if (!$product || !$product->is_purchasable()) {
                continue;
            }
            if ($product instanceof \WC_Product_Variation) {
                WC()->cart->add_to_cart($product->get_parent_id(), 1, $product->get_id(), $product->get_variation_attributes());
            } else {
                WC()->cart->add_to_cart($product->get_id(), 1);
            }
        }
        wc_add_notice(sprintf('Dodaliśmy do koszyka: %s.', mb_strtolower($note['title'])), 'success');
        wp_safe_redirect(wc_get_cart_url(), 303);
        exit;
    }

    public static function formFields(string $noteId): string
    {
        return sprintf('<input type="hidden" name="%s" value="%s">', self::ACTION, esc_attr($noteId)) . wp_nonce_field(self::ACTION, '_lumi_nonce', false, false);
    }
}
