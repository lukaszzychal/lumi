<?php

declare(strict_types=1);

namespace Lumi\Shop\Wp;

use Lumi\Shop\Domain\GiftCard\GiftCardRejected;
use Lumi\Shop\Domain\GiftCard\OperationType;
use Lumi\Shop\Domain\GiftCard\ServicePrice;

/**
 * Salon panel page "Karty podarunkowe" (mock-up 07): visits paid with a card wait here until the salon types
 * the final price; the card covers what it can, the rest is paid on the spot. A card can also be checked by code.
 * Server-rendered admin page; every change needs the capability and a nonce.
 */
final class GiftCardSettlement
{
    private const SLUG = 'lumi-gift-cards';
    private const ACTION = 'lumi_gift_settle';

    public static function register(): void
    {
        add_action('admin_menu', static function (): void {
            add_menu_page('Karty podarunkowe', 'Karty podarunkowe', self::capability(), self::SLUG, [self::class, 'render'], 'dashicons-tickets-alt', 57);
        });
        add_action('admin_post_' . self::ACTION, [self::class, 'handleSettle']);
    }

    /** Salon owner, shop manager, or the public demo account of the booking plugin (panel only). */
    private static function capability(): string
    {
        return current_user_can('lumi_manage_bookings') && !current_user_can('manage_woocommerce') ? 'lumi_manage_bookings' : 'manage_woocommerce';
    }

    private static function allowed(): bool
    {
        return current_user_can('manage_woocommerce') || current_user_can('lumi_manage_bookings');
    }

    public static function handleSettle(): void
    {
        if (!self::allowed()) {
            wp_die('Brak uprawnień.', 403);
        }
        check_admin_referer(self::ACTION);
        $bookingId = absint($_POST['booking'] ?? 0);
        $price = ServicePrice::fromTyped(wp_unslash((string) ($_POST['price'] ?? '')));
        $back = admin_url('admin.php?page=' . self::SLUG);
        if ($price === null) {
            self::flash('error', 'Wpisz cenę wizyty, np. 140 albo 140,50.');
            wp_safe_redirect($back);
            exit;
        }
        $cardId = GiftCardBooking::cardForVisit($bookingId);
        if ($cardId === null) {
            self::flash('error', 'Ta wizyta nie ma karty do rozliczenia.');
            wp_safe_redirect($back);
            exit;
        }
        try {
            $store = new GiftCardStore();
            $settlement = $store->change($cardId, static function ($ledger) use ($bookingId, $price): array {
                $s = $ledger->settle(GiftCardBooking::visitRef($bookingId), $price);
                return [$s->operation, $s];
            });
            $left = $store->ledger($cardId)->available();
            self::flash('success', sprintf('Rozliczone. Z karty: %s, do dopłaty: %s, zostaje na karcie: %s.', ServicePrice::format($settlement->fromCard), ServicePrice::format($settlement->toPay), ServicePrice::format($left)));
        } catch (GiftCardRejected $e) {
            self::flash('error', $e->getMessage());
        }
        wp_safe_redirect($back);
        exit;
    }

    public static function render(): void
    {
        if (!self::allowed()) {
            wp_die('Brak uprawnień.', 403);
        }
        $store = new GiftCardStore();
        // Other plugins' admin notices land inside .wrap; our own content has its own container.
        echo '<div class="wrap lumi-gift-admin"><h1>Karty podarunkowe</h1><div class="lumi-gift-content">';
        self::printFlash();
        echo '<h2>Wizyty do rozliczenia kartą</h2>';
        echo '<p>Przy rezerwacji z karty blokujemy cenę „od” usługi. Po wizycie wpisz cenę końcową i kliknij „Rozlicz”: karta pokryje, ile może, resztę klientka płaci na miejscu, a niewykorzystane saldo zostaje na karcie.</p>';
        $visits = self::visitsWithHolds();
        if ($visits === []) {
            echo '<p>Żadna umówiona wizyta nie czeka na rozliczenie kartą.</p>';
        } else {
            echo '<table class="widefat striped"><thead><tr><th scope="col">Wizyta</th><th scope="col">Usługa i osoba</th><th scope="col">Klientka</th><th scope="col">Karta</th><th scope="col">Zarezerwowane</th><th scope="col">Rozlicz</th></tr></thead><tbody>';
            foreach ($visits as $v) {
                $ledger = $store->ledger((int) $v['card_id']);
                $start = (new \DateTimeImmutable((string) $v['start_utc'], new \DateTimeZone('UTC')))->setTimezone(new \DateTimeZone('Europe/Warsaw'));
                $field = 'lumi-price-' . (int) $v['id'];
                printf(
                    '<tr><td>%s</td><td>%s<br><small>%s</small></td><td>%s</td><td>…%s<br><small>saldo %s</small></td><td>%s</td><td><form method="post" action="%s" class="lumi-settle">%s<input type="hidden" name="action" value="%s"><input type="hidden" name="booking" value="%d"><label for="%s">Cena wizyty (zł)</label> <input id="%s" name="price" inputmode="decimal" size="7" required placeholder="%s"> <button type="submit" class="button button-primary">Rozlicz</button></form></td></tr>',
                    esc_html(wp_date('D j.m, H:i', $start->getTimestamp())),
                    esc_html(get_the_title((int) $v['service_id'])),
                    esc_html(get_the_title((int) $v['staff_id'])),
                    esc_html(DemoOrders::fullName((string) $v['customer_name'])),
                    esc_html((string) $v['last_four']),
                    esc_html(ServicePrice::format($ledger->available() + $ledger->heldFor(GiftCardBooking::visitRef((int) $v['id'])))),
                    esc_html(ServicePrice::format($ledger->heldFor(GiftCardBooking::visitRef((int) $v['id'])))),
                    esc_url(admin_url('admin-post.php')),
                    wp_nonce_field(self::ACTION, '_wpnonce', true, false),
                    esc_attr(self::ACTION),
                    (int) $v['id'],
                    esc_attr($field),
                    esc_attr($field),
                    esc_attr(number_format($ledger->heldFor(GiftCardBooking::visitRef((int) $v['id'])) / 100, 0, ',', '')),
                );
            }
            echo '</tbody></table>';
        }
        self::renderLookup($store);
        echo '</div></div>';
    }

