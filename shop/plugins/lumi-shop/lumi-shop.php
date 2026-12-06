<?php
/**
 * Plugin Name: Lumi Shop (demo)
 * Description: Studio Lumi shop on WooCommerce (fictional salon, demo). Test-mode payments only.
 * Version: 0.1.0
 * Requires PHP: 8.4
 * Requires at least: 7.0
 * Requires Plugins: woocommerce, lumi-booking
 * Text Domain: lumi-shop
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

require_once __DIR__ . '/vendor/autoload.php';

const LUMI_SHOP_FILE = __FILE__;

register_activation_hook(__FILE__, [\Lumi\Shop\Wp\GiftCardStore::class, 'install']);
add_action('plugins_loaded', [\Lumi\Shop\Wp\GiftCardStore::class, 'maybeUpgrade']);

\Lumi\Shop\Wp\Payments::register();
\Lumi\Shop\Wp\Delivery::register();
\Lumi\Shop\Wp\ParcelPoints::register();
\Lumi\Shop\Wp\AfterVisit::register();
\Lumi\Shop\Wp\OrderConfirmation::register();
\Lumi\Shop\Wp\GiftCards::register();
\Lumi\Shop\Wp\GiftCardBooking::register();
\Lumi\Shop\Wp\GiftCardSettlement::register();
\Lumi\Shop\Wp\PriceTracking::register();
\Lumi\Shop\Wp\Withdrawals::register();
\Lumi\Shop\Wp\DemoOrders::register();
\Lumi\Shop\Wp\TestModeCopy::register();
\Lumi\Shop\Wp\Security::register();
\Lumi\Shop\Wp\Storefront::register();
if (defined('WP_CLI') && WP_CLI) {
    \WP_CLI::add_command('lumi-shop', \Lumi\Shop\Wp\Cli::class);
}
