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
    public function seed(array $args, array $assoc): void
    {
        /** @var list<array<string,mixed>> $catalogue */
        $catalogue = require dirname(__DIR__) . '/Catalog/demo-products.php';
        $count = 0;
        foreach ($catalogue as $item) {
            isset($item['variants']) ? $this->variable($item) : $this->simple($item);
            $count++;
        }
        \WP_CLI::success("Catalogue ready: {$count} products.");
    }

    /** @param array<string,mixed> $item */
    private function simple(array $item): void
    {
        $product = $this->find((string) $item['sku'], \WC_Product_Simple::class);
        $this->describe($product, $item);
        $product->set_regular_price((string) $item['price']);
        $product->update_meta_data('_lumi_size', (string) $item['size']);
        $product->update_meta_data('_lumi_ml', (int) $item['ml']);
        $product->save();
    }

    /** @param array<string,mixed> $item */
    private function variable(array $item): void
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
        $product->update_meta_data('_lumi_after', array_map('strval', (array) $item['after']));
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