    /** Check a card by its code: balance and history (the code itself is not stored, only matched). */
    private static function renderLookup(GiftCardStore $store): void
    {
        $typed = isset($_GET['code']) ? sanitize_text_field(wp_unslash((string) $_GET['code'])) : '';
        echo '<h2>Sprawdź kartę</h2><form method="get"><input type="hidden" name="page" value="' . esc_attr(self::SLUG) . '">'
            . '<label for="lumi-code">Kod karty</label> <input id="lumi-code" name="code" size="28" autocomplete="off" value="' . esc_attr($typed) . '"> '
            . '<button type="submit" class="button">Sprawdź</button></form>';
        if ($typed === '') {
            return;
        }
        $card = GiftCardBooking::card($typed);
        if ($card === null) {
            echo '<p role="status">Nie ma karty o tym kodzie.</p>';
            return;
        }
        $ledger = $store->ledger((int) $card['id']);
        $labels = [OperationType::Issue->value => 'wydana', OperationType::Hold->value => 'zarezerwowane na wizytę', OperationType::Release->value => 'zwolnione (odwołana wizyta)', OperationType::Settle->value => 'rozliczone'];
        printf('<p role="status">Karta …%s dla: %s. Dostępne: <strong>%s</strong>.</p><ol>', esc_html((string) $card['last_four']), esc_html(DemoOrders::fullName((string) $card['recipient_name'])), esc_html(ServicePrice::format($ledger->available())));
        foreach ($ledger->operations() as $op) {
            printf('<li>%s: %s%s</li>', esc_html($labels[$op->type->value]), esc_html(ServicePrice::format($op->amount)), $op->visit !== null ? ' <small>(' . esc_html(str_replace(['booking:', 'withdrawal:'], ['wizyta ', 'zwrócona, zamówienie '], $op->visit)) . ')</small>' : '');
        }
        echo '</ol>';
    }

    /** @return list<array<string,mixed>> confirmed visits with an active hold */
    private static function visitsWithHolds(): array
    {
        global $wpdb;
        $bookings = $wpdb->prefix . 'lumi_bookings';
        $lines = GiftCardStore::lines();
        $cards = GiftCardStore::cards();
        return $wpdb->get_results(
            "SELECT b.id, b.start_utc, b.service_id, b.staff_id, b.customer_name, h.card_id, c.last_four
             FROM {$lines} h
             JOIN {$bookings} b ON h.visit = CONCAT('booking:', b.id)
             JOIN {$cards} c ON c.id = h.card_id
             WHERE h.type = 'hold' AND b.status = 'confirmed'
               AND NOT EXISTS (SELECT 1 FROM {$lines} x WHERE x.card_id = h.card_id AND x.visit = h.visit AND x.type IN ('release','settle'))
             ORDER BY b.start_utc ASC LIMIT 100",
            ARRAY_A
        ) ?: [];
    }

    private static function flash(string $type, string $message): void
    {
        set_transient('lumi_gift_flash_' . get_current_user_id(), ['type' => $type, 'message' => $message], 60);
    }

    private static function printFlash(): void
    {
        $key = 'lumi_gift_flash_' . get_current_user_id();
        $flash = get_transient($key);
        if (is_array($flash)) {
            delete_transient($key);
            printf('<div class="notice notice-%s lumi-flash" role="%s"><p>%s</p></div>', $flash['type'] === 'success' ? 'success' : 'error', $flash['type'] === 'success' ? 'status' : 'alert', esc_html((string) $flash['message']));
        }
    }
}
