<?php

declare(strict_types=1);

namespace Lumi\Shop\Wp;

/** WP-CLI: `wp lumi-shop seed` creates or updates the demo catalogue (idempotent, keyed by SKU). */
final class Cli
{
    /**
     * @param list<string> $args
     * @param array<string,string> $assoc
     */
    public const STYLES = ['flat', 'sketch', 'lowpoly'];

    /** Polish names of the drawn pack shapes, for the image description. */
    private const SHAPES = ['pump' => 'butelka z pompką', 'tube' => 'tubka', 'jar' => 'słoik', 'drop' => 'buteleczka z zakraplaczem', 'spray' => 'butelka z atomizerem', 'card' => 'karta podarunkowa z kokardą'];

    /**
     * ## OPTIONS
     *
     * [--style=<style>]
     * : Illustration style of the product images (flat, sketch, lowpoly). Default: the last used one, else sketch.
     */
    public function seed(array $args, array $assoc): void
    {
        $style = $assoc['style'] ?? (string) get_option('lumi_shop_pack_style', 'sketch');
        if (!in_array($style, self::STYLES, true)) {
            \WP_CLI::error('Unknown style. Use: ' . implode(', ', self::STYLES));
        }
        update_option('lumi_shop_pack_style', $style, false);

        /** @var list<array<string,mixed>> $catalogue */
        $catalogue = require dirname(__DIR__) . '/Catalog/demo-products.php';
        $count = 0;
        foreach ($catalogue as $item) {
            $id = isset($item['variants']) ? $this->variable($item) : $this->simple($item);
            $this->attachImage($id, (string) $item['sku'], (string) $item['name'], $style, (string) $item['shape'], explode('|', (string) $item['label'])[0]);
            $count++;
        }
        $this->giftCard($style);
        $this->promotionAndCoupon();
        $this->page('odstapienie', 'Odstąp od umowy', '<!-- wp:lumi-shop/withdrawal /-->');
        $this->legalPages();
        \WP_CLI::success("Catalogue ready: {$count} products and the gift card, images: {$style}.");
    }

    /**
     * Demo promotion with a believable price history (the shampoo 250 ml: 49 zł, a short 45 zł offer 20 days ago,
     * 15% off for the last 3 days), so the Omnibus line has something real to show, and a demo discount code.
     */
    private function promotionAndCoupon(): void
    {
        $variation = wc_get_product(wc_get_product_id_by_sku('LUMI-SH-COLOR-250'));
        if ($variation instanceof \WC_Product_Variation) {
            $variation->set_sale_price('41.65');
            $variation->save();
            $day = DAY_IN_SECONDS;
            $now = time();
            update_post_meta($variation->get_id(), PriceTracking::META, [[$now - 90 * $day, 4900], [$now - 20 * $day, 4500], [$now - 15 * $day, 4900], [$now - 3 * $day, 4165]]);
            \WC_Product_Variable::sync($variation->get_parent_id());
        }
        $id = wc_get_coupon_id_by_code('WITAJ10');
        $coupon = new \WC_Coupon($id ?: 0);
        $coupon->set_code('WITAJ10');
        $coupon->set_description('Demo: 10% na zakupy od 100 zł, raz na adres e-mail.');
        $coupon->set_discount_type('percent');
        $coupon->set_amount('10');
        $coupon->set_minimum_amount('100');
        $coupon->set_usage_limit_per_user(1);
        $coupon->set_individual_use(false);
        $coupon->set_exclude_sale_items(false);
        $coupon->set_product_ids([]);
        $coupon->set_excluded_product_ids(array_filter([wc_get_product_id_by_sku(GiftCards::SKU)]));
        $coupon->save();
    }

    private function page(string $slug, string $title, string $content): int
    {
        $page = get_page_by_path($slug);
        return (int) wp_insert_post(['ID' => $page?->ID ?? 0, 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => $slug, 'post_title' => $title, 'post_content' => $content]);
    }

