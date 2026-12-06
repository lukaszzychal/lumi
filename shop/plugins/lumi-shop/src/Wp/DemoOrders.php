<?php

declare(strict_types=1);

namespace Lumi\Shop\Wp;

use Lumi\Shop\Domain\GiftCard\ServicePrice;

/**
 * Read-only "Zamówienia" screen for the public demo account: the last orders with what was bought, delivery, payment
 * status and withdrawals, without anyone's contact details (anyone can log in as demo). Administrators keep the full
 * WooCommerce orders screen. Also opens the gift card screen to the demo account.
 */
final class DemoOrders
{
    public const SLUG = 'lumi-orders';
    private const LIMIT = 30;

    public static function register(): void
    {
        add_filter('lumi_demo_admin_pages', static fn (array $pages): array => [...$pages, self::SLUG, 'lumi-gift-cards']);
        add_filter('lumi_demo_admin_actions', static fn (array $actions): array => [...$actions, 'lumi_gift_settle']);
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
        echo '<p>Podgląd ostatnich zamówień, tylko do odczytu. Na koncie demo nie widać danych kontaktowych; dane znikają codziennie o 3:00.</p>';
        if ($orders === []) {
            echo '<p>Nie ma jeszcze zamówień. Złóż testowe w <a href="' . esc_url(home_url('/sklep/')) . '">sklepie</a> (karta 4242 4242 4242 4242).</p></div>';
            return;
        }
        echo '<table class="widefat striped"><thead><tr><th scope="col">Nr</th><th scope="col">Data</th><th scope="col">Klientka</th><th scope="col">Produkty</th><th scope="col">Dostawa</th><th scope="col">Kwota</th><th scope="col">Status</th></tr></thead><tbody>';
        foreach ($orders as $order) {
            if (!$order instanceof \WC_Order) {
                continue;
            }
            $items = [];
            foreach ($order->get_items() as $item) {
                $items[] = esc_html($item->get_name()) . ($item->get_quantity() > 1 ? ' × ' . (int) $item->get_quantity() : '');
            }
            $withdrawal = Withdrawals::record($order->get_id());
            $status = esc_html(wc_get_order_status_name($order->get_status()))
                . ($withdrawal !== null ? '<br><small>odstąpienie: ' . esc_html(ServicePrice::format((int) $withdrawal['amount'])) . ' do zwrotu</small>' : '');
            printf(
                '<tr><td>%d</td><td>%s</td><td>%s</td><td>%s</td><td>%s</td><td>%s</td><td>%s</td></tr>',
                $order->get_id(),
                esc_html($order->get_date_created()?->date_i18n('j.m.Y H:i') ?? ''),
                esc_html(self::name($order->get_billing_first_name(), $order->get_billing_last_name())),
                implode('<br>', $items),
                esc_html($order->get_shipping_method() ?: '—'),
                esc_html(ServicePrice::format((int) round((float) $order->get_total() * 100))),
                $status,
            );
        }
        echo '</tbody></table></div>';
    }
}
