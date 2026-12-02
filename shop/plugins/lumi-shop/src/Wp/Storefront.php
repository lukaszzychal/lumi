<?php

declare(strict_types=1);

namespace Lumi\Shop\Wp;

/** Shop behaviour that is not a setting: guest checkout only (customer accounts come in a later stage) and demo notices. */
final class Storefront
{
    public static function register(): void
    {
        add_filter('woocommerce_checkout_registration_enabled', '__return_false');
        add_filter('woocommerce_checkout_registration_required', '__return_false');
        // No marketing or tracking scripts from WooCommerce in the demo.
        add_filter('woocommerce_allow_tracking', '__return_false');
        // Stripe's script is needed only where a payment can happen; elsewhere it is an extra third-party request.
        // WooCommerce 11.3 marks the variation selector as role="list" without list items (axe: aria-required-children).
        add_filter('render_block_woocommerce/add-to-cart-with-options-variation-selector', static fn (string $html): string => preg_replace('/\srole="list"/', '', $html, 1) ?? $html);
        // The gateway enqueues it late, so it is removed right before scripts are printed.
        $dropStripe = static function (): void {
            if (!is_admin() && !is_cart() && !is_checkout()) {
                wp_dequeue_script('stripe');
            }
        };
        add_action('wp_print_scripts', $dropStripe, 1);
        add_action('wp_print_footer_scripts', $dropStripe, 1);
        add_filter('woocommerce_email_footer_text', static fn (): string => 'Studio Lumi: fikcyjny salon, sklep demonstracyjny. Płatność była testowa, nic nie zostanie wysłane.');
    }
}
