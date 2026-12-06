<?php
// Reports whether the Stripe test keys from .env are accepted, without printing any key.
// Usage: docker compose run --rm -T -v "$PWD/scripts/check-stripe-config.php":/tmp/c.php wpcli eval-file /tmp/c.php
$prefix = static fn (string $name): string => preg_replace('/^([a-z]+_[a-z]+_).*$/', '$1…', (string) getenv($name)) ?: '(empty)';
WP_CLI::line('publishable: ' . $prefix('STRIPE_TEST_PUBLISHABLE_KEY'));
WP_CLI::line('secret:      ' . $prefix('STRIPE_TEST_SECRET_KEY'));
WP_CLI::line('webhook:     ' . (getenv('STRIPE_TEST_WEBHOOK_SECRET') ? 'set' : 'not set'));
WP_CLI::line('accepted by lumi-shop: ' . (\Lumi\Shop\Wp\Payments::configured() ? 'yes' : 'no'));
$gateways = array_keys(WC()->payment_gateways()->get_available_payment_gateways());
WP_CLI::line('available gateways: ' . (implode(', ', $gateways) ?: '(none)'));
