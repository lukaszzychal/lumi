<?php

declare(strict_types=1);

namespace Lumi\Booking\Wp;

/** Typy wpisów „Usługa” i „Pracownik” (ADR 0002) z polami w panelu dla właścicielki salonu. */
final class PostTypes
{
    private const NONCE_ACTION = 'lumi_save_catalog';
    private const NONCE_NAME = 'lumi_catalog_nonce';
    private const DAYS = [1 => 'Poniedziałek', 2 => 'Wtorek', 3 => 'Środa', 4 => 'Czwartek', 5 => 'Piątek', 6 => 'Sobota', 7 => 'Niedziela'];

    public static function register(): void
    {
        add_action('init', [self::class, 'registerTypes']);
        add_action('add_meta_boxes', [self::class, 'addMetaBoxes']);
        add_action('save_post_' . Catalog::SERVICE, [self::class, 'saveService']);
        add_action('save_post_' . Catalog::STAFF, [self::class, 'saveStaff']);
        add_action('admin_notices', [self::class, 'notices']);
    }

    public static function registerTypes(): void
    {
        register_post_type(Catalog::SERVICE, [
            'labels' => ['name' => 'Usługi', 'singular_name' => 'Usługa', 'add_new' => 'Dodaj usługę', 'add_new_item' => 'Dodaj usługę', 'edit_item' => 'Edytuj usługę', 'menu_name' => 'Usługi salonu'],
            'public' => false,
            'show_ui' => true,
            'show_in_rest' => false,
            'menu_icon' => 'dashicons-scissors',
            'menu_position' => 26,
            'supports' => ['title', 'page-attributes'],
        ]);
        register_post_type(Catalog::STAFF, [
            'labels' => ['name' => 'Zespół', 'singular_name' => 'Osoba', 'add_new' => 'Dodaj osobę', 'add_new_item' => 'Dodaj osobę', 'edit_item' => 'Edytuj osobę', 'menu_name' => 'Zespół salonu'],
            'public' => false,
            'show_ui' => true,
            'show_in_rest' => false,
            'menu_icon' => 'dashicons-groups',
            'menu_position' => 27,
            'supports' => ['title', 'page-attributes'],
        ]);
    }

    public static function addMetaBoxes(): void
    {
        add_meta_box('lumi_service', 'Parametry usługi', [self::class, 'renderService'], Catalog::SERVICE, 'normal', 'high');
        add_meta_box('lumi_staff', 'Osoba w zespole', [self::class, 'renderStaff'], Catalog::STAFF, 'normal', 'high');
    }

    public static function renderService(\WP_Post $post): void
    {
        wp_nonce_field(self::NONCE_ACTION, self::NONCE_NAME);
        $group = (string) get_post_meta($post->ID, Catalog::META_GROUP, true);
        echo '<p><label>Czas usługi (minuty)<br><input type="number" name="lumi_duration" min="5" max="600" step="5" value="' . esc_attr((string) get_post_meta($post->ID, Catalog::META_DURATION, true)) . '" required></label></p>';
        echo '<p><label>Przerwa po usłudze (minuty, blokuje kalendarz)<br><input type="number" name="lumi_buffer" min="0" max="120" step="5" value="' . esc_attr((string) (get_post_meta($post->ID, Catalog::META_BUFFER, true) ?: 0)) . '"></label></p>';
        echo '<p><label>Cena (tekst widoczny dla klientki, np. „od 120 zł”)<br><input type="text" name="lumi_price" value="' . esc_attr((string) get_post_meta($post->ID, Catalog::META_PRICE, true)) . '"></label></p>';
        echo '<p><label>Grupa<br><select name="lumi_group">';
        foreach (Catalog::GROUPS as $g) {
            echo '<option value="' . esc_attr($g) . '"' . selected($group, $g, false) . '>' . esc_html($g) . '</option>';
        }
        echo '</select></label></p>';
        echo '<p class="description">Kolejność usług ustawiasz polem „Kolejność” w panelu po prawej.</p>';
    }

