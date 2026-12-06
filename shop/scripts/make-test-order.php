<?php
// Local test helper: a paid order for the balayage set (3 products, set discount as a negative fee) for a given e-mail.
// Prints the order id. Usage: wp eval-file make-test-order.php <email>
if (!preg_match('#^https?://(localhost|127\.0\.0\.1)(:\d+)?/?$#', home_url())) {
    fwrite(STDERR, "Only on a local install.\n");
    exit(1);
}
$email = $args[0] ?? 'zwrot@example.com';
$order = wc_create_order();
foreach (['LUMI-SH-COOL', 'LUMI-CO-COLOR', 'LUMI-OIL-ENDS'] as $sku) {
    $product = wc_get_product(wc_get_product_id_by_sku($sku));
    if (!$product) {
        fwrite(STDERR, "Missing product {$sku}\n");
        exit(1);
    }
    $order->add_product($product, 1, ['subtotal' => $product->get_regular_price(), 'total' => $product->get_regular_price()]);
}
$fee = new WC_Order_Item_Fee();
$fee->set_name('Zestaw: po balayage (−10%)');
$fee->set_total('-16.90');
$fee->set_tax_status('none');
$order->add_item($fee);
$order->set_billing_email($email);
$order->set_billing_first_name('Anna');
$order->set_billing_last_name('Testowa');
$order->set_payment_method('stripe');
$order->calculate_totals(false);
$order->set_date_paid(time());
$order->set_status('processing');
$order->save();
echo $order->get_id() . "\n";
