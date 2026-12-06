<?php

declare(strict_types=1);

namespace Lumi\Shop\Wp;

/**
 * Markup of the "after the visit" note (block lumi-shop/after-visit). Every visit's sheet is rendered on the server
 * and only the chosen one is visible: with JavaScript the choice switches the sheet in place (content change, not a
 * change of context, WCAG 3.2.2); without it the "Pokaż kartkę" button reloads the page with ?wizyta=.
 */
final class AfterVisitView
{
    public static function render(): string
    {
        $notes = AfterVisit::notes();
        $requested = isset($_GET['wizyta']) ? sanitize_key(wp_unslash((string) $_GET['wizyta'])) : '';
        $current = AfterVisit::note($requested) ?? $notes[0];
        $base = strtok((string) get_permalink(wc_get_page_id('shop')), '?');

        ob_start();
        ?>
<div class="lumi-note-wrap" data-lumi-notes>
	<div class="lumi-note-head">
		<h1>To, co poleciliśmy przy fotelu</h1>
		<p class="lumi-note-lead">Wybierz wizytę, reszta jest na kartce.</p>
		<ul class="lumi-note-others" aria-label="Kartki po wizytach">
			<?php foreach ($notes as $note) : ?>
			<li><a href="<?php echo esc_url(add_query_arg('wizyta', $note['id'], $base)); ?>" data-note="<?php echo esc_attr($note['id']); ?>"<?php echo $note['id'] === $current['id'] ? ' aria-current="true"' : ''; ?>><span><?php echo esc_html($note['title']); ?></span></a></li>
			<?php endforeach; ?>
		</ul>
	</div>
	<section class="lumi-note" aria-labelledby="lumi-note-title">
		<form class="lumi-note-ask" method="get" action="<?php echo esc_url($base); ?>">
			<h2 id="lumi-note-title"><label for="lumi-visit">Jestem po</label>
				<select id="lumi-visit" name="wizyta">
					<?php foreach ($notes as $option) : ?>
					<option value="<?php echo esc_attr($option['id']); ?>"<?php selected($option['id'], $current['id']); ?>><?php echo esc_html($option['name']); ?></option>
					<?php endforeach; ?>
				</select>
			</h2>
			<button type="submit" class="lumi-note-show">Pokaż kartkę</button>
		</form>
		<p class="screen-reader-text" role="status" data-lumi-note-status></p>
		<?php foreach ($notes as $note) : echo self::sheet($note, $base, $note['id'] !== $current['id']); endforeach; // phpcs:ignore WordPress.Security.EscapeOutput ?>
	</section>
</div>
        <?php
        return (string) ob_get_clean();
    }

    /** @param array<string,mixed> $note */
    private static function sheet(array $note, string $base, bool $hidden): string
    {
        $products = self::products($note['skus']);
        $sum = array_sum(array_map(static fn (\WC_Product $p): float => (float) wc_get_price_to_display($p), $products));
        ob_start();
        ?>
		<div class="lumi-note-sheet" data-note="<?php echo esc_attr($note['id']); ?>" data-title="<?php echo esc_attr(mb_strtolower($note['title'])); ?>"<?php echo $hidden ? ' hidden' : ''; ?>>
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
