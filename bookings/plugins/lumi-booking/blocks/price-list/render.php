<?php
/**
 * Render bloku lumi/price-list: usługi z panelu, pogrupowane. Bez JavaScriptu.
 *
 * @var array    $attributes
 * @var string   $content
 * @var WP_Block $block
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

use Lumi\Booking\Wp\Catalog;

$format = static function (int $minutes): string {
    if ($minutes >= 120 && $minutes % 30 === 0) {
        return str_replace('.', ',', rtrim(rtrim(number_format($minutes / 60, 1, '.', ''), '0'), '.')) . ' godz.';
    }
    return $minutes . ' min';
};

$views = (new Catalog())->serviceViews();
if ($views === []) {
    echo '<p ' . get_block_wrapper_attributes() . '>Cennik jest w przygotowaniu.</p>';
    return;
}
$groups = [];
foreach ($views as $v) {
    $groups[$v['group'] ?: 'Inne'][] = $v;
}
?>
<div <?php echo get_block_wrapper_attributes(['class' => 'lumi-price-list']); ?>>
<?php foreach ($groups as $group => $items) : ?>
	<section class="lumi-price-group" aria-labelledby="lumi-g-<?php echo esc_attr(sanitize_title($group)); ?>">
		<h3 id="lumi-g-<?php echo esc_attr(sanitize_title($group)); ?>" class="lumi-price-group__title"><?php echo esc_html($group); ?></h3>
		<ul class="lumi-price-group__list">
		<?php foreach ($items as $s) : ?>
			<li class="lumi-price-row">
				<span class="lumi-price-row__name"><?php echo esc_html($s['name']); ?></span>
				<span class="lumi-price-row__time"><?php echo esc_html($format($s['duration'])); ?></span>
				<span class="lumi-price-row__price"><?php echo esc_html($s['price']); ?></span>
			</li>
		<?php endforeach; ?>
		</ul>
	</section>
<?php endforeach; ?>
</div>
