<?php

declare(strict_types=1);

namespace Lumi\Shop\Wp;

/** Gift card form (mock-up 05). Server-rendered, works without JavaScript; errors are shown next to their fields. */
final class GiftCardView
{
    /** @var array{value:int,email:string,name:string,message:string,errors:array<string,string>}|null form state after a failed POST */
    public static ?array $state = null;

    public static function render(): string
    {
        $s = self::$state ?? ['value' => 200, 'email' => '', 'name' => '', 'message' => '', 'errors' => []];
        $e = $s['errors'];
        $err = static fn (string $field): string => isset($e[$field]) ? '<span class="lumi-gift-error" id="lumi-gift-' . $field . '-e">' . esc_html($e[$field]) . '</span>' : '';
        $describe = static fn (string $field, string $help = ''): string => trim(($help !== '' ? 'lumi-gift-' . $field . '-h ' : '') . (isset($e[$field]) ? 'lumi-gift-' . $field . '-e' : ''));
        ob_start();
        ?>
<div class="lumi-gift">
	<form class="lumi-gift-form" method="post" novalidate>
		<h1>Karta na usługi</h1>
		<p class="lumi-gift-lead">Wystarczy adres e-mail. Kod przychodzi od razu po płatności.</p>
		<?php if (isset($e['form'])) : ?><p class="lumi-gift-alert" role="alert"><?php echo esc_html($e['form']); ?></p><?php endif; ?>
		<?php if (count($e) > 0 && !isset($e['form'])) : ?><p class="lumi-gift-alert" role="alert">Popraw zaznaczone pola.</p><?php endif; ?>
		<fieldset class="lumi-gift-values"<?php echo isset($e['value']) ? ' aria-describedby="lumi-gift-value-e"' : ''; ?>>
			<legend>Wartość</legend>
			<?php foreach (GiftCards::VALUES as $value) : ?>
			<label><input type="radio" name="gift_value" value="<?php echo (int) $value; ?>"<?php checked($s['value'], $value); ?>><span><?php echo (int) $value; ?>&nbsp;zł</span></label>
			<?php endforeach; ?>
			<?php echo $err('value'); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		</fieldset>
		<p class="lumi-gift-field">
			<label for="lumi-gift-email">E-mail obdarowanej osoby</label>
			<input id="lumi-gift-email" name="gift_email" type="email" autocomplete="email" required value="<?php echo esc_attr($s['email']); ?>" aria-describedby="<?php echo esc_attr($describe('email', 'help')); ?>"<?php echo isset($e['email']) ? ' aria-invalid="true"' : ''; ?>>
			<span class="lumi-gift-help" id="lumi-gift-email-h">Możesz wpisać swój i przekazać kartę osobiście.</span>
			<?php echo $err('email'); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		</p>
		<p class="lumi-gift-field">
			<label for="lumi-gift-name">Dla kogo</label>
			<input id="lumi-gift-name" name="gift_name" type="text" maxlength="60" required value="<?php echo esc_attr($s['name']); ?>"<?php echo $describe('name') !== '' ? ' aria-describedby="' . esc_attr($describe('name')) . '" aria-invalid="true"' : ''; ?>>
			<?php echo $err('name'); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		</p>
		<p class="lumi-gift-field">
			<label for="lumi-gift-message">Dopisek na karcie (nieobowiązkowo)</label>
			<textarea id="lumi-gift-message" name="gift_message" rows="3" maxlength="200" aria-describedby="<?php echo esc_attr($describe('message', 'help')); ?>"><?php echo esc_textarea($s['message']); ?></textarea>
			<span class="lumi-gift-help" id="lumi-gift-message-h">do 200 znaków</span>
			<?php echo $err('message'); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		</p>
		<input type="hidden" name="lumi_gift_add" value="1">
		<?php wp_nonce_field('lumi_gift_add', '_lumi_nonce'); ?>
		<button type="submit" class="wp-element-button">Dodaj do koszyka</button>
		<p class="lumi-gift-help">Karta jest ważna na wszystkie usługi z cennika, także na kilka wizyt. W demo płatność jest testowa.</p>
	</form>
	<div class="lumi-gift-card" aria-hidden="true">
		<p class="lumi-gift-card-brand">Studio Lumi</p>
		<p class="lumi-gift-card-value"><?php foreach (GiftCards::VALUES as $value) : ?><span data-value="<?php echo (int) $value; ?>"><?php echo (int) $value; ?> zł</span><?php endforeach; ?></p>
		<p>na dowolne usługi</p>
		<p class="lumi-gift-card-code">LUMI-XXXX-XXXX-XXXX-XXXX</p>
	</div>
</div>
        <?php
        return (string) ob_get_clean();
    }
}
