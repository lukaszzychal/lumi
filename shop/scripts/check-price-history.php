<?php
// Integration check: saving a new price records it, saving the same price does not, and ending a sale is recorded too.
// Usage: docker compose run --rm -T -v "$PWD/scripts/check-price-history.php":/tmp/c.php wpcli eval-file /tmp/c.php
use Lumi\Shop\Wp\PriceTracking;

$failed = 0;
$check = static function (string $name, bool $ok) use (&$failed): void { echo ($ok ? 'OK   ' : 'FAIL ') . $name . "\n"; $failed += $ok ? 0 : 1; };
$product = wc_get_product(wc_get_product_id_by_sku('LUMI-PASTE'));
$before = count(PriceTracking::history($product)->entries());
$regular = $product->get_regular_price();
try {
    $product->set_sale_price('39');
    $product->save();
    $after = PriceTracking::history(wc_get_product($product->get_id()))->entries();
    $check('a reduction is recorded', count($after) === $before + 1 && end($after)[1] === 3900);
    $product = wc_get_product($product->get_id());
    $product->set_description($product->get_description() . ' ');
    $product->save();
    $check('saving with the same price records nothing', count(PriceTracking::history(wc_get_product($product->get_id()))->entries()) === $before + 1);
    $check('the shop shows the lowest price before the reduction', str_contains(wc_get_product($product->get_id())->get_price_html(), 'Najniższa cena z 30 dni przed obniżką: 45,00'));
} finally {
    $product = wc_get_product($product->get_id());
    $product->set_sale_price('');
    $product->set_regular_price($regular);
    $product->set_description(rtrim($product->get_description()));
    $product->save();
}
$last = PriceTracking::history(wc_get_product($product->get_id()))->entries();
$check('ending the sale is recorded as well', end($last)[1] === 4500);
exit($failed ? 1 : 0);
