<?php

declare(strict_types=1);

namespace Lumi\Shop\Wp;

use Lumi\Shop\Domain\StripeTestMode;

/**
 * Stripe settings come from environment variables (ADR 0004): keys never sit in the database or the admin form,
 * the gateway is always in test mode, and it is switched off when the keys are not test keys.
 */
final class Payments
{
    private const OPTION = 'woocommerce_stripe_settings';

    /**
     * Stripe methods offered at checkout. The gateway mirrors whatever the shared test account has switched on
     * (it also showed Klarna); Przelewy24 is not available on the account yet, so it stays out until it is.
     */
    private const METHODS = ['stripe', 'stripe_blik'];

    public static function register(): void
    {
        add_filter('option_' . self::OPTION, [self::class, 'withEnvironmentKeys']);
        add_filter('pre_update_option_' . self::OPTION, [self::class, 'withoutKeys']);
        add_filter('woocommerce_available_payment_gateways', [self::class, 'onlyInTestMode'], 99);
        add_filter('wc_stripe_intent_metadata', [self::class, 'tagIntent'], 10, 2);
        add_action('admin_notices', [self::class, 'notice']);
    }

    public static function configured(): bool
    {
        return StripeTestMode::allows(self::env('STRIPE_TEST_PUBLISHABLE_KEY'), self::env('STRIPE_TEST_SECRET_KEY'));
    }

    /** @param mixed $settings */
    public static function withEnvironmentKeys($settings): array
    {
        $settings = is_array($settings) ? $settings : [];
        $webhook = self::env('STRIPE_TEST_WEBHOOK_SECRET');
        return array_merge($settings, [
            'testmode' => 'yes',
            'test_publishable_key' => self::configured() ? self::env('STRIPE_TEST_PUBLISHABLE_KEY') : '',
            'test_secret_key' => self::configured() ? self::env('STRIPE_TEST_SECRET_KEY') : '',
            'test_webhook_secret' => StripeTestMode::isWebhookSecret($webhook) ? $webhook : '',
            'publishable_key' => '',
            'secret_key' => '',
            'webhook_secret' => '',
        ]);
    }

    /** Saving the settings form must not copy the keys from the environment into the database. @param mixed $value */
    public static function withoutKeys($value): mixed
    {
        if (is_array($value)) {
            foreach (['test_publishable_key', 'test_secret_key', 'test_webhook_secret', 'publishable_key', 'secret_key', 'webhook_secret'] as $key) {
                $value[$key] = '';
            }
            $value['testmode'] = 'yes';
        }
        return $value;
    }

    /** @param array<string,\WC_Payment_Gateway> $gateways */
    public static function onlyInTestMode(array $gateways): array
    {
        $configured = self::configured();
        return array_filter(
            $gateways,
            static fn (string $id): bool => !str_starts_with($id, 'stripe') || ($configured && in_array($id, self::METHODS, true)),
            ARRAY_FILTER_USE_KEY,
        );
    }

    /**
     * Tags every payment with this installation, so events from other demos sharing the test account can be told apart.
     * @param array<string,mixed> $metadata
     */
    public static function tagIntent(array $metadata, $order): array
    {
        $metadata['app'] = 'lumi-shop';
        $metadata['instance'] = self::env('LUMI_SHOP_INSTANCE') ?: 'local';
        return $metadata;
    }

    public static function notice(): void
    {
        if (self::configured() || !current_user_can('manage_woocommerce')) {
            return;
        }
        echo '<div class="notice notice-warning"><p>' . esc_html__('Płatności Stripe są wyłączone: brak testowych kluczy w zmiennych środowiskowych (plik .env). Sklep nie przyjmie kluczy produkcyjnych.', 'lumi-shop') . '</p></div>';
    }

    private static function env(string $name): string
    {
        $value = getenv($name);
        return is_string($value) ? trim($value) : '';
    }
}
