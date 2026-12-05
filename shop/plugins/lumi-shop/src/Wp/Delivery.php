<?php

declare(strict_types=1);

namespace Lumi\Shop\Wp;

use Automattic\WooCommerce\StoreApi\Exceptions\RouteException;
use Automattic\WooCommerce\StoreApi\Schemas\V1\CheckoutSchema;
use Lumi\Shop\Domain\Delivery\DeliveryMethod;
use Lumi\Shop\Domain\Delivery\DeliveryPrice;
use Lumi\Shop\Domain\Delivery\ParcelPoint;

/**
 * Delivery in the shop: prices from the domain module for every method, the parcel locker method,
 * and the locker chosen at checkout (Store API extension data, checked on the server, kept in the order).
 */
final class Delivery
{
    public const EXT = 'lumi-shop';
    private const META = '_lumi_parcel_point';

    public static function register(): void
    {
        add_filter('woocommerce_shipping_methods', static function (array $methods): array {
            $methods[DeliveryMethod::ParcelLocker->value] = ParcelLockerMethod::class;
            return $methods;
        });
        add_filter('woocommerce_package_rates', [self::class, 'applyPrices'], 20, 2);
        add_action('woocommerce_blocks_loaded', [self::class, 'extendCheckout']);
        add_action('woocommerce_store_api_checkout_update_order_from_request', [self::class, 'takeParcelPoint'], 10, 2);
        add_action('wp_enqueue_scripts', [self::class, 'enqueue']);

        // Show the locker wherever the order is shown.
        add_action('woocommerce_admin_order_data_after_shipping_address', static fn ($order) => self::printPoint($order, true));
        add_action('woocommerce_order_details_after_customer_details', static fn ($order) => self::printPoint($order, false));
        // The block order confirmation page does not run the classic hook above.
        add_filter('render_block_woocommerce/order-confirmation-shipping-address', [self::class, 'appendToConfirmation']);
        add_action('woocommerce_email_after_order_table', static fn ($order, $sentToAdmin, $plain) => self::printPoint($order, false, (bool) $plain), 10, 3);
    }

    /** Goods value after coupons and set discounts, in grosze; delivery itself is not counted. @param array<string,mixed> $package */
    public static function goodsTotal(array $package): int
    {
        $total = 0.0;
        $contents = (array) ($package['contents'] ?? []);
        foreach ($contents as $line) {
            $total += (float) ($line['line_total'] ?? 0) + (float) ($line['line_tax'] ?? 0);
        }
        return max(0, (int) round($total * 100) - AfterVisit::discountFor($contents));
    }

    /**
     * @param array<string,\WC_Shipping_Rate> $rates
     * @param array<string,mixed> $package
     * @return array<string,\WC_Shipping_Rate>
     */
    public static function applyPrices(array $rates, array $package): array
    {
        $goods = self::goodsTotal($package);
        foreach ($rates as $rate) {
            $method = DeliveryMethod::tryFrom($rate->get_method_id());
            if ($method !== null) {
                $rate->set_cost((string) (DeliveryPrice::for($method, $goods) / 100));
                $rate->set_taxes([]);
            }
        }
        return $rates;
    }

    public static function extendCheckout(): void
    {
        if (!function_exists('woocommerce_store_api_register_endpoint_data')) {
            return;
        }
        woocommerce_store_api_register_endpoint_data([
            'endpoint' => CheckoutSchema::IDENTIFIER,
            'namespace' => self::EXT,
            'schema_callback' => static fn (): array => [
                'parcel_point' => [
                    'description' => 'Code of the chosen parcel locker.',
                    'type' => ['string', 'null'],
                    'context' => ['view', 'edit'],
                    'readonly' => false,
                    'optional' => true,
                ],
            ],
        ]);
    }

    /** Runs before payment: an order for locker delivery needs an existing, operating locker. */
    public static function takeParcelPoint(\WC_Order $order, \WP_REST_Request $request): void
    {
        $order->delete_meta_data(self::META);
        if (!self::wantsParcelLocker($order)) {
            return;
        }
        $code = (string) ($request['extensions'][self::EXT]['parcel_point'] ?? '');
        if ($code === '') {
            throw new RouteException('lumi_parcel_point_missing', 'Wybierz paczkomat, do którego mamy wysłać paczkę.', 400);
        }
        $point = ParcelPoints::find($code);
        if ($point === null) {
            throw new RouteException('lumi_parcel_point_invalid', 'Nie znaleźliśmy działającego paczkomatu o tym numerze. Wyszukaj go jeszcze raz.', 400);
        }
        $order->update_meta_data(self::META, $point->toArray());
    }

    private static function wantsParcelLocker(\WC_Order $order): bool
    {
        foreach ($order->get_shipping_methods() as $item) {
            if ($item->get_method_id() === DeliveryMethod::ParcelLocker->value) {
                return true;
            }
        }
        // The order's shipping lines may not be written yet: fall back to the session's choice.
        $chosen = function_exists('WC') && WC()->session ? (array) WC()->session->get('chosen_shipping_methods', []) : [];
        foreach ($chosen as $rateId) {
            if (str_starts_with((string) $rateId, DeliveryMethod::ParcelLocker->value . ':')) {
                return true;
            }
        }
        return false;
    }

    public static function enqueue(): void
    {
        if (!function_exists('is_checkout') || !(is_checkout() || is_cart()) || is_wc_endpoint_url('order-received')) {
            return;
        }
        $file = dirname(__DIR__, 2) . '/assets/js/parcel-point.js';
        wp_enqueue_script(
            'lumi-parcel-point',
            plugins_url('assets/js/parcel-point.js', LUMI_SHOP_FILE),
            ['wp-element', 'wp-plugins', 'wp-data', 'wc-blocks-checkout', 'wc-blocks-data-store'],
            (string) (is_file($file) ? md5_file($file) : '1'),
            true,
        );
        wp_add_inline_script('lumi-parcel-point', 'window.lumiParcel = ' . wp_json_encode([
            'endpoint' => esc_url_raw(rest_url('lumi-shop/v1/points')),
            'method' => DeliveryMethod::ParcelLocker->value,
            'namespace' => self::EXT,
            'freeFrom' => DeliveryPrice::FREE_FROM,
        ]) . ';', 'before');
    }

    /** Same access rule as WooCommerce's confirmation page: the order id from the URL must come with its order key. */
    public static function appendToConfirmation(string $html): string
    {
        $order = wc_get_order(absint(get_query_var('order-received')));
        $key = isset($_GET['key']) ? wc_clean(wp_unslash((string) $_GET['key'])) : '';
        if (!$order instanceof \WC_Order || $key === '' || !hash_equals($order->get_order_key(), $key)) {
            return $html;
        }
        ob_start();
        self::printPoint($order, false);
        return $html . (string) ob_get_clean();
    }

    private static function printPoint($order, bool $admin, bool $plain = false): void
    {
        if (!$order instanceof \WC_Order) {
            return;
        }
        $data = $order->get_meta(self::META);
        if (!is_array($data) || empty($data['code'])) {
            return;
        }
        $point = ParcelPoint::fromArray($data);
        if ($plain) {
            echo "\nPaczkomat: {$point->code}, {$point->address}\n";
            return;
        }
        $tag = $admin ? 'p' : 'section';
        printf(
            '<%1$s class="lumi-parcel-point"><strong>Paczkomat:</strong> %2$s<br>%3$s%4$s</%1$s>',
            $tag,
            esc_html($point->code),
            esc_html($point->address),
            $point->hint !== '' ? '<br>' . esc_html($point->hint) : '',
        );
    }
}
