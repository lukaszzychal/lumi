<?php

declare(strict_types=1);

namespace Lumi\Booking\Wp;

/** Strona „Wizyty Lumi” w menu WordPressa: kontener dla panelu Vue (admin/dist). */
final class AdminPage
{
    public const SLUG = 'lumi-panel';
    private const HANDLE = 'lumi-panel';

    public static function register(): void
    {
        add_action('admin_menu', static function (): void {
            $hook = add_menu_page('Wizyty Lumi', 'Wizyty Lumi', 'manage_options', self::SLUG, [self::class, 'render'], 'dashicons-calendar-alt', 26);
            add_action("admin_print_scripts-{$hook}", [self::class, 'enqueue']);
        });
    }

    public static function enqueue(): void
    {
        $dir = dirname(__DIR__, 2) . '/admin/dist';
        $url = plugins_url('admin/dist', dirname(__DIR__, 2) . '/lumi-booking.php');
        if (!is_file($dir . '/panel.js')) {
            return; // brak zbudowanego panelu: render() pokaże wskazówkę
        }
        $ver = substr(md5_file($dir . '/panel.js') ?: '0', 0, 10);
        wp_enqueue_script_module(self::HANDLE, $url . '/panel.js', [], $ver);
        if (is_file($dir . '/panel.css')) {
            wp_enqueue_style(self::HANDLE, $url . '/panel.css', [], $ver);
        }
    }

    public static function render(): void
    {
        $built = is_file(dirname(__DIR__, 2) . '/admin/dist/panel.js');
        $config = [
            'rest' => esc_url_raw(rest_url('lumi/v1')),
            'nonce' => wp_create_nonce('wp_rest'),
            'fonts' => get_theme_root_uri() . '/lumi/assets/fonts/',
        ];
        echo '<div class="wrap"><div id="lumi-panel" data-config="' . esc_attr((string) wp_json_encode($config)) . '">';
        echo $built
            ? '<p>Ładowanie panelu…</p>'
            : '<p>Panel nie jest zbudowany. Uruchom <code>make panel-build</code> w katalogu projektu.</p>';
        echo '</div></div>';
    }
}
