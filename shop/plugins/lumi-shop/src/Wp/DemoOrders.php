<?php

declare(strict_types=1);

namespace Lumi\Shop\Wp;

use Lumi\Shop\Domain\GiftCard\ServicePrice;

/**
 * "Zamówienia sklepu" screen for the salon and the public demo account: the last orders with what was bought, delivery, payment
 * status and withdrawals, without anyone's contact details (anyone can log in as demo). Administrators keep the full
 * WooCommerce orders screen. Also opens the gift card screen to the demo account.
 */
final class DemoOrders
{
    public const SLUG = 'lumi-orders';
    private const ACTION = 'lumi_order_action';
    private const LIMIT = 30;

    public static function register(): void
    {
        add_filter('lumi_demo_admin_pages', static fn (array $pages): array => [...$pages, self::SLUG, 'lumi-gift-cards']);
        add_filter('lumi_demo_admin_actions', static fn (array $actions): array => [...$actions, 'lumi_gift_settle', self::ACTION]);
        add_action('admin_post_' . self::ACTION, [self::class, 'handleAction']);
        // WooCommerce keeps customers out of wp-admin and sends them to "My account"; the salon panel role belongs in wp-admin.
        add_filter('woocommerce_prevent_admin_access', static fn (bool $prevent): bool => $prevent && !current_user_can('lumi_manage_bookings'));
        add_filter('woocommerce_login_redirect', static fn (string $to, $user): string => $user instanceof \WP_User && $user->has_cap('lumi_manage_bookings') ? admin_url('admin.php?page=lumi-panel') : $to, 10, 2);
        add_action('admin_menu', static function (): void {
            add_menu_page('Zamówienia sklepu', 'Zamówienia sklepu', 'lumi_manage_bookings', self::SLUG, [self::class, 'render'], 'dashicons-cart', 56);
        });
    }

    /** "Anna Testowa" -> "Anna T." for everyone except administrators. */
    public static function name(string $first, string $last): string
    {
        if (current_user_can('manage_options')) {
            return trim($first . ' ' . $last);
        }
        return trim($first . ($last !== '' ? ' ' . mb_substr($last, 0, 1) . '.' : ''));
    }

    /** Full name as stored in one field ("Anna Testowa"), masked the same way. */
    public static function fullName(string $name): string
    {
        $parts = preg_split('/\s+/', trim($name), 2) ?: [''];
        return self::name($parts[0], $parts[1] ?? '');
    }

    public static function render(): void
    {
        if (!current_user_can('lumi_manage_bookings')) {
            wp_die('Brak uprawnień.', 403);
        }
        $orders = wc_get_orders(['limit' => self::LIMIT, 'orderby' => 'date', 'order' => 'DESC', 'type' => 'shop_order']);
        echo '<div class="wrap"><h1>Zamówienia sklepu</h1>';
        echo '<p>Ostatnie zamówienia. Po wysyłce oznacz zamówienie jako wysłane (od tej daty liczy się 14 dni na odstąpienie); po odstąpieniu zwróć pieniądze, a Stripe odda je tą samą metodą (tu w trybie testowym). Na koncie demo nie widać danych kontaktowych; dane znikają codziennie o 3:00.</p>';
        self::printFlash();
        if ($orders === []) {
            echo '<p>Nie ma jeszcze zamówień. Złóż testowe w <a href="' . esc_url(home_url('/sklep/')) . '">sklepie</a> (karta 4242 4242 4242 4242).</p></div>';
            return;
        }
        $full = current_user_can('edit_shop_orders');
        echo '<table class="widefat striped lumi-orders"><thead><tr><th scope="col">Nr</th><th scope="col">Data</th><th scope="col">Klientka</th><th scope="col">Produkty</th><th scope="col">Dostawa</th><th scope="col">Kwota</th><th scope="col">Status</th><th scope="col">Działania</th></tr></thead><tbody>';
        foreach ($orders as $order) {
            if (!$order instanceof \WC_Order) {
                continue;
            }
            $items = [];
            foreach ($order->get_items() as $item) {
                $items[] = esc_html($item->get_name()) . ($item->get_quantity() > 1 ? ' × ' . (int) $item->get_quantity() : '');
            }
            $withdrawal = Withdrawals::record($order->get_id());
            $refunded = (int) round((float) $order->get_total_refunded() * 100);
            $status = esc_html(wc_get_order_status_name($order->get_status()));
            if ($withdrawal !== null) {
                $status .= '<br><small>odstąpienie: ' . esc_html(ServicePrice::format((int) $withdrawal['amount'])) . ($refunded > 0 ? ', zwrócono ' . esc_html(ServicePrice::format($refunded)) : ' do zwrotu') . '</small>';
            }
            $actions = [];
            if ($order->has_status('processing')) {
                $actions[] = self::button($order, 'ship', 'Oznacz jako wysłane', 'button');
            }
            if ($withdrawal !== null && $refunded === 0) {
                $actions[] = self::button($order, 'refund', 'Zwróć ' . ServicePrice::format((int) $withdrawal['amount']), 'button button-primary');
            }
            $number = $full ? '<a href="' . esc_url($order->get_edit_order_url()) . '" aria-label="Zamówienie ' . (int) $order->get_id() . ': edytuj w WooCommerce">' . (int) $order->get_id() . '</a>' : (string) (int) $order->get_id();
            printf(
                '<tr><td>%s</td><td>%s</td><td>%s</td><td>%s</td><td>%s</td><td>%s</td><td>%s</td><td>%s</td></tr>',
                $number,
                esc_html($order->get_date_created()?->date_i18n('j.m.Y H:i') ?? ''),
                esc_html(self::name($order->get_billing_first_name(), $order->get_billing_last_name())),
                implode('<br>', $items),
                esc_html($order->get_shipping_method() ?: '—'),
                esc_html(ServicePrice::format((int) round((float) $order->get_total() * 100))),
                $status,
                implode(' ', $actions) ?: '—',
            );
        }
        echo '</tbody></table></div>';
    }

