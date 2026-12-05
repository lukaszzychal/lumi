<?php

declare(strict_types=1);

namespace Lumi\Shop\Wp;

/** Markup of the "after the visit" note (block lumi-shop/after-visit). Server-rendered, no JavaScript. */
final class AfterVisitView
{
    public static function render(): string
    {
        $notes = AfterVisit::notes();
        $requested = isset($_GET['wizyta']) ? sanitize_key(wp_unslash((string) $_GET['wizyta'])) : '';
        $note = AfterVisit::note($requested) ?? $notes[0];
        $products = self::products($note['skus']);
        $sum = array_sum(array_map(static fn (\WC_Product $p): float => (float) wc_get_price_to_display($p), $products));
        $base = strtok((string) get_permalink(wc_get_page_id('shop')), '?');

        ob_start();
        ?>
<div class="lumi-note-wrap">
	<div class="lumi-note-head">
		<h1>To, co poleciliśmy przy fotelu</h1>
		<p class="lumi-note-lead">Wybierz wizytę, reszta jest na kartce.</p>
		<ul class="lumi-note-others" aria-label="Kartki po innych wizytach">
			<?php foreach ($notes as $other) : if ($other['id'] === $note['id']) { continue; } ?>
			<li><a href="<?php echo esc_url(add_query_arg('wizyta', $other['id'], $base)); ?>"><span><?php echo esc_html($other['title']); ?></span></a></li>
			<?php endforeach; ?>
		</ul>
	</div>
	<section class="lumi-note" aria-labelledby="lumi-note-title">
		<form class="lumi-note-ask" method="get" action="<?php echo esc_url($base); ?>">
			<h2 id="lumi-note-title"><label for="lumi-visit">Jestem po</label>
				<select id="lumi-visit" name="wizyta">
					<?php foreach ($notes as $option) : ?>
					<option value="<?php echo esc_attr($option['id']); ?>"<?php selected($option['id'], $note['id']); ?>><?php echo esc_html($option['name']); ?></option>
					<?php endforeach; ?>
				</select>
			</h2>
			<button type="submit" class="lumi-note-show">Pokaż kartkę</button>
		</form>
		<ul class="lumi-note-rows">
			<?php foreach ($products as $product) : ?>
			<li class="lumi-note-row">
				<span class="lumi-note-thumb"><?php echo $product->get_image('woocommerce_thumbnail', ['alt' => '', 'aria-hidden' => 'true']); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
				<div>
					<h3><a href="<?php echo esc_url($product->get_permalink()); ?>"><?php echo esc_html(self::name($product)); ?></a></h3>
					<p class="lumi-note-use"><?php echo esc_html(self::use($product)); ?></p>
				</div>
				<p class="lumi-note-price"><?php echo wp_kses_post(wc_price(wc_get_price_to_display($product))); ?><small><?php echo esc_html(self::size($product)); ?></small></p>
			</li>
			<?php endforeach; ?>
		</ul>
		<p class="lumi-note-sign">Poleca <?php echo esc_html($note['by']); ?></p>
		<form class="lumi-note-total" method="post" action="<?php echo esc_url(add_query_arg('wizyta', $note['id'], $base)); ?>">
			<?php echo AfterVisit::formFields($note['id']); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<p>
				<?php if ($note['set']) : $price = round($sum * (100 - $note['percent']) / 100, 2); ?>
				<s><span class="screen-reader-text">Osobno </span><?php echo wp_kses_post(wc_price($sum)); ?></s>
				<b><?php echo wp_kses_post(wc_price($price)); ?></b>
				<small>zestaw, <?php echo (int) $note['percent']; ?>% taniej niż osobno</small>
				<?php else : ?>
				<b><?php echo wp_kses_post(wc_price($sum)); ?></b><small><?php echo count($products) > 1 ? 'razem' : '&nbsp;'; ?></small>
				<?php endif; ?>
			</p>
			<button type="submit" class="wp-element-button"><?php echo count($products) > 1 ? 'Dodaj zestaw' : 'Dodaj do koszyka'; ?></button>
		</form>
	</section>
</div>
        <?php
        return (string) ob_get_clean();
    }

    /** @param list<string> $skus @return list<\WC_Product> */
    private static function products(array $skus): array
    {
        return array_values(array_filter(array_map(static fn (string $sku) => wc_get_product(wc_get_product_id_by_sku($sku)) ?: null, $skus)));
    }

    private static function parent(\WC_Product $product): \WC_Product
    {
        return $product instanceof \WC_Product_Variation ? (wc_get_product($product->get_parent_id()) ?: $product) : $product;
    }

    private static function name(\WC_Product $product): string
    {
        return self::parent($product)->get_name();
    }

    private static function use(\WC_Product $product): string
    {
        return wp_strip_all_tags((string) self::parent($product)->get_short_description());
    }

    private static function size(\WC_Product $product): string
    {
        if ($product instanceof \WC_Product_Variation) {
            return implode(', ', array_values($product->get_variation_attributes()));
        }
        return (string) $product->get_meta('_lumi_size');
    }
}
