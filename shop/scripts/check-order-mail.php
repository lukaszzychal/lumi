<?php
// Mail check without a payment: creates a paid-looking test order so WooCommerce sends the customer e-mail to Mailpit.
// Usage: docker compose run --rm -T -v "$PWD/scripts/check-order-mail.php":/tmp/c.php wpcli eval-file /tmp/c.php
$order = wc_create_order();
$order->add_product(wc_get_product(wc_get_product_id_by_sku('LUMI-SH-COLOR-500')), 1);
$order->add_product(wc_get_product(wc_get_product_id_by_sku('LUMI-OIL-ENDS')), 1);
$order->set_address([
    'first_name' => 'Anna', 'last_name' => 'Przykładowa', 'email' => 'anna@example.com',
    'address_1' => 'ul. Przykładowa 1', 'postcode' => '00-001', 'city' => 'Warszawa', 'country' => 'PL',
], 'billing');
$order->set_payment_method_title('Test maila (bez płatności)');
$order->calculate_totals();
$order->update_status('processing', 'Mail check');
WP_CLI::success('Test order ' . $order->get_id() . ', total ' . $order->get_total());
