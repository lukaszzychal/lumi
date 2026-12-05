<?php
// Integration check: paying signals that repeat (webhook, status change) never issue a second card or a second e-mail,
// and a new code can be sent only for an unused card. Argument: order id with a gift card (from tests/e2e/gift-card.mjs).
use Lumi\Shop\Wp\{GiftCards, GiftCardStore};

$orderId = (int) ($args[0] ?? 0);
$store = new GiftCardStore();
$before = count($store->forOrder($orderId));
$recipient = (string) ($store->forOrder($orderId)[0]['recipient_email'] ?? '');
$mails = 0; // only e-mails to the card's recipient; WooCommerce's own order e-mails are not counted
add_filter('pre_wp_mail', static function ($null, array $atts) use (&$mails, $recipient) {
    if (in_array($recipient, (array) $atts['to'], true) || $atts['to'] === $recipient) { $mails++; }
    return true;
}, 10, 2);
GiftCards::issueForOrder($orderId);
do_action('woocommerce_payment_complete', $orderId);
do_action('woocommerce_order_status_completed', $orderId);
$after = $store->forOrder($orderId);
$failed = 0;
$check = static function (string $name, bool $ok) use (&$failed): void { echo ($ok ? 'OK   ' : 'FAIL ') . $name . "\n"; $failed += $ok ? 0 : 1; };
$check("order {$orderId} had a card before the repeated signals", $before === 1);
$check('repeated "paid" signals issue nothing new', count($after) === 1 && $mails === 0);
$card = $after[0];
$check('only the hash and the last four characters are stored', strlen((string) $card['code_hash']) === 64 && strlen((string) $card['last_four']) === 4);
$check('card value is 300 zł', (int) $card['amount'] === 30000 && $store->ledger((int) $card['id'])->available() === 30000);
$oldHash = $card['code_hash'];
GiftCards::resendCodes(wc_get_order($orderId));
$fresh = $store->forOrder($orderId)[0];
$check('a new code replaces the old one for an unused card', $fresh['code_hash'] !== $oldHash && $mails === 1);
exit($failed ? 1 : 0);
