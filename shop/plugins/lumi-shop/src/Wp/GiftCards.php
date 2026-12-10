<?php

declare(strict_types=1);

namespace Lumi\Shop\Wp;

use Lumi\Shop\Domain\GiftCard\GiftCardCode;

/**
 * Buying a gift card for services (ADR 0003): a form on its own page puts the card in the cart with who it is for,
 * the order keeps those details, and once the order is paid every unit becomes a card whose code goes by e-mail
 * to the recipient. The code is shown only in that e-mail; the shop keeps its hash.
 */
final class GiftCards
{
    public const SKU = 'LUMI-GIFT';
    public const VALUES = [100, 200, 300];
    private const ACTION = 'lumi_gift_add';
    private const ITEM_KEY = 'lumi_gift';
    private const META = '_lumi_gift';

    public static function register(): void
    {
        add_action('init', static function (): void {
            register_block_type('lumi-shop/gift-card', [
                'api_version' => 3,
                'title' => 'Karta podarunkowa',
                'category' => 'woocommerce',
                'render_callback' => [GiftCardView::class, 'render'],
                'supports' => ['html' => false],
            ]);
        });
        add_action('template_redirect', [self::class, 'handleForm']);
        add_filter('woocommerce_get_item_data', [self::class, 'showInCart'], 10, 2);
        add_action('woocommerce_checkout_create_order_line_item', [self::class, 'keepInOrder'], 10, 3);
        foreach (['woocommerce_payment_complete', 'woocommerce_order_status_processing', 'woocommerce_order_status_completed'] as $hook) {
            add_action($hook, [self::class, 'issueForOrder']);
        }
        add_filter('woocommerce_order_actions', static function (array $actions): array {
            $actions['lumi_gift_resend'] = 'Karty podarunkowe: wyślij nowe kody (tylko nieużyte karty)';
            return $actions;
        });
        add_action('woocommerce_order_action_lumi_gift_resend', [self::class, 'resendCodes']);
        // Bought only through the form: a card without a recipient could be paid for but never issued.
        add_action('template_redirect', static function (): void {
            if (function_exists('is_product') && is_product() && ($p = wc_get_product(get_queried_object_id())) && self::isGiftProduct($p)) {
                wp_safe_redirect(self::pageUrl(), 301);
                exit;
            }
        });
        // In the shop grid the card is a tile like the products, but its title, image and button open the form.
        add_filter('post_type_link', static function (string $url, \WP_Post $post): string {
            return $post->post_type === 'product' && get_post_meta($post->ID, '_sku', true) === self::SKU ? self::pageUrl() : $url;
        }, 10, 2);
        add_filter('woocommerce_product_add_to_cart_url', static fn (string $url, \WC_Product $p): string => self::isGiftProduct($p) ? self::pageUrl() : $url, 10, 2);
        add_filter('woocommerce_product_add_to_cart_text', static fn (string $text, \WC_Product $p): string => self::isGiftProduct($p) ? 'Wybierz kartę' : $text, 10, 2);
        add_filter('woocommerce_product_add_to_cart_aria_describedby', static fn (string $text, \WC_Product $p): string => self::isGiftProduct($p) ? '' : $text, 10, 2);
        add_filter('woocommerce_product_add_to_cart_description', static fn (string $text, \WC_Product $p): string => self::isGiftProduct($p) ? 'Wybierz kartę na usługi' : $text, 10, 2);
        add_action('woocommerce_store_api_validate_add_to_cart', static function (\WC_Product $product): void {
            if (self::isGiftProduct($product)) {
                throw new \Automattic\WooCommerce\StoreApi\Exceptions\RouteException('lumi_gift_use_form', 'Kartę podarunkową kupisz na stronie „Karta na usługi”.', 400);
            }
        });
        add_filter('woocommerce_add_to_cart_validation', static function (bool $ok, int $productId): bool {
            $product = wc_get_product($productId);
            if ($ok && $product && self::isGiftProduct($product) && !did_action('lumi_gift_adding')) {
                wc_add_notice('Kartę podarunkową kupisz na stronie „Karta na usługi”.', 'error');
                return false;
            }
            return $ok;
        }, 10, 2);
        add_action('woocommerce_check_cart_items', static function (): void {
            foreach (WC()->cart->get_cart() as $key => $item) {
                if (isset($item['data']) && $item['data'] instanceof \WC_Product && self::isGiftProduct($item['data']) && !isset($item[self::ITEM_KEY])) {
                    WC()->cart->remove_cart_item($key);
                }
            }
        });
    }

