<?php

declare(strict_types=1);

namespace Lumi\Shop\Wp;

use Lumi\Shop\Domain\GiftCard\ServicePrice;

/** Withdrawal pages (mock-up 08): step 1 form, the "check your e-mail" answer, step 2 and the stored confirmation. */
final class WithdrawalView
{
    public static function render(): string
    {
        $v = Withdrawals::$view ?? ['kind' => 'request'];
        ob_start();
        echo '<div class="lumi-withdraw"><div class="lumi-withdraw-main"><h1>Odstąp od umowy</h1>';
        match ($v['kind']) {
            'sent' => print('<p class="lumi-withdraw-status" role="status">Jeśli numer zamówienia i adres e-mail się zgadzają, wysłaliśmy na ten adres link do odstąpienia. Działa 24 godziny.</p>' . ($v['preview'] ?? '')),
            'invalid' => print('<p class="lumi-withdraw-status" role="alert">Ten link jest nieważny albo wygasł. Poproś o nowy poniżej.</p>' . self::requestForm()),
            'late' => print('<p class="lumi-withdraw-status" role="alert">Termin na odstąpienie od tego zamówienia minął ' . esc_html(wp_date('j.m.Y', Withdrawals::deadline($v['order'])->end()->getTimestamp())) . '. Jeśli coś jest nie tak z produktem, napisz do salonu: reklamację rozpatrzymy osobno.</p>'),
            'done' => print(self::done($v['order'], $v['record'])),
            'confirm' => print(self::confirm($v)),
            default => print('<p class="lumi-withdraw-lead">Masz 14 dni od odebrania paczki. Nie musisz podawać powodu.</p>' . (isset($v['message']) ? '<p class="lumi-withdraw-status" role="alert">' . esc_html($v['message']) . '</p>' : '') . self::requestForm()),
        };
        echo '</div><aside class="lumi-withdraw-side"><h2>Co dalej</h2><ol><li>Od razu dostajesz mail z potwierdzeniem, datą i godziną.</li><li>Odsyłasz paczkę w ciągu 14 dni.</li><li>Oddajemy pieniądze tą samą metodą płatności.</li></ol><p class="lumi-withdraw-note">To przykładowa procedura w sklepie demonstracyjnym, nie porada prawna.</p></aside></div>';
        return (string) ob_get_clean();
    }

    private static function requestForm(): string
    {
        return '<form method="post" class="lumi-withdraw-form" novalidate><h2>Krok 1 z 2: znajdź zamówienie</h2>'
            . '<p class="lumi-gift-field"><label for="lumi-w-order">Numer zamówienia</label><input id="lumi-w-order" name="order_number" inputmode="numeric" autocomplete="off" required></p>'
            . '<p class="lumi-gift-field"><label for="lumi-w-email">E-mail podany przy zamówieniu</label><input id="lumi-w-email" name="order_email" type="email" autocomplete="email" required></p>'
            . '<input type="hidden" name="lumi_withdraw_request" value="1">' . wp_nonce_field('lumi_withdraw_request', '_lumi_nonce', false, false)
            . '<button type="submit" class="wp-element-button">Wyślij link</button><p class="lumi-gift-help">Link do drugiego kroku wyślemy na adres z zamówienia, żeby nikt inny nie mógł odstąpić w Twoim imieniu.</p></form>';
    }

    /** @param array<string,mixed> $v */
    private static function confirm(array $v): string
    {
        $order = $v['order'];
        $deadline = Withdrawals::deadline($order);
        $lines = Withdrawals::returnable($order);
        $items = '';
        foreach ($lines as $l) {
            $items .= '<p class="lumi-withdraw-check"><label><input type="checkbox" name="items[]" value="' . (int) $l['id'] . '"> <span>' . esc_html($l['name']) . ', ' . esc_html(ServicePrice::format($l['paid'])) . '</span></label></p>';
        }
        $facts = '<dl class="lumi-withdraw-facts"><div><dt>Zamówienie</dt><dd>' . (int) $order->get_id() . '</dd></div>'
            . '<div><dt>Termin</dt><dd>do ' . esc_html(wp_date('j.m.Y', $deadline->end()->getTimestamp())) . ' (' . $deadline->daysLeft(new \DateTimeImmutable()) . ' dni)</dd></div>'
            . '<div><dt>E-mail</dt><dd>' . esc_html($order->get_billing_email()) . '</dd></div></dl>';
        return '<h2>Krok 2 z 2: sprawdź i potwierdź</h2>' . $facts
            . (isset($v['message']) ? '<p class="lumi-withdraw-status" role="alert">' . esc_html($v['message']) . '</p>' : '')
            . '<form method="post" class="lumi-withdraw-form"><fieldset><legend>Co zwracasz</legend>' . ($items !== '' ? $items : '<p>Nie ma tu nic do zwrotu (wykorzystana karta podarunkowa nie podlega zwrotowi).</p>') . '</fieldset>'
            . '<p class="lumi-gift-help">Kwoty uwzględniają rabaty z zamówienia. Gdy zwracasz wszystko, oddajemy też koszt dostawy, do ceny najtańszej dostawy w sklepie (' . esc_html(ServicePrice::format(\Lumi\Shop\Domain\Delivery\DeliveryPrice::cheapestShipped())) . '). Kosmetyku po zerwaniu zabezpieczenia nie można zwrócić ze względów higienicznych.</p>'
            . '<input type="hidden" name="zamowienie" value="' . (int) $order->get_id() . '"><input type="hidden" name="do" value="' . (int) $v['expires'] . '"><input type="hidden" name="podpis" value="' . esc_attr((string) $v['signature']) . '">'
            . '<input type="hidden" name="lumi_withdraw_confirm" value="1">' . wp_nonce_field('lumi_withdraw_confirm' . $order->get_id(), '_lumi_nonce', false, false)
            . ($items !== '' ? '<button type="submit" class="wp-element-button">Potwierdzam odstąpienie</button>' : '') . '</form>';
    }

    /** @param array<string,mixed>|null $record */
    private static function done(\WC_Order $order, ?array $record): string
    {
        if ($record === null) {
            return '<p class="lumi-withdraw-status" role="alert">Nie udało się zapisać odstąpienia. Spróbuj jeszcze raz.</p>';
        }
        $when = wp_date('j.m.Y, H:i', (new \DateTimeImmutable((string) $record['created_utc'], new \DateTimeZone('UTC')))->getTimestamp());
        $items = '';
        foreach ((array) json_decode((string) $record['items'], true) as $l) {
            $items .= '<li>' . esc_html((string) $l['name']) . ': ' . esc_html(ServicePrice::format((int) $l['paid'])) . '</li>';
        }
        return '<p class="lumi-withdraw-status" role="status">Odstąpienie od zamówienia ' . (int) $order->get_id() . ' przyjęte ' . esc_html($when) . '. Potwierdzenie wysłaliśmy mailem.</p><ul>' . $items . '</ul><p>Do zwrotu: <strong>' . esc_html(ServicePrice::format((int) $record['amount'])) . '</strong>.</p>';
    }
}
