<?php

declare(strict_types=1);

namespace Lumi\Shop\Wp;

/**
 * On the public demo nobody can open the test mailbox, so the shop shows a visitor the e-mails their own action sent
 * (the gift card code, the withdrawal link), as the bookings demo does. Only when the demo access plugin allows it
 * (lumi_mail_preview); a real shop never does this. Messages are kept for an hour, per order.
 */
final class DemoMailbox
{
    private const TTL = 3600;

    public static function enabled(): bool
    {
        return (bool) apply_filters('lumi_mail_preview', false);
    }

    public static function keep(\WC_Order $order, string $subject, string $html): void
    {
        if (!self::enabled()) {
            return;
        }
        $key = self::key($order);
        $messages = get_transient($key);
        $messages = is_array($messages) ? $messages : [];
        $messages[] = ['subject' => $subject, 'html' => $html];
        set_transient($key, $messages, self::TTL);
    }

    /** Messages of an order, for the page that already proved it knows the order key. */
    public static function forOrder(\WC_Order $order): string
    {
        if (!self::enabled()) {
            return '';
        }
        $messages = get_transient(self::key($order));
        return is_array($messages) && $messages !== [] ? self::render($messages) : '';
    }

    /** @param list<array{subject:string,html:string}> $messages */
    public static function render(array $messages): string
    {
        $out = '<section class="lumi-demo-mail" aria-labelledby="lumi-demo-mail-h"><h2 id="lumi-demo-mail-h">Demo: wiadomości wysłane mailem</h2>'
            . '<p>Skrzynka testowa jest prywatna, więc pokazujemy tu, co dostałby adresat.</p>';
        foreach ($messages as $m) {
            $out .= '<details open><summary>' . esc_html($m['subject']) . '</summary><div class="lumi-demo-mail-body">' . wp_kses_post($m['html']) . '</div></details>';
        }
        return $out . '</section>';
    }

    private static function key(\WC_Order $order): string
    {
        return 'lumi_demo_mail_' . $order->get_id() . '_' . substr(hash('sha256', $order->get_order_key()), 0, 12);
    }
}