    public static function isGiftProduct(\WC_Product $product): bool
    {
        $sku = $product instanceof \WC_Product_Variation ? (string) (wc_get_product($product->get_parent_id())?->get_sku()) : (string) $product->get_sku();
        return $sku === self::SKU;
    }

    public static function pageUrl(): string
    {
        return home_url('/karta-podarunkowa/');
    }

    /** POST from the gift card form: validates and adds the card to the cart with who it is for. */
    public static function handleForm(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !isset($_POST[self::ACTION])) {
            return;
        }
        $input = self::input($_POST);
        if (!wp_verify_nonce((string) ($_POST['_lumi_nonce'] ?? ''), self::ACTION)) {
            $input['errors']['form'] = 'Formularz wygasł. Spróbuj jeszcze raz.';
        }
        if ($input['errors'] !== []) {
            GiftCardView::$state = $input;
            return;
        }
        $variation = self::variation($input['value']);
        if ($variation === null || !function_exists('WC') || !WC()->cart) {
            $input['errors']['form'] = 'Karty są chwilowo niedostępne.';
            GiftCardView::$state = $input;
            return;
        }
        do_action('lumi_gift_adding');
        WC()->cart->add_to_cart($variation->get_parent_id(), 1, $variation->get_id(), $variation->get_variation_attributes(), [
            self::ITEM_KEY => ['email' => $input['email'], 'name' => $input['name'], 'message' => $input['message'], 'nonce' => wp_generate_uuid4()],
        ]);
        wc_add_notice(sprintf('Karta %d zł dla: %s jest w koszyku.', $input['value'], $input['name']), 'success');
        wp_safe_redirect(wc_get_cart_url(), 303);
        exit;
    }

    /**
     * @param array<string,mixed> $post
     * @return array{value:int,email:string,name:string,message:string,errors:array<string,string>}
     */
    public static function input(array $post): array
    {
        // Field names are prefixed: plain "name" is a WordPress query variable and turned the page into a 404.
        $value = (int) ($post['gift_value'] ?? 0);
        $email = sanitize_email(wp_unslash((string) ($post['gift_email'] ?? '')));
        $name = trim(wp_strip_all_tags(wp_unslash((string) ($post['gift_name'] ?? ''))));
        $message = trim(wp_strip_all_tags(wp_unslash((string) ($post['gift_message'] ?? ''))));
        $errors = [];
        if (!in_array($value, self::VALUES, true)) {
            $errors['value'] = 'Wybierz wartość karty.';
        }
        if (!is_email($email)) {
            $errors['email'] = 'Podaj adres e-mail, na który wyślemy kartę.';
        }
        if ($name === '' || mb_strlen($name) > 60) {
            $errors['name'] = 'Wpisz, dla kogo jest karta (do 60 znaków).';
        }
        if (mb_strlen($message) > 200) {
            $errors['message'] = 'Dopisek może mieć do 200 znaków.';
        }
        return ['value' => $value, 'email' => $email, 'name' => $name, 'message' => $message, 'errors' => $errors];
    }

    private static function variation(int $value): ?\WC_Product_Variation
    {
        $product = wc_get_product(wc_get_product_id_by_sku(self::SKU . '-' . $value));
        return $product instanceof \WC_Product_Variation ? $product : null;
    }

    /** @param array<int,array<string,string>> $data @param array<string,mixed> $item */
    public static function showInCart(array $data, array $item): array
    {
        if (isset($item[self::ITEM_KEY])) {
            $data[] = ['key' => 'Dla', 'value' => $item[self::ITEM_KEY]['name'] . ' (' . $item[self::ITEM_KEY]['email'] . ')'];
        }
        return $data;
    }

    /** @param array<string,mixed> $values */
    public static function keepInOrder(\WC_Order_Item_Product $item, string $key, array $values): void
    {
        if (!isset($values[self::ITEM_KEY])) {
            return;
        }
        $gift = $values[self::ITEM_KEY];
        $item->add_meta_data(self::META, ['email' => $gift['email'], 'name' => $gift['name'], 'message' => $gift['message']], true);
        $item->add_meta_data('Dla', $gift['name'] . ', kod wyślemy na ' . $gift['email'], true);
    }

    /** Runs on every "paid" signal; the store makes it idempotent per order line and unit. */
    public static function issueForOrder(int $orderId): void
    {
        $order = wc_get_order($orderId);
        if (!$order instanceof \WC_Order || !$order->is_paid()) {
            return;
        }
        $store = new GiftCardStore();
        foreach ($order->get_items() as $itemId => $item) {
            $gift = $item->get_meta(self::META);
            if (!is_array($gift) || !$item instanceof \WC_Order_Item_Product) {
                continue;
            }
            $value = (int) round(((float) $item->get_total() + (float) $item->get_total_tax()) * 100 / max(1, $item->get_quantity()));
            for ($seq = 1; $seq <= $item->get_quantity(); $seq++) {
                $code = $store->issue($orderId, (int) $itemId, $seq, $value, (string) $gift['email'], (string) $gift['name']);
                if ($code === null) {
                    continue; // already issued on an earlier signal
                }
                $sent = self::sendCode($code, $value, $gift, $order);
                $order->add_order_note(sprintf('Karta podarunkowa %s wydana (…%s), mail z kodem do %s: %s.', wc_price($value / 100), $code->lastFour(), $gift['email'], $sent ? 'wysłany' : 'NIE wysłany, użyj akcji „wyślij nowe kody”'));
            }
        }
    }

    /** Admin order action: new codes for cards that were never used (the first e-mail did not arrive). */
    public static function resendCodes(\WC_Order $order): void
    {
        $store = new GiftCardStore();
        foreach ($store->forOrder($order->get_id()) as $card) {
            $code = $store->replaceCode((int) $card['id']);
            if ($code === null) {
                $order->add_order_note(sprintf('Karta …%s była już użyta, kodu nie zmieniono.', $card['last_four']));
                continue;
            }
            $item = $order->get_item((int) $card['order_item_id']);
            $gift = $item ? $item->get_meta(self::META) : [];
            $sent = self::sendCode($code, (int) $card['amount'], is_array($gift) ? $gift : ['email' => $card['recipient_email'], 'name' => $card['recipient_name'], 'message' => ''], $order);
            $order->add_order_note(sprintf('Nowy kod karty (…%s) wysłany do %s: %s. Poprzedni kod przestał działać.', $code->lastFour(), $card['recipient_email'], $sent ? 'tak' : 'nie'));
        }
    }

    /** @param array<string,string> $gift */
    private static function sendCode(GiftCardCode $code, int $value, array $gift, \WC_Order $order): bool
    {
        $mailer = WC()->mailer();
        $amount = number_format($value / 100, 0, ',', "\u{00A0}") . "\u{00A0}zł";
        $from = trim($order->get_billing_first_name());
        $body = '<p style="font-size:16px">Cześć ' . esc_html($gift['name']) . ',</p>'
            . '<p>' . ($from !== '' ? esc_html($from) . ' przesyła Ci' : 'Masz') . ' kartę podarunkową Studio Lumi o wartości <strong>' . esc_html($amount) . '</strong> na dowolne usługi z cennika.</p>'
            . ($gift['message'] !== '' ? '<blockquote style="margin:16px 0;padding:12px 16px;border-left:3px solid #9E4F2A;font-style:italic">„' . esc_html($gift['message']) . '”</blockquote>' : '')
            . '<p style="margin:24px 0 8px">Twój kod:</p>'
            . '<p style="font-size:19px;line-height:1.5;font-weight:bold;letter-spacing:1px;margin:0 0 24px;font-family:Menlo,Consolas,monospace">' . esc_html($code->printable()) . '</p>'
            . '<p>Podaj go przy rezerwacji online albo w salonie. Kartę można wykorzystać na kilka wizyt, aż skończy się kwota.</p>'
            . '<p><a href="' . esc_url(home_url('/rezerwacja/')) . '" style="color:#9E4F2A;font-weight:bold">Umów wizytę</a></p>';
        $subject = 'Karta podarunkowa Studio Lumi: ' . $amount;
        DemoMailbox::keep($order, $subject . ' (do: ' . $gift['email'] . ')', $body);
        return (bool) $mailer->send($gift['email'], $subject, $mailer->wrap_message('Karta na usługi', $body), ['Content-Type: text/html; charset=UTF-8']);
    }
}
