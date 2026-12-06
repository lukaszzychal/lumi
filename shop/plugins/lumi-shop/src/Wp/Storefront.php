<?php

declare(strict_types=1);

namespace Lumi\Shop\Wp;

/** Shop behaviour that is not a setting: guest checkout only (customer accounts come in a later stage) and demo notices. */
final class Storefront
{
    private const DESCRIPTIONS = [
        'sklep' => 'Kosmetyki polecane przy fotelu w Studio Lumi (fikcyjny salon, sklep demonstracyjny): zestawy po wizycie, paczkomaty, płatności testowe.',
        'karta-podarunkowa' => 'Karta podarunkowa na usługi Studio Lumi (fikcyjny salon, wersja demonstracyjna): kod mailem, do wykorzystania przy rezerwacji.',
        'odstapienie' => 'Odstąp od umowy online w sklepie demonstracyjnym Studio Lumi: numer zamówienia, e-mail i potwierdzenie z datą.',
        'regulamin' => 'Przykładowy regulamin sklepu demonstracyjnego Studio Lumi (fikcyjny salon).',
        'dostawa-i-zwroty' => 'Dostawa i zwroty w sklepie demonstracyjnym Studio Lumi: paczkomat, kurier, odbiór w salonie, 14 dni na zwrot.',
    ];

    public static function register(): void
    {
        add_filter('lumi_meta_description', static function (string $text, string $slug): string {
            if (function_exists('is_product') && is_product()) {
                $product = wc_get_product(get_queried_object_id());
                $short = $product ? trim(wp_strip_all_tags($product->get_short_description() ?: $product->get_description())) : '';
                return $short !== '' ? wp_html_excerpt($product->get_name() . ': ' . $short, 155, '…') : $text;
            }
            if (function_exists('is_shop') && is_shop()) {
                return self::DESCRIPTIONS['sklep'];
            }
            return self::DESCRIPTIONS[$slug] ?? $text;
        }, 10, 2);
        add_filter('woocommerce_checkout_registration_enabled', '__return_false');
        add_filter('woocommerce_checkout_registration_required', '__return_false');
        // No marketing or tracking scripts from WooCommerce in the demo.
        add_filter('woocommerce_allow_tracking', '__return_false');
        // No customer accounts in this stage (they come with the client app): WooCommerce would hook an account icon into the header.
        add_filter('hooked_block_types', static fn (array $types): array => array_values(array_diff($types, ['woocommerce/customer-account'])), 20);
        // The salon's dashboard does not need WordPress news, which also calls wordpress.org with the visitor's address.
        add_action('wp_dashboard_setup', static fn () => remove_meta_box('dashboard_primary', 'dashboard', 'side'));
        // Stripe's script is needed only where a payment can happen; elsewhere it is an extra third-party request.
        // WooCommerce 11.3 marks the variation selector as role="list" without list items (axe: aria-required-children).
        add_filter('render_block_woocommerce/add-to-cart-with-options-variation-selector', static fn (string $html): string => preg_replace('/\srole="list"/', '', $html, 1) ?? $html);
        // WooCommerce templates wrap the theme's header and footer parts in another <header>/<footer>; the parts already
        // contain those landmarks (axe: landmark-no-duplicate-banner), so the wrapper becomes a plain <div> as in the theme's own templates.
        add_filter('render_block_core/template-part', [self::class, 'neutralWrapper'], 10, 2);
        // The drawn product pictures describe the drawing, not the product name: the name already stands next to them
        // (axe: image-redundant-alt), and where the picture is the only content of a link it still names it (link-name).
        add_filter('wp_get_attachment_image_attributes', static function (array $attr, \WP_Post $attachment): array {
            $alt = (string) get_post_meta($attachment->ID, '_lumi_pack_alt', true);
            if ($alt !== '') {
                $attr['alt'] = $alt;
            }
            return $attr;
        }, 20, 2);
        // Express buttons (Apple/Google Pay) are off, but the blocks still draw an empty "Express checkout" frame.
        add_filter('render_block_woocommerce/checkout-express-payment-block', '__return_empty_string');
        add_filter('render_block_woocommerce/cart-express-payment-block', '__return_empty_string');
        // The gateway enqueues it late, so it is removed right before scripts are printed.
        $dropStripe = static function (): void {
            if (!is_admin() && !is_cart() && !is_checkout()) {
                // With keys set, the gateway's express and classic scripts pull stripe.js, Link and hCaptcha (and cookies) into product pages.
                foreach (['wc_stripe_express_checkout', 'wc-stripe-upe-classic', 'stripe'] as $handle) {
                    wp_dequeue_script($handle);
                }
            }
        };
        add_action('wp_print_scripts', $dropStripe, 1);
        add_action('wp_print_footer_scripts', $dropStripe, 1);
        add_filter('woocommerce_email_footer_text', static fn (): string => 'Studio Lumi: fikcyjny salon, sklep demonstracyjny. Płatność była testowa, nic nie zostanie wysłane.');
    }

    /** @param array{attrs?:array<string,mixed>} $block */
    public static function neutralWrapper(string $html, array $block): string
    {
        $slug = (string) ($block['attrs']['slug'] ?? '');
        // Without an explicit tagName WordPress uses the area's landmark (header/footer).
        $tag = (string) ($block['attrs']['tagName'] ?? $slug);
        if (!in_array($slug, ['header', 'footer'], true) || !in_array($tag, ['header', 'footer'], true)) {
            return $html;
        }
        $html = preg_replace('/^(\s*)<' . $tag . '\b/', '$1<div', $html, 1) ?? $html;
        return preg_replace('/<\/' . $tag . '>(\s*)$/', '</div>$1', $html, 1) ?? $html;
    }
}
