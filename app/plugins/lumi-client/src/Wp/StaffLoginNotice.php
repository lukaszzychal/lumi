<?php

declare(strict_types=1);

namespace Lumi\Client\Wp;

/**
 * On the A2 WordPress login screen of the demo: says that this is the staff panel and where customers sign in.
 * The demo credentials come from A2 (docker/mu-plugins/lumi-demo-access.php), shown right below.
 */
final class StaffLoginNotice
{
    public static function register(): void
    {
        add_filter('login_message', [self::class, 'prepend'], 5);
    }

    public static function prepend(string $message): string
    {
        $app = Config::appUrl();
        if (!Config::demo() || $app === '') {
            return $message;
        }
        return '<p class="message"><strong>Panel pracowników salonu</strong> (kalendarz wizyt). Klientki logują się w aplikacji: '
            . '<a href="' . esc_url($app . '/logowanie') . '">' . esc_html(preg_replace('#^https?://#', '', $app)) . '</a>.</p>'
            . $message;
    }
}