    /**
     * Sample terms and delivery/returns pages (Catalog/legal-pages.php), wired into WooCommerce so the checkout links
     * the terms. WooCommerce's English sample returns page is replaced. The privacy page from the bookings demo gets a
     * section about the shop.
     */
    private function legalPages(): void
    {
        /** @var array<string, array{title:string, paragraphs:list<string>}> $pages */
        $pages = require dirname(__DIR__) . '/Catalog/legal-pages.php';
        $ids = [];
        foreach ($pages as $slug => $page) {
            $ids[$slug] = $this->page($slug, $page['title'], self::blocks($page['paragraphs']));
        }
        $old = get_page_by_path('zwroty');
        if ($old !== null && $old->ID !== $ids['dostawa-i-zwroty']) {
            wp_delete_post($old->ID, true);
        }
        update_option('woocommerce_terms_page_id', $ids['regulamin']);
        update_option('woocommerce_refund_returns_page_id', $ids['dostawa-i-zwroty']);

        $privacy = get_page_by_path('polityka-prywatnosci');
        if ($privacy !== null && !str_contains($privacy->post_content, 'lumi-shop-privacy')) {
            $section = self::blocks([
                '## Sklep',
                'Zamówienie zapisuje imię, nazwisko, adres e-mail, telefon i adres dostawy albo wybrany paczkomat. Płatność obsługuje Stripe w trybie testowym: dane karty trafiają tylko do Stripe, sklep ich nie widzi. Skrypt Stripe ładuje się wyłącznie w koszyku i przy zamówieniu.',
                'Listę paczkomatów pobiera serwer sklepu, więc przeglądarka nie łączy się z serwisami przewoźnika. Na publicznym demo zamówienia, karty podarunkowe i odstąpienia znikają codziennie o 3:00.',
            ], 'lumi-shop-privacy');
            wp_update_post(['ID' => $privacy->ID, 'post_content' => $privacy->post_content . "\n\n" . $section]);
        }
    }

    /** Block markup from plain paragraphs ("## " starts a heading), optionally wrapped in a group with a class. @param list<string> $paragraphs */
    private static function blocks(array $paragraphs, string $className = ''): string
    {
        $html = '';
        foreach ($paragraphs as $text) {
            $html .= str_starts_with($text, '## ')
                ? "<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">" . esc_html(substr($text, 3)) . "</h2>\n<!-- /wp:heading -->\n\n"
                : "<!-- wp:paragraph -->\n<p>" . esc_html($text) . "</p>\n<!-- /wp:paragraph -->\n\n";
        }
        return $className === ''
            ? $html
            : '<!-- wp:group {"className":"' . $className . '"} -->' . "\n" . '<div class="wp-block-group ' . $className . '">' . $html . "</div>\n<!-- /wp:group -->";
    }

    /** Gift card for services: virtual, one variation per value, bought only through its own page. */
    private function giftCard(string $style): void
    {
        $product = $this->find(GiftCards::SKU, \WC_Product_Variable::class);
        $product->set_name('Karta na usługi');
        $product->set_status('publish');
        // Shown in the shop grid as the last tile; its link and button lead to the form (GiftCards::toForm).
        $product->set_catalog_visibility('catalog');
        $product->set_menu_order(1000);
        $product->set_short_description('Karta podarunkowa na dowolne usługi Studio Lumi. Kod przychodzi mailem po płatności.');
        $product->set_tax_status('none');
        $product->set_virtual(true);
        $product->set_sold_individually(false);
        $values = array_map(static fn (int $v): string => $v . ' zł', GiftCards::VALUES);
        $attribute = new \WC_Product_Attribute();
        $attribute->set_name('Wartość');
        $attribute->set_options($values);
        $attribute->set_visible(true);
        $attribute->set_variation(true);
        $product->set_attributes([$attribute]);
        $parentId = $product->save();
        foreach (GiftCards::VALUES as $value) {
            $variation = $this->find(GiftCards::SKU . '-' . $value, \WC_Product_Variation::class);
            $variation->set_parent_id($parentId);
            $variation->set_attributes(['wartosc' => $value . ' zł']);
            $variation->set_regular_price((string) $value);
            $variation->set_virtual(true);
            $variation->set_status('publish');
            $variation->save();
        }
        \WC_Product_Variable::sync($parentId);
        $this->attachImage($parentId, GiftCards::SKU, 'Karta na usługi', $style, 'card', 'Karta');
        $page = get_page_by_path('karta-podarunkowa');
        $content = '<!-- wp:lumi-shop/gift-card /-->';
        wp_insert_post(['ID' => $page?->ID ?? 0, 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'karta-podarunkowa', 'post_title' => 'Karta podarunkowa', 'post_content' => $content]);
    }

