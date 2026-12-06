<?php

declare(strict_types=1);

namespace Lumi\Booking\Wp;

/**
 * Utwardzenie strony publicznej: nagłówki bezpieczeństwa, wyłączenie xmlrpc, ukrycie listy użytkowników w REST.
 * Na serwerze produkcyjnym te same nagłówki ustaw też w konfiguracji WWW (to jest druga warstwa, nie zamiennik).
 * CSP dopuszcza 'unsafe-inline' dla skryptów i stylów, bo WordPress i Interactivity API wstawiają inline (importmap, konfiguracja bloku);
 * to świadomy kompromis do czasu wprowadzenia nonce w CSP.
 */
final class Hardening
{
    public static function register(): void
    {
        add_action('send_headers', [self::class, 'sendHeaders']);
        add_filter('xmlrpc_enabled', '__return_false');
        add_filter('rest_endpoints', static function (array $endpoints): array {
            if (!current_user_can('list_users')) {
                unset($endpoints['/wp/v2/users'], $endpoints['/wp/v2/users/(?P<id>[\d]+)']);
            }
            return $endpoints;
        });
        // No author pages: the salon has no blog authors and these URLs reveal login names.
        add_action('parse_query', static function (\WP_Query $query): void {
            if ($query->is_main_query() && $query->is_author() && !is_admin()) {
                $query->set_404();
                status_header(404);
            }
        });
        add_filter('wp_sitemaps_add_provider', static fn ($provider, string $name) => $name === 'users' ? false : $provider, 10, 2);
        remove_action('wp_head', 'wp_generator');
        // Skrypt wykrywania emoji tworzy worker z blob: (łamie CSP) i kosztuje ładowanie; projekt nie używa emoji.
        remove_action('wp_head', 'print_emoji_detection_script', 7);
        remove_action('wp_print_styles', 'print_emoji_styles');
    }

    public static function sendHeaders(): void
    {
        if (is_admin() || headers_sent()) {
            return;
        }
        $private = function_exists('is_page') && is_page('odwolanie'); // adres z tokenem: bez Referer i bez cache
        // Extension point for other plugins on the same site (e.g. a payment provider's script and frame sources).
        $headers = (array) apply_filters('lumi_security_headers', self::headers($private), $private);
        foreach ($headers as $name => $value) {
            header($name . ': ' . $value);
        }
    }

    /** @return array<string,string> */
    public static function headers(bool $private): array
    {
        $headers = [
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'SAMEORIGIN',
            'Referrer-Policy' => $private ? 'no-referrer' : 'strict-origin-when-cross-origin',
            'Permissions-Policy' => 'camera=(), microphone=(), geolocation=(), payment=(), usb=(), interest-cohort=()',
            'Content-Security-Policy' => "default-src 'self'; script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline'; "
                . "img-src 'self' data:; font-src 'self'; connect-src 'self'; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'self'",
        ];
        if ($private) {
            $headers['Cache-Control'] = 'no-store, max-age=0';
        }
        return $headers;
    }
}
