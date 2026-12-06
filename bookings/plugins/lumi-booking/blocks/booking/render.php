<?php
/**
 * Render bloku lumi/booking. Szkielet HTML z dyrektywami Interactivity API; logika w view.js.
 * Bez JavaScriptu pokazujemy telefon salonu (rezerwacja wymaga JS).
 *
 * @var array    $attributes
 * @var string   $content
 * @var WP_Block $block
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

use Lumi\Booking\Wp\Catalog;

wp_interactivity_state('lumi/booking', [
	'rest'     => esc_url_raw(rest_url('lumi/v1')),
	'nonce'    => wp_create_nonce('wp_rest'),
	'services' => (new Catalog())->serviceViews(),
]);

$arc = static function (int $pos): string {
	$cx = [0 => 10, 1 => 22, 2 => 34][$pos];
	$cy = [0 => 24, 1 => 10, 2 => 24][$pos];
	return '<svg width="44" height="30" viewBox="0 0 44 30" aria-hidden="true" focusable="false"><path d="M4 28 A18 18 0 0 1 40 28" fill="none" stroke="currentColor" stroke-opacity=".35" stroke-width="2"/><circle cx="' . $cx . '" cy="' . $cy . '" r="5" fill="var(--wp--preset--color--primary-container)"/></svg>';
};
?>
<div <?php echo get_block_wrapper_attributes(['class' => 'lumi-booking', 'data-wp-interactive' => 'lumi/booking', 'data-wp-init' => 'callbacks.init']); ?>>
	<noscript><p class="lumi-note">Rezerwacja online wymaga włączonego JavaScriptu. Zadzwoń do salonu: +48 000 000 000.</p></noscript>
	<p class="lumi-note lumi-fallback">Rezerwacja online nie uruchomiła się. Odśwież stronę albo zadzwoń do salonu: +48 000 000 000.</p>

	<div class="lumi-progress" aria-hidden="true" role="progressbar" aria-valuemin="1" aria-valuemax="5" data-wp-bind--aria-valuenow="state.step" aria-label="Postęp rezerwacji"><i data-wp-style--width="state.progressWidth" style="width:20%"></i></div>
	<p class="lumi-stepname" aria-hidden="true" data-wp-text="state.stepLabel">Krok 1 z 5: usługa</p>
	<p class="lumi-sr" role="status" aria-live="polite" data-wp-text="state.status"></p>
	<p class="lumi-note lumi-note--alert" role="alert" data-wp-bind--hidden="!state.message" data-wp-text="state.message" hidden></p>

	<!-- Krok 1: usługa -->
	<section class="lumi-step" data-lumi-step="1" data-wp-bind--hidden="!state.isStep1">
		<h2 id="lumi-h1" tabindex="-1">Na co się umawiasz?</h2>
		<p class="lumi-lead">Wybierz usługę. Po wyborze od razu przejdziesz do wyboru osoby.</p>
		<template data-wp-each--group="state.serviceGroups">
			<div class="lumi-group">
				<div class="lumi-group__title" data-wp-text="context.group.name"></div>
				<template data-wp-each--svc="context.group.items">
					<label class="lumi-row">
						<input type="radio" name="lumi-service" data-wp-bind--value="context.svc.id" data-wp-bind--aria-label="context.svc.ariaLabel" data-wp-bind--checked="state.isSvcChecked" data-wp-on--change="actions.pickService">
						<span aria-hidden="true"><b data-wp-text="context.svc.name"></b><small data-wp-text="context.svc.time"></small></span>
						<span class="lumi-row__price" aria-hidden="true" data-wp-text="context.svc.price"></span>
					</label>
				</template>
			</div>
		</template>
	</section>

	<!-- Krok 2: osoba -->
	<section class="lumi-step" data-lumi-step="2" data-wp-bind--hidden="!state.isStep2" hidden>
		<h2 id="lumi-h2" tabindex="-1">U kogo?</h2>
		<p class="lumi-lead" data-wp-text="state.staffLead"></p>
		<template data-wp-each--person="state.staffOptions">
			<label class="lumi-row lumi-row--person">
				<input type="radio" name="lumi-staff" data-wp-bind--value="context.person.id" data-wp-bind--aria-label="context.person.ariaLabel" data-wp-bind--checked="state.isPersonChecked" data-wp-on--change="actions.pickStaff">
				<span class="lumi-avatar" aria-hidden="true" data-wp-text="context.person.initial"></span>
				<span aria-hidden="true"><b data-wp-text="context.person.name"></b><small data-wp-text="context.person.role"></small></span>
			</label>
		</template>
		<p class="lumi-actions"><button type="button" class="lumi-btn lumi-btn--ghost" data-wp-on--click="actions.back">Wstecz</button></p>
	</section>

	<!-- Krok 3: termin (wariant B: łuk światła) -->
	<section class="lumi-step" data-lumi-step="3" data-wp-bind--hidden="!state.isStep3" hidden>
		<h2 id="lumi-h3" tabindex="-1">Wybierz termin</h2>
		<p class="lumi-lead" data-wp-text="state.termLead"></p>
		<div class="lumi-weeknav">
			<button type="button" class="lumi-btn lumi-btn--ghost" data-wp-on--click="actions.prevWeek" data-wp-bind--disabled="state.noPrevWeek">‹ Poprzedni tydzień</button>
			<button type="button" class="lumi-btn lumi-btn--ghost" data-wp-on--click="actions.nextWeek" data-wp-bind--disabled="state.noNextWeek">Następny tydzień ›</button>
		</div>
		<p class="lumi-weeklabel" id="lumi-week-label" data-wp-text="state.weekLabel"></p>
		<ul class="lumi-week" aria-labelledby="lumi-week-label">
			<template data-wp-each--day="state.days">
				<li><button type="button" class="lumi-day" data-wp-bind--disabled="context.day.disabled" data-wp-bind--aria-pressed="state.isDaySelected" data-wp-on--click="actions.pickDay"><small data-wp-text="context.day.dow"></small><b data-wp-text="context.day.num"></b><em data-wp-text="context.day.text"></em></button></li>
			</template>
		</ul>
		<p class="lumi-note" data-wp-bind--hidden="!state.loading">Sprawdzamy wolne terminy…</p>
		<p class="lumi-note" data-wp-bind--hidden="!state.noSlotsThisDay">Ten dzień nie ma wolnych godzin. Wybierz inny.</p>
		<template data-wp-each--part="state.parts">
			<section class="lumi-part" data-wp-bind--hidden="state.partEmpty">
				<header><span class="lumi-arc" aria-hidden="true"><span data-wp-bind--hidden="state.hideArc0"><?php echo $arc(0); // phpcs:ignore WordPress.Security.EscapeOutput ?></span><span data-wp-bind--hidden="state.hideArc1" hidden><?php echo $arc(1); // phpcs:ignore WordPress.Security.EscapeOutput ?></span><span data-wp-bind--hidden="state.hideArc2" hidden><?php echo $arc(2); // phpcs:ignore WordPress.Security.EscapeOutput ?></span></span><h3 data-wp-text="context.part.name"></h3><span class="lumi-part__meta" data-wp-text="context.part.meta"></span></header>
				<div class="lumi-chips">
					<template data-wp-each--slot="context.part.slots">
						<button type="button" class="lumi-slot" data-wp-bind--aria-pressed="state.isSlotSelected" data-wp-on--click="actions.pickSlot" data-wp-text="context.slot.local"></button>
					</template>
				</div>
			</section>
		</template>
		<p class="lumi-actions"><button type="button" class="lumi-btn lumi-btn--ghost" data-wp-on--click="actions.back">Wstecz</button></p>
	</section>

	<!-- Krok 4: dane -->
	<section class="lumi-step" data-lumi-step="4" data-wp-bind--hidden="!state.isStep4" hidden>
		<h2 id="lumi-h4" tabindex="-1">Twoje dane</h2>
		<p class="lumi-lead">Tylko to, co potrzebne do potwierdzenia wizyty.</p>
		<form class="lumi-form" novalidate data-wp-on--submit="actions.submit">
			<p class="lumi-note">Termin: <strong data-wp-text="state.summaryTerm"></strong>. Zajmiemy go dla Ciebie, gdy klikniesz „Umawiam wizytę”.</p>
			<label><span id="lumi-l-name" aria-hidden="true">Imię</span>
				<input type="text" name="name" aria-labelledby="lumi-l-name" aria-describedby="lumi-e-name" autocomplete="given-name" required data-wp-on--input="actions.setField" data-wp-bind--aria-invalid="state.invalidName">
				<span class="lumi-err" id="lumi-e-name" role="alert" data-wp-text="state.fieldErrors.name"></span>
			</label>
			<label><span id="lumi-l-phone" aria-hidden="true">Telefon</span> <span class="lumi-hint" id="lumi-hint-phone" aria-hidden="true">Na wypadek zmiany terminu</span>
				<input type="tel" name="phone" aria-labelledby="lumi-l-phone" aria-describedby="lumi-hint-phone lumi-e-phone" autocomplete="tel" placeholder="+48 000 000 000" required data-wp-on--input="actions.setField" data-wp-bind--aria-invalid="state.invalidPhone">
				<span class="lumi-err" id="lumi-e-phone" role="alert" data-wp-text="state.fieldErrors.phone"></span>
			</label>
			<label><span id="lumi-l-email" aria-hidden="true">E-mail</span> <span class="lumi-hint" id="lumi-hint-email" aria-hidden="true">Wyślemy potwierdzenie z linkiem do odwołania</span>
				<input type="email" name="email" aria-labelledby="lumi-l-email" aria-describedby="lumi-hint-email lumi-e-email" autocomplete="email" required data-wp-on--input="actions.setField" data-wp-bind--aria-invalid="state.invalidEmail">
				<span class="lumi-err" id="lumi-e-email" role="alert" data-wp-text="state.fieldErrors.email"></span>
			</label>
			<?php foreach (\Lumi\Booking\Wp\Extras::fields() as $lumi_extra) : $n = esc_attr($lumi_extra['name']); ?>
			<label data-wp-context='<?php echo esc_attr(wp_json_encode(['extra' => $lumi_extra['name']])); ?>'><span id="lumi-l-x-<?php echo $n; ?>" aria-hidden="true"><?php echo esc_html($lumi_extra['label']); ?></span><?php if ($lumi_extra['hint'] !== '') : ?> <span class="lumi-hint" id="lumi-hint-x-<?php echo $n; ?>" aria-hidden="true"><?php echo esc_html($lumi_extra['hint']); ?></span><?php endif; ?>
				<input type="text" name="<?php echo $n; ?>" maxlength="<?php echo (int) $lumi_extra['maxlength']; ?>" autocomplete="off" aria-labelledby="lumi-l-x-<?php echo $n; ?>" aria-describedby="<?php echo $lumi_extra['hint'] !== '' ? 'lumi-hint-x-' . $n . ' ' : ''; ?>lumi-e-<?php echo $n; ?>" data-wp-on--input="actions.setExtra" data-wp-bind--aria-invalid="state.extraInvalid">
				<span class="lumi-err" id="lumi-e-<?php echo $n; ?>" role="alert" data-wp-text="state.extraError"></span>
			</label>
			<?php endforeach; ?>
			<label><span id="lumi-l-notes" aria-hidden="true">Uwagi</span> <span class="lumi-hint" id="lumi-hint-notes" aria-hidden="true">(opcjonalnie)</span>
				<textarea name="notes" aria-labelledby="lumi-l-notes" aria-describedby="lumi-hint-notes" rows="3" maxlength="500" data-wp-on--input="actions.setField"></textarea>
			</label>
			<label class="lumi-hp" inert aria-hidden="true">Nie wypełniaj <input type="text" name="website" tabindex="-1" autocomplete="off" data-wp-on--input="actions.setField"></label>
			<label class="lumi-check">
				<input type="checkbox" name="consent" aria-labelledby="lumi-l-consent" aria-describedby="lumi-e-consent" data-wp-on--change="actions.setField" data-wp-bind--aria-invalid="state.invalidConsent">
				<span><span id="lumi-l-consent" aria-hidden="true">Zgadzam się na przetwarzanie danych w celu umówienia wizyty. Demo: wpisz zmyślone dane, znikają codziennie o 3:00.</span> <span class="lumi-err" id="lumi-e-consent" role="alert" data-wp-text="state.fieldErrors.consent"></span></span>
			</label>
			<p class="lumi-privacy"><a href="<?php echo esc_url(home_url('/polityka-prywatnosci/')); ?>">Polityka prywatności (przykładowa)</a></p>
			<p class="lumi-actions">
				<button type="button" class="lumi-btn lumi-btn--ghost" data-wp-on--click="actions.back">Wstecz</button>
				<button type="submit" class="lumi-btn" data-wp-bind--disabled="state.busy">Umawiam wizytę</button>
			</p>
		</form>
	</section>

	<!-- Krok 5: potwierdzenie -->
	<section class="lumi-step" data-lumi-step="5" data-wp-bind--hidden="!state.isStep5" hidden>
		<h2 id="lumi-h5" tabindex="-1">Do zobaczenia</h2>
		<p class="lumi-note lumi-note--ok" role="status"><strong>Wizyta umówiona.</strong> Potwierdzenie z linkiem do odwołania wysłaliśmy na podany adres e-mail (w demie zatrzymuje się w skrzynce testowej i nie wychodzi na zewnątrz).</p>
		<p class="lumi-big" data-wp-text="state.summaryTerm"></p>
		<p data-wp-text="state.confirmLine"></p>
		<ul class="lumi-notes" data-wp-bind--hidden="!state.hasNotes" hidden>
			<template data-wp-each="state.notes"><li data-wp-text="context.item"></li></template>
		</ul>
		<dl class="lumi-kv">
			<div><dt>Gdzie</dt><dd>ul. Przykładowa 12, Warszawa</dd></div>
			<div><dt>Odwołanie</dt><dd>do 12 godzin przed wizytą, z linku w mailu</dd></div>
		</dl>
		<details class="lumi-cal">
			<summary class="lumi-btn">Dodaj do kalendarza</summary>
			<ul>
				<li><a data-wp-bind--href="state.googleUrl" href="#" target="_blank" rel="noopener noreferrer">Google</a></li>
				<li><a data-wp-bind--href="state.outlookUrl" href="#" target="_blank" rel="noopener noreferrer">Outlook.com</a></li>
				<li><a data-wp-bind--href="state.office365Url" href="#" target="_blank" rel="noopener noreferrer">Microsoft 365 (firmowy)</a></li>
				<li><a data-wp-bind--href="state.calendarUrl" href="#">Apple lub inny (plik .ics)</a></li>
			</ul>
			<p class="lumi-hint">Google i Microsoft otworzą się w nowej karcie z wypełnionym wydarzeniem. Wystarczy je zapisać.</p>
		</details>
		<p class="lumi-actions"><?php if (\Lumi\Booking\Wp\Rest::mailPreviewEnabled()) : ?><button type="button" class="lumi-btn lumi-btn--ghost" data-wp-on--click="actions.openMails">Zobacz wiadomości</button><?php endif; ?><a class="lumi-btn lumi-btn--ghost" data-wp-bind--href="state.cancelUrl" href="#">Odwołaj wizytę</a><button type="button" class="lumi-btn lumi-btn--ghost" data-wp-on--click="actions.restart">Umów kolejną</button></p>
	</section>

<?php if (\Lumi\Booking\Wp\Rest::mailPreviewEnabled()) : ?>
	<dialog class="lumi-mails" aria-labelledby="lumi-mails-h" data-wp-on--click="actions.closeMailsOnBackdrop">
		<div class="lumi-mails__box">
			<div class="lumi-mails__top">
				<h2 id="lumi-mails-h">Wiadomości do klientki</h2>
				<button type="button" class="lumi-btn lumi-btn--ghost" data-wp-on--click="actions.closeMails">Zamknij</button>
			</div>
			<p class="lumi-hint" data-wp-text="state.mailNote"></p>
			<p class="lumi-note lumi-note--alert" role="alert" data-wp-bind--hidden="!state.mailError" data-wp-text="state.mailError" hidden></p>
			<div class="lumi-mails__tabs" role="group" aria-label="Wiadomość" data-wp-bind--hidden="!state.mailReady" hidden>
				<button type="button" data-wp-context='{"mail":0}' data-wp-on--click="actions.pickMail" data-wp-bind--aria-pressed="state.isMailPicked">Potwierdzenie</button>
				<button type="button" data-wp-context='{"mail":1}' data-wp-on--click="actions.pickMail" data-wp-bind--aria-pressed="state.isMailPicked">Przypomnienie</button>
				<button type="button" data-wp-context='{"mail":2}' data-wp-on--click="actions.pickMail" data-wp-bind--aria-pressed="state.isMailPicked">Po wizycie</button>
				<button type="button" data-wp-context='{"mail":3}' data-wp-on--click="actions.pickMail" data-wp-bind--aria-pressed="state.isMailPicked">Odwołanie</button>
			</div>
			<p class="lumi-mails__subject" data-wp-bind--hidden="!state.mailReady" hidden><span>Temat:</span> <strong data-wp-text="state.mailSubject"></strong></p>
			<iframe title="Treść wiadomości" sandbox="allow-popups allow-popups-to-escape-sandbox" data-wp-bind--srcdoc="state.mailHtml"></iframe>
		</div>
	</dialog>
<?php endif; ?>

	<!-- Pasek podsumowania (mobile: przyklejony do dołu) -->
	<div class="lumi-bar" data-wp-bind--hidden="!state.showBar" hidden>
		<p><span class="lumi-bar__label">Termin</span><strong data-wp-text="state.summaryTerm"></strong></p>
		<button type="button" class="lumi-btn" data-wp-on--click="actions.toDetails" data-wp-bind--disabled="!state.hasSlot">Dalej</button>
	</div>
</div>
