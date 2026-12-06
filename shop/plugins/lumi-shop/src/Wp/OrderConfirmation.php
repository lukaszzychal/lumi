<?php

declare(strict_types=1);

namespace Lumi\Shop\Wp;

/**
 * Additions to the block order confirmation page. The order is shown only with its key from the URL,
 * the same rule WooCommerce uses, so nobody can read someone else's order by changing the number.
 */
final class OrderConfirmation
{
    public static function register(): void
    {
        add_filter('render_block_woocommerce/order-confirmation-status', [self::class, 'paymentState']);
    }

    public static function order(): ?\WC_Order
    {
        $order = wc_get_order(absint(get_query_var('order-received')));
        $key = isset($_GET['key']) ? wc_clean(wp_unslash((string) $_GET['key'])) : '';
        return $order instanceof \WC_Order && $key !== '' && hash_equals($order->get_order_key(), $key) ? $order : null;
    }

    /** BLIK is confirmed in the bank's app, without a redirect: say whether the money has arrived yet. */
    public static function paymentState(string $html): string
    {
        $order = self::order();
        if ($order === null || $order->get_total() <= 0) {
            return $html;
        }
        $html .= DemoMailbox::forOrder($order);
        $method = $order->get_payment_method_title();
        if ($order->is_paid()) {
            $text = sprintf('Płatność (%s) jest potwierdzona.', $method);
        } elseif ($order->has_status(['pending', 'on-hold'])) {
            $text = sprintf('Płatność (%s) czeka na potwierdzenie. Przy BLIK-u zatwierdź ją w aplikacji banku; ta strona nie musi być otwarta, potwierdzenie przyjdzie mailem.', $method);
        } else {
            return $html;
        }
        return $html . '<p class="lumi-payment-state" role="status">' . esc_html($text) . '</p>';
    }
}
