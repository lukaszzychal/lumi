<?php

declare(strict_types=1);

namespace Lumi\Shop\Wp;

use Lumi\Shop\Domain\GiftCard\ServicePrice;
use Lumi\Shop\Domain\Delivery\DeliveryPrice;
use Lumi\Shop\Domain\Withdrawal\DeliveryRefund;
use Lumi\Shop\Domain\Withdrawal\RefundSplit;
use Lumi\Shop\Domain\Withdrawal\WithdrawalDeadline;
use Lumi\Shop\Domain\Withdrawal\WithdrawalLink;

/**
 * Online withdrawal from the contract (ADR 0006, Directive (EU) 2023/2673): step 1 asks for the order number and
 * e-mail and always answers the same, sending a signed link only when they match; step 2 (from that link or from the
 * order e-mail) lists what can be returned with what was really paid for it, and a confirmation is stored with its
 * date and sent by e-mail as proof. The money is returned by the salon in the panel.
 */
final class Withdrawals
{
    private const VERSION = '1';
    private const OPTION = 'lumi_shop_withdrawal_db_version';
    private const REQUEST = 'lumi_withdraw_request';
    private const CONFIRM = 'lumi_withdraw_confirm';
    private const ATTEMPTS = 5;
    private const ATTEMPT_WINDOW = 900;

    /** @var array{kind:string,message?:string,order?:\WC_Order,expires?:int,signature?:string,record?:array<string,mixed>}|null */
    public static ?array $view = null;

    public static function register(): void
    {
        add_action('plugins_loaded', [self::class, 'maybeUpgrade']);
        add_action('init', static function (): void {
            register_block_type('lumi-shop/withdrawal', [
                'api_version' => 3,
                'title' => 'Odstąpienie od umowy',
                'category' => 'woocommerce',
                'render_callback' => [WithdrawalView::class, 'render'],
                'supports' => ['html' => false],
            ]);
        });
        add_action('template_redirect', [self::class, 'handle']);
        add_action('woocommerce_email_after_order_table', [self::class, 'linkInOrderEmail'], 20, 4);
    }

    public static function table(): string
    {
        global $wpdb;
        return $wpdb->prefix . 'lumi_withdrawals';
    }

    public static function maybeUpgrade(): void
    {
        global $wpdb;
        if (get_option(self::OPTION) === self::VERSION) {
            return;
        }
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta('CREATE TABLE ' . self::table() . " (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  order_id bigint(20) unsigned NOT NULL,
  items longtext NOT NULL,
  amount int(10) unsigned NOT NULL,
  created_utc datetime NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY order_id (order_id)
) {$wpdb->get_charset_collate()};");
        update_option(self::OPTION, self::VERSION);
    }

    public static function pageUrl(): string
    {
        return home_url('/odstapienie/');
    }

    /** Receipt date: completed (delivered) if known; the demo ships nothing, so the payment date stands in. */
    public static function deadline(\WC_Order $order): WithdrawalDeadline
    {
        $received = $order->get_date_completed() ?? $order->get_date_paid() ?? $order->get_date_created();
        return WithdrawalDeadline::from(new \DateTimeImmutable('@' . ($received?->getTimestamp() ?? time())));
    }

    public static function linkFor(\WC_Order $order, int $expires): string
    {
        $link = WithdrawalLink::signUntil($order->get_id(), $order->get_billing_email(), $expires, GiftCardStore::secret());
        return add_query_arg(['zamowienie' => $order->get_id(), 'do' => $link['expires'], 'podpis' => $link['signature']], self::pageUrl());
    }