    private static function button(\WC_Order $order, string $do, string $label, string $class): string
    {
        return '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" class="lumi-order-action" style="display:inline-block;margin:0 .25rem .25rem 0">'
            . wp_nonce_field(self::ACTION . $order->get_id(), '_wpnonce', true, false)
            . '<input type="hidden" name="action" value="' . esc_attr(self::ACTION) . '"><input type="hidden" name="order" value="' . (int) $order->get_id() . '"><input type="hidden" name="do" value="' . esc_attr($do) . '">'
            . '<button type="submit" class="' . esc_attr($class) . '">' . esc_html($label) . '</button></form>';
    }

    /** "Mark as shipped" and "refund the withdrawal", for the salon and the demo account; capability and nonce per order. */
    public static function handleAction(): void
    {
        if (!current_user_can('lumi_manage_bookings')) {
            wp_die('Brak uprawnień.', 403);
        }
        $orderId = absint($_POST['order'] ?? 0);
        check_admin_referer(self::ACTION . $orderId);
        $order = wc_get_order($orderId);
        $back = admin_url('admin.php?page=' . self::SLUG);
        if (!$order instanceof \WC_Order) {
            self::flash('error', 'Nie ma takiego zamówienia.');
        } elseif (($_POST['do'] ?? '') === 'ship') {
            self::ship($order);
        } elseif (($_POST['do'] ?? '') === 'refund') {
            self::refund($order);
        }
        wp_safe_redirect($back);
        exit;
    }

    private static function ship(\WC_Order $order): void
    {
        if (!$order->has_status('processing')) {
            self::flash('error', 'To zamówienie nie czeka na wysyłkę.');
            return;
        }
        $order->update_status('completed', 'Wysłane (panel salonu).');
        self::flash('success', sprintf('Zamówienie %d oznaczone jako wysłane. Klientka ma 14 dni na odstąpienie od odbioru.', $order->get_id()));
    }

    /** Refunds what the withdrawal recorded, line by line, through the payment gateway (Stripe test mode). */
    private static function refund(\WC_Order $order): void
    {
        $withdrawal = Withdrawals::record($order->get_id());
        if ($withdrawal === null || (float) $order->get_total_refunded() > 0) {
            self::flash('error', 'Nie ma tu nic do zwrotu.');
            return;
        }
        $lines = [];
        foreach ((array) json_decode((string) $withdrawal['items'], true) as $line) {
            $item = $order->get_item((int) $line['id']);
            if ($item instanceof \WC_Order_Item_Product) {
                $lines[(int) $line['id']] = ['qty' => $item->get_quantity(), 'refund_total' => wc_format_decimal((int) $line['paid'] / 100, 2), 'refund_tax' => []];
            } elseif ($item instanceof \WC_Order_Item_Shipping) {
                // Delivery given back when the whole order was returned (see Withdrawals::deliveryLine).
                $lines[(int) $line['id']] = ['refund_total' => wc_format_decimal((int) $line['paid'] / 100, 2), 'refund_tax' => []];
            }
        }
        $refund = wc_create_refund([
            'order_id' => $order->get_id(),
            'amount' => wc_format_decimal((int) $withdrawal['amount'] / 100, 2),
            'reason' => 'Odstąpienie od umowy',
            'line_items' => $lines,
            'refund_payment' => true,
            'restock_items' => false,
        ]);
        if (is_wp_error($refund)) {
            self::flash('error', 'Zwrot się nie udał: ' . $refund->get_error_message());
            return;
        }
        self::flash('success', sprintf('Zwrócono %s za zamówienie %d. Stripe oddaje pieniądze tą samą metodą płatności (tu w trybie testowym).', ServicePrice::format((int) $withdrawal['amount']), $order->get_id()));
    }

    private static function flash(string $type, string $message): void
    {
        set_transient('lumi_orders_flash_' . get_current_user_id(), ['type' => $type, 'message' => $message], 60);
    }

    private static function printFlash(): void
    {
        $key = 'lumi_orders_flash_' . get_current_user_id();
        $flash = get_transient($key);
        if (is_array($flash)) {
            delete_transient($key);
            printf('<div class="notice notice-%s lumi-flash" role="%s"><p>%s</p></div>', $flash['type'] === 'error' ? 'error' : 'success', $flash['type'] === 'error' ? 'alert' : 'status', esc_html($flash['message']));
        }
    }
}
