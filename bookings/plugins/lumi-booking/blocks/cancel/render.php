<?php
/**
 * Render bloku lumi/cancel: odwołanie wizyty po tokenie z adresu (?token=...).
 *
 * @var array    $attributes
 * @var string   $content
 * @var WP_Block $block
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

wp_interactivity_state('lumi/cancel', [
	'rest'  => esc_url_raw(rest_url('lumi/v1')),
	'nonce' => wp_create_nonce('wp_rest'),
]);
?>
<div <?php echo get_block_wrapper_attributes(['class' => 'lumi-cancel', 'data-wp-interactive' => 'lumi/cancel', 'data-wp-init' => 'callbacks.init']); ?>>
	<noscript><p class="lumi-note">Odwołanie online wymaga włączonego JavaScriptu. Zadzwoń do salonu: +48 000 000 000.</p></noscript>
	<p class="lumi-sr" role="status" aria-live="polite" data-wp-text="state.status"></p>
	<p class="lumi-note" data-wp-bind--hidden="!state.loading">Sprawdzamy wizytę…</p>
	<p class="lumi-note lumi-note--alert" role="alert" data-wp-bind--hidden="!state.error" data-wp-text="state.error" hidden></p>

	<section data-wp-bind--hidden="!state.showDetails" hidden aria-labelledby="lumi-c-h">
		<h2 id="lumi-c-h" tabindex="-1" data-wp-text="state.heading"></h2>
		<dl class="lumi-kv">
			<div><dt>Usługa</dt><dd data-wp-text="state.booking.service"></dd></div>
			<div><dt>Osoba</dt><dd data-wp-text="state.booking.staff"></dd></div>
			<div><dt>Termin</dt><dd data-wp-text="state.term"></dd></div>
		</dl>
		<p class="lumi-note" data-wp-bind--hidden="!state.canCancel">Odwołanie zwalnia termin dla innych klientek. Możesz też umówić nową wizytę.</p>
		<p class="lumi-note" data-wp-bind--hidden="!state.tooLate">Wizytę można odwołać najpóźniej 12 godzin przed terminem. Zadzwoń do salonu: +48 000 000 000.</p>
		<p class="lumi-actions">
			<button type="button" class="lumi-btn" data-wp-bind--hidden="!state.canCancel" data-wp-bind--disabled="state.busy" data-wp-on--click="actions.cancel">Odwołaj wizytę</button>
			<a class="lumi-btn lumi-btn--ghost" href="/rezerwacja/">Umów nową wizytę</a>
		</p>
	</section>
</div>