    /**
     * Lines that can still be returned, with what was paid for each after order discounts; an unused gift card can be
     * returned, a used one cannot.
     * @return list<array{id:int,name:string,paid:int}>
     */
    public static function returnable(\WC_Order $order): array
    {
        $totals = [];
        $names = [];
        foreach ($order->get_items() as $id => $item) {
            if ($item instanceof \WC_Order_Item_Product) {
                $totals[(int) $id] = (int) round(((float) $item->get_total() + (float) $item->get_total_tax()) * 100);
                $names[(int) $id] = $item->get_name() . ($item->get_quantity() > 1 ? ' × ' . $item->get_quantity() : '');
            }
        }
        $discount = 0;
        foreach ($order->get_fees() as $fee) {
            $discount += min(0, (int) round(((float) $fee->get_total() + (float) $fee->get_total_tax()) * 100));
        }
        $paid = RefundSplit::of($totals, $discount);
        $usedCards = self::usedGiftCardLines($order);
        $lines = [];
        foreach ($paid as $id => $amount) {
            if (!in_array($id, $usedCards, true)) {
                $lines[] = ['id' => $id, 'name' => $names[$id], 'paid' => $amount];
            }
        }
        return $lines;
    }

    /** @return list<int> order line ids with a gift card that is no longer whole (spent, or held for a booked visit) */
    private static function usedGiftCardLines(\WC_Order $order): array
    {
        $store = new GiftCardStore();
        $used = [];
        foreach ($store->forOrder($order->get_id()) as $card) {
            if ($store->ledger((int) $card['id'])->available() < (int) $card['amount']) {
                $used[] = (int) $card['order_item_id'];
            }
        }
        return array_values(array_unique($used));
    }