    /** Product image drawn in code (assets/products/<style>/<sku>.webp); re-imported only when the style changes. */
    private function attachImage(int $productId, string $sku, string $name, string $style, string $shape, string $label): void
    {
        $alt = sprintf('Ilustracja: %s z etykietą „%s”', self::SHAPES[$shape] ?? 'opakowanie', $label);
        $file = dirname(__DIR__, 2) . "/assets/products/{$style}/{$sku}.webp";
        $product = wc_get_product($productId);
        if (!$product || !is_file($file)) {
            return;
        }
        $current = (int) $product->get_image_id();
        if ($current && get_post_meta($current, '_lumi_pack', true) === "{$style}/{$sku}") {
            update_post_meta($current, '_wp_attachment_image_alt', $alt);
            update_post_meta($current, '_lumi_pack_alt', $alt);
            return;
        }
        require_once ABSPATH . 'wp-admin/includes/media.php';
        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/image.php';
        $tmp = wp_tempnam($sku . '.webp');
        copy($file, $tmp);
        $attachment = media_handle_sideload(['name' => strtolower($sku) . '.webp', 'tmp_name' => $tmp], $productId, $name);
        if (is_wp_error($attachment)) {
            \WP_CLI::warning("{$sku}: " . $attachment->get_error_message());
            return;
        }
        update_post_meta($attachment, '_lumi_pack', "{$style}/{$sku}");
        update_post_meta($attachment, '_wp_attachment_image_alt', $alt);
        update_post_meta($attachment, '_lumi_pack_alt', $alt);
        $product->set_image_id($attachment);
        $product->save();
        if ($current && get_post_meta($current, '_lumi_pack', true) !== '') {
            wp_delete_attachment($current, true);
        }
    }

    /** @param array<string,mixed> $item */
    private function simple(array $item): int
    {
        $product = $this->find((string) $item['sku'], \WC_Product_Simple::class);
        $this->describe($product, $item);
        $product->set_regular_price((string) $item['price']);
        $product->update_meta_data('_lumi_size', (string) $item['size']);
        $product->update_meta_data('_lumi_ml', (int) $item['ml']);
        return $product->save();
    }

    /** @param array<string,mixed> $item */
    private function variable(array $item): int
    {
        $product = $this->find((string) $item['sku'], \WC_Product_Variable::class);
        $this->describe($product, $item);
        $sizes = array_map(static fn (array $v): string => (string) $v['size'], $item['variants']);
        $attribute = new \WC_Product_Attribute();
        $attribute->set_name('Pojemność');
        $attribute->set_options($sizes);
        $attribute->set_visible(true);
        $attribute->set_variation(true);
        $product->set_attributes([$attribute]);
        $product->set_default_attributes(['pojemnosc' => $sizes[0]]);
        $parentId = $product->save();

        foreach ($item['variants'] as $variant) {
            $variation = $this->find((string) $variant['sku'], \WC_Product_Variation::class);
            $variation->set_parent_id($parentId);
            $variation->set_attributes(['pojemnosc' => (string) $variant['size']]);
            $variation->set_regular_price((string) $variant['price']);
            $variation->set_status('publish');
            $variation->update_meta_data('_lumi_ml', (int) $variant['ml']);
            $variation->save();
        }
        \WC_Product_Variable::sync($parentId);
        return $parentId;
    }

    /** @param array<string,mixed> $item */
    private function describe(\WC_Product $product, array $item): void
    {
        $product->set_name((string) $item['name']);
        $product->set_status('publish');
        $product->set_catalog_visibility('visible');
        $product->set_short_description((string) $item['use']);
        $product->set_description('<p>' . esc_html((string) $item['use']) . '</p><h2>Skład (INCI)</h2><p>' . esc_html((string) $item['inci']) . '</p>');
        $product->set_tax_status('none');
        $product->set_manage_stock(false);
        $product->set_stock_status('instock');
        $product->update_meta_data('_lumi_pack', ['shape' => (string) $item['shape'], 'tone' => (string) $item['tone']]);
    }

    /**
     * @template T of \WC_Product
     * @param class-string<T> $class
     * @return T
     */
    private function find(string $sku, string $class): \WC_Product
    {
        $id = wc_get_product_id_by_sku($sku);
        $product = $id ? wc_get_product($id) : null;
        if (!$product instanceof $class) {
            $product = new $class();
            $product->set_sku($sku);
        }
        return $product;
    }
}