    public static function renderStaff(\WP_Post $post): void
    {
        wp_nonce_field(self::NONCE_ACTION, self::NONCE_NAME);
        $selected = get_post_meta($post->ID, Catalog::META_SERVICES, true);
        $selected = is_array($selected) ? array_map('intval', $selected) : [];
        $hours = get_post_meta($post->ID, Catalog::META_HOURS, true);
        $hours = is_array($hours) ? $hours : [];

        echo '<p><label>Opis (np. „Strzyżenia, kuracje, upięcia · fotel 02”)<br><input type="text" class="widefat" name="lumi_role" value="' . esc_attr((string) get_post_meta($post->ID, Catalog::META_ROLE, true)) . '"></label></p>';
        echo '<fieldset><legend><strong>Usługi, które wykonuje</strong></legend>';
        foreach ((new Catalog())->serviceViews() as $s) {
            echo '<label style="display:block"><input type="checkbox" name="lumi_services[]" value="' . esc_attr((string) $s['id']) . '"' . checked(in_array($s['id'], $selected, true), true, false) . '> ' . esc_html($s['name']) . '</label>';
        }
        echo '</fieldset>';
        echo '<fieldset style="margin-top:12px"><legend><strong>Godziny pracy</strong> (np. 09:00-19:00 albo 09:00-13:00, 14:00-18:00; puste = nie pracuje)</legend>';
        foreach (self::DAYS as $iso => $label) {
            echo '<p style="margin:4px 0"><label style="display:inline-block;width:110px">' . esc_html($label) . '</label><input type="text" name="lumi_hours[' . $iso . ']" value="' . esc_attr((string) ($hours[$iso] ?? '')) . '"></p>';
        }
        echo '</fieldset>';
        echo '<p style="margin-top:12px"><label><strong>Urlopy i dni wolne</strong> (jedna linia: 2026-11-06 albo 2026-11-10 do 2026-11-12)<br><textarea name="lumi_days_off" rows="4" class="widefat">' . esc_textarea((string) get_post_meta($post->ID, Catalog::META_DAYS_OFF, true)) . '</textarea></label></p>';
    }

    public static function saveService(int $postId): void
    {
        if (!self::canSave($postId)) {
            return;
        }
        $duration = max(5, min(600, (int) ($_POST['lumi_duration'] ?? 0)));
        update_post_meta($postId, Catalog::META_DURATION, $duration);
        update_post_meta($postId, Catalog::META_BUFFER, max(0, min(120, (int) ($_POST['lumi_buffer'] ?? 0))));
        update_post_meta($postId, Catalog::META_PRICE, sanitize_text_field(wp_unslash((string) ($_POST['lumi_price'] ?? ''))));
        $group = sanitize_text_field(wp_unslash((string) ($_POST['lumi_group'] ?? '')));
        update_post_meta($postId, Catalog::META_GROUP, in_array($group, Catalog::GROUPS, true) ? $group : Catalog::GROUPS[0]);
    }

    public static function saveStaff(int $postId): void
    {
        if (!self::canSave($postId)) {
            return;
        }
        update_post_meta($postId, Catalog::META_ROLE, sanitize_text_field(wp_unslash((string) ($_POST['lumi_role'] ?? ''))));
        $services = array_values(array_unique(array_map('intval', (array) ($_POST['lumi_services'] ?? []))));
        update_post_meta($postId, Catalog::META_SERVICES, $services);

        $hours = [];
        foreach (self::DAYS as $iso => $_) {
            $hours[$iso] = sanitize_text_field(wp_unslash((string) (((array) ($_POST['lumi_hours'] ?? []))[$iso] ?? '')));
        }
        $daysOff = sanitize_textarea_field(wp_unslash((string) ($_POST['lumi_days_off'] ?? '')));
        try {
            HoursParser::parseWeek($hours);
            HoursParser::parseDaysOff($daysOff);
        } catch (\InvalidArgumentException $e) {
            // Nie zapisujemy błędnych godzin: stare wartości zostają, a właścicielka dostaje komunikat.
            set_transient('lumi_catalog_error_' . get_current_user_id(), $e->getMessage(), 60);
            return;
        }
        update_post_meta($postId, Catalog::META_HOURS, $hours);
        update_post_meta($postId, Catalog::META_DAYS_OFF, $daysOff);
    }

    public static function notices(): void
    {
        $key = 'lumi_catalog_error_' . get_current_user_id();
        $msg = get_transient($key);
        if ($msg) {
            delete_transient($key);
            echo '<div class="notice notice-error"><p>Nie zapisano godzin pracy: ' . esc_html((string) $msg) . '</p></div>';
        }
    }

    private static function canSave(int $postId): bool
    {
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return false;
        }
        $nonce = isset($_POST[self::NONCE_NAME]) ? sanitize_text_field(wp_unslash((string) $_POST[self::NONCE_NAME])) : '';
        return $nonce !== '' && wp_verify_nonce($nonce, self::NONCE_ACTION) !== false && current_user_can('edit_post', $postId);
    }
}