    /** @return array<string,mixed>|null */
    public static function record(int $orderId): ?array
    {
        global $wpdb;
        $row = $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . self::table() . ' WHERE order_id = %d', $orderId), ARRAY_A);
        return $row ?: null;
    }

    public static function handle(): void
    {
        if (!is_page('odstapienie')) {
            return;
        }
        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST[self::REQUEST])) {
            self::handleRequest();
            return;
        }
        $orderId = absint($_REQUEST['zamowienie'] ?? 0);
        if ($orderId === 0) {
            return; // step 1 form
        }
        $order = wc_get_order($orderId);
        $expires = absint($_REQUEST['do'] ?? 0);
        $signature = sanitize_text_field(wp_unslash((string) ($_REQUEST['podpis'] ?? '')));
        if (!$order instanceof \WC_Order || !WithdrawalLink::verify($orderId, $order->get_billing_email(), $expires, $signature, time(), GiftCardStore::secret())) {
            self::$view = ['kind' => 'invalid'];
            return;
        }
        $existing = self::record($orderId);
        if ($existing !== null) {
            self::$view = ['kind' => 'done', 'order' => $order, 'record' => $existing];
            return;
        }
        if (!self::deadline($order)->isOpen(new \DateTimeImmutable())) {
            self::$view = ['kind' => 'late', 'order' => $order];
            return;
        }
        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST[self::CONFIRM])) {
            self::handleConfirm($order, $expires, $signature);
            return;
        }
        self::$view = ['kind' => 'confirm', 'order' => $order, 'expires' => $expires, 'signature' => $signature];
    }

    /** Step 1: same answer whether or not the order exists; the link goes only to the order's own e-mail. */
    private static function handleRequest(): void
    {
        if (!wp_verify_nonce((string) ($_POST['_lumi_nonce'] ?? ''), self::REQUEST)) {
            self::$view = ['kind' => 'request', 'message' => 'Formularz wygasł. Spróbuj jeszcze raz.'];
            return;
        }
        $key = 'lumi_withdraw_try_' . md5((string) apply_filters('lumi_client_ip', (string) ($_SERVER['REMOTE_ADDR'] ?? '')));
        $tries = (int) get_transient($key);
        if ($tries >= self::ATTEMPTS) {
            self::$view = ['kind' => 'request', 'message' => 'Za dużo prób. Spróbuj za kwadrans albo napisz do salonu.'];
            return;
        }
        set_transient($key, $tries + 1, self::ATTEMPT_WINDOW);
        $order = wc_get_order(absint(preg_replace('/\D/', '', (string) ($_POST['order_number'] ?? ''))));
        $email = strtolower(trim(sanitize_email(wp_unslash((string) ($_POST['order_email'] ?? '')))));
        if ($order instanceof \WC_Order && $email !== '' && hash_equals(strtolower($order->get_billing_email()), $email)) {
            $link = WithdrawalLink::sign($order->get_id(), $order->get_billing_email(), time(), GiftCardStore::secret());
            $url = add_query_arg(['zamowienie' => $order->get_id(), 'do' => $link['expires'], 'podpis' => $link['signature']], self::pageUrl());
            $mailer = WC()->mailer();
            $body = '<p>Ktoś (zapewne Ty) poprosił o odstąpienie od umowy dla zamówienia ' . (int) $order->get_id() . '.</p>'
                . '<p><a href="' . esc_url($url) . '" style="color:#9E4F2A;font-weight:bold">Przejdź do odstąpienia</a> (link działa 24 godziny).</p>'
                . '<p>Jeśli to nie Ty, zignoruj tę wiadomość; nic się nie stanie.</p>';
            $subject = 'Odstąpienie od umowy: zamówienie ' . $order->get_id();
            $mailer->send($order->get_billing_email(), $subject, $mailer->wrap_message('Odstąpienie od umowy', $body), ['Content-Type: text/html; charset=UTF-8']);
            if (DemoMailbox::enabled()) {
                // Demo only: the mailbox is private, so the visitor sees the link here (a real shop answers the same either way).
                self::$view = ['kind' => 'sent', 'preview' => DemoMailbox::render([['subject' => $subject, 'html' => $body]])];
                return;
            }
        }
        self::$view = ['kind' => 'sent'];
    }

    /** Step 2: stores the withdrawal once, notes it on the order and sends the proof by e-mail. */
    /** @return list<int> */
    private static function productLineIds(\WC_Order $order): array
    {
        return array_map('intval', array_keys(array_filter($order->get_items(), static fn ($i): bool => $i instanceof \WC_Order_Item_Product)));
    }

    /**
     * The delivery cost, when everything is returned: up to the cheapest standard delivery (DeliveryRefund).
     * @return array{id:int,name:string,paid:int}|null
     */
    private static function deliveryLine(\WC_Order $order, bool $wholeOrder): ?array
    {
        $shipping = current($order->get_items('shipping'));
        if (!$shipping instanceof \WC_Order_Item_Shipping) {
            return null;
        }
        $paid = (int) round(((float) $shipping->get_total() + (float) $shipping->get_total_tax()) * 100);
        $amount = DeliveryRefund::amount($wholeOrder, $paid, DeliveryPrice::cheapestShipped());
        return $amount > 0 ? ['id' => (int) $shipping->get_id(), 'name' => 'Dostawa: ' . $shipping->get_name(), 'paid' => $amount] : null;
    }

    private static function handleConfirm(\WC_Order $order, int $expires, string $signature): void
    {
        if (!wp_verify_nonce((string) ($_POST['_lumi_nonce'] ?? ''), self::CONFIRM . $order->get_id())) {
            self::$view = ['kind' => 'confirm', 'order' => $order, 'expires' => $expires, 'signature' => $signature, 'message' => 'Formularz wygasł. Spróbuj jeszcze raz.'];
            return;
        }
        $chosen = array_map('intval', (array) ($_POST['items'] ?? []));
        $lines = array_values(array_filter(self::returnable($order), static fn (array $l): bool => in_array($l['id'], $chosen, true)));
        if ($lines === []) {
            self::$view = ['kind' => 'confirm', 'order' => $order, 'expires' => $expires, 'signature' => $signature, 'message' => 'Zaznacz, co zwracasz.'];
            return;
        }
        $delivery = self::deliveryLine($order, count($lines) === count(self::productLineIds($order)));
        if ($delivery !== null) {
            $lines[] = $delivery;
        }
        global $wpdb;
        $amount = array_sum(array_column($lines, 'paid'));
        $now = gmdate('Y-m-d H:i:s');
        $inserted = $wpdb->query($wpdb->prepare(
            'INSERT IGNORE INTO ' . self::table() . ' (order_id, items, amount, created_utc) VALUES (%d, %s, %d, %s)',
            $order->get_id(), (string) wp_json_encode($lines), $amount, $now,
        ));
        $record = self::record($order->get_id());
        if ($inserted === 1 && $record !== null) {
            self::voidGiftCards($order, array_column($lines, 'id'));
            $list = implode(', ', array_map(static fn (array $l): string => $l['name'] . ' (' . ServicePrice::format($l['paid']) . ')', $lines));
            $order->add_order_note('Klientka odstąpiła od umowy online: ' . $list . '. Do zwrotu: ' . ServicePrice::format($amount) . '. Zwrot pieniędzy: w panelu zamówienia.');
            self::sendProof($order, $lines, $amount, $now);
        }
        self::$view = ['kind' => 'done', 'order' => $order, 'record' => $record];
    }

    /** A returned, unused gift card is blocked by spending its balance on the withdrawal (stays in the ledger). @param list<int> $lineIds */
    private static function voidGiftCards(\WC_Order $order, array $lineIds): void
    {
        $store = new GiftCardStore();
        foreach ($store->forOrder($order->get_id()) as $card) {
            if (in_array((int) $card['order_item_id'], $lineIds, true)) {
                $store->change((int) $card['id'], static function ($ledger) use ($order): array {
                    $available = $ledger->available();
                    return $available > 0 ? [$ledger->settle('withdrawal:' . $order->get_id(), $available)->operation, null] : [null, null];
                });
            }
        }
    }

    /** @param list<array{id:int,name:string,paid:int}> $lines */
    private static function sendProof(\WC_Order $order, array $lines, int $amount, string $utc): void
    {
        $when = wp_date('j.m.Y, H:i', (new \DateTimeImmutable($utc, new \DateTimeZone('UTC')))->getTimestamp());
        $rows = implode('', array_map(static fn (array $l): string => '<li>' . esc_html($l['name']) . ': ' . esc_html(ServicePrice::format($l['paid'])) . '</li>', $lines));
        $body = '<p>Przyjęliśmy Twoje odstąpienie od umowy dla zamówienia ' . (int) $order->get_id() . ' (' . esc_html($when) . ').</p>'
            . '<ul>' . $rows . '</ul><p>Do zwrotu: <strong>' . esc_html(ServicePrice::format($amount)) . '</strong>. Odeślij produkty w ciągu 14 dni na adres salonu (ul. Przykładowa 12, Warszawa). Pieniądze oddamy tą samą metodą płatności.</p>'
            . '<p>Kosmetyku po zerwaniu zabezpieczenia nie można zwrócić ze względów higienicznych.</p>';
        $mailer = WC()->mailer();
        $mailer->send($order->get_billing_email(), 'Potwierdzenie odstąpienia od umowy: zamówienie ' . $order->get_id(), $mailer->wrap_message('Odstąpienie przyjęte', $body), ['Content-Type: text/html; charset=UTF-8']);
        $mailer->send((string) get_option('woocommerce_email_from_address'), 'Odstąpienie od umowy: zamówienie ' . $order->get_id(), $mailer->wrap_message('Odstąpienie od umowy', $body), ['Content-Type: text/html; charset=UTF-8']);
    }

    /** "Zmieniasz zdanie?" in the customer's order e-mails, with a link valid for the whole withdrawal period. */
    public static function linkInOrderEmail($order, bool $sentToAdmin, bool $plain, $email = null): void
    {
        if (!$order instanceof \WC_Order || $sentToAdmin || !$order->is_paid()) {
            return;
        }
        // Received date is not known yet when the order e-mail is sent: the link lasts 60 days, the deadline is checked on use.
        $url = self::linkFor($order, time() + 60 * DAY_IN_SECONDS);
        if ($plain) {
            echo "\nZmieniasz zdanie? Odstąp od umowy: {$url}\n";
            return;
        }
        echo '<p style="margin:16px 0">Zmieniasz zdanie? Masz 14 dni od odbioru. <a href="' . esc_url($url) . '" style="color:#9E4F2A">Odstąp od umowy</a></p>';
    }
}
