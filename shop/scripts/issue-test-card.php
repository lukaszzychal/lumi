<?php
// Local test helper: issues a gift card without an order and prints "CODE <code>" and "CARD <id>".
// Usage: docker compose run --rm -T -v "$PWD/scripts/issue-test-card.php":/tmp/c.php wpcli eval-file /tmp/c.php [grosze]
use Lumi\Shop\Wp\GiftCardStore;

// The WP-CLI container does not carry WP_ENVIRONMENT_TYPE, so the site address decides.
if (!preg_match('#^https?://(localhost|127\.0\.0\.1)(:\d+)?/?$#', home_url())) {
    WP_CLI::error('Only for local environments.');
}
GiftCardStore::maybeUpgrade();
$amount = (int) ($args[0] ?? 20000);
$store = new GiftCardStore();
$code = $store->issue(0, 900000000 + random_int(1, 99999999), 1, $amount, 'test@example.com', 'Test');
$card = $store->findByCode($code);
echo 'CODE ' . $code->printable() . "\nCARD " . $card['id'] . "\n";
echo 'NONCE ' . wp_create_nonce('wp_rest') . "\n";
