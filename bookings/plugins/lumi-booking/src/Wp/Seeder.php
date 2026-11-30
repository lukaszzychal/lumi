<?php

declare(strict_types=1);

namespace Lumi\Booking\Wp;

/** Dane demo (fikcyjny salon, zgodne z wizytówką A1). Idempotentne: istniejące wpisy o tym samym tytule są aktualizowane. */
final class Seeder
{
    /** @var list<array{string,string,int,int,string}> tytuł, grupa, czas, przerwa, cena */
    private const SERVICES = [
        ['Strzyżenie damskie z modelowaniem', 'Fryzjerstwo', 60, 0, 'od 120 zł'],
        ['Strzyżenie męskie i stylizacja', 'Fryzjerstwo', 40, 0, 'od 80 zł'],
        ['Głęboka odbudowa włosa', 'Fryzjerstwo', 45, 0, 'od 140 zł'],
        ['Stylizacja okolicznościowa i upięcia', 'Fryzjerstwo', 90, 0, 'od 180 zł'],
        ['Koloryzacja jednolita i tonowanie', 'Kolor', 150, 15, 'od 260 zł'],
        ['Balayage i airtouch', 'Kolor', 210, 15, 'od 420 zł'],
        ['Laminacja i henna brwi i rzęs', 'Beauty corner', 40, 0, '70 zł'],
        ['Manicure hybrydowy', 'Beauty corner', 75, 0, '110 zł'],
    ];

    /** @var list<array{string,string,list<int>,array<int,string>,string}> imię, opis, indeksy usług (od 0), godziny, urlopy */
    private const STAFF = [
        ['Jakub', 'Strzyżenia, kuracje, upięcia · fotel 02', [0, 1, 2, 3], [1 => '09:00-19:00', 2 => '09:00-19:00', 3 => '09:00-19:00', 4 => '09:00-19:00', 5 => '09:00-19:00', 6 => '09:00-15:00'], ''],
        ['Marta', 'Kolor, balayage, stylizacje · fotel 01', [0, 2, 3, 4, 5], [1 => '10:00-19:00', 2 => '10:00-19:00', 3 => '10:00-19:00', 4 => '10:00-19:00', 5 => '10:00-19:00'], ''],
        ['Ola', 'Brwi i rzęsy, manicure · beauty corner', [6, 7], [2 => '10:00-18:00', 3 => '10:00-18:00', 4 => '10:00-18:00', 5 => '10:00-18:00', 6 => '10:00-16:00'], '2026-11-06'],
    ];

    /** @return array{services:int,staff:int} liczba wpisów po wykonaniu */
    public static function run(): array
    {
        $serviceIds = [];
        foreach (self::SERVICES as $i => [$title, $group, $duration, $buffer, $price]) {
            $id = self::upsert(Catalog::SERVICE, $title, $i);
            update_post_meta($id, Catalog::META_DURATION, $duration);
            update_post_meta($id, Catalog::META_BUFFER, $buffer);
            update_post_meta($id, Catalog::META_PRICE, $price);
            update_post_meta($id, Catalog::META_GROUP, $group);
            $serviceIds[$i] = $id;
        }
        foreach (self::STAFF as $i => [$name, $role, $serviceIdx, $hours, $daysOff]) {
            $id = self::upsert(Catalog::STAFF, $name, $i);
            update_post_meta($id, Catalog::META_ROLE, $role);
            update_post_meta($id, Catalog::META_SERVICES, array_map(static fn (int $k) => $serviceIds[$k], $serviceIdx));
            $weekTexts = [];
            for ($d = 1; $d <= 7; $d++) {
                $weekTexts[$d] = $hours[$d] ?? '';
            }
            update_post_meta($id, Catalog::META_HOURS, $weekTexts);
            update_post_meta($id, Catalog::META_DAYS_OFF, $daysOff);
        }
        self::pages();
        self::articles();
        return ['services' => count(self::SERVICES), 'staff' => count(self::STAFF)];
    }

    /** Strony ścieżki klientki: rezerwacja i odwołanie (bloki wtyczki). */
    private static function pages(): void
    {
        $pages = [
            ['rezerwacja', 'Rezerwacja wizyty', '<!-- wp:lumi/booking {"align":"wide"} /-->'],
            ['polityka-prywatnosci', 'Polityka prywatności (przykładowa)', self::privacyContent()],
            ['start', 'Studio Lumi', ''],
            ['porady', 'Porady', ''],
            ['odwolanie', 'Odwołanie wizyty', '<!-- wp:lumi/cancel /-->'],
        ];
        foreach ($pages as [$slug, $title, $content]) {
            $existing = get_page_by_path($slug, OBJECT, 'page');
            $args = ['post_type' => 'page', 'post_name' => $slug, 'post_title' => $title, 'post_status' => 'publish', 'post_content' => $content];
            if ($existing) {
                $args['ID'] = $existing->ID;
                wp_update_post($args);
            } else {
                wp_insert_post($args);
            }
        }
    }

    /** Blog: posts page under /porady/ (the front page keeps its own template), no comments, no visible author. */
    private static function articles(): void
    {
        update_option('show_on_front', 'page');
        update_option('page_on_front', get_page_by_path('start', OBJECT, 'page')->ID);
        update_option('page_for_posts', get_page_by_path('porady', OBJECT, 'page')->ID);
        update_option('date_format', 'j F Y');
        update_option('default_comment_status', 'closed');
        update_option('default_ping_status', 'closed');
        foreach (DemoArticles::all() as $article) {
            $existing = get_page_by_path($article['slug'], OBJECT, 'post');
            $args = [
                'post_type' => 'post', 'post_status' => 'publish', 'post_author' => 0, 'comment_status' => 'closed', 'ping_status' => 'closed',
                'post_name' => $article['slug'], 'post_title' => $article['title'], 'post_excerpt' => $article['excerpt'],
                'post_content' => $article['content'], 'post_date' => $article['date'], 'post_date_gmt' => get_gmt_from_date($article['date']),
            ];
            $existing ? wp_update_post(['ID' => $existing->ID] + $args) : wp_insert_post($args);
        }
    }

    private static function privacyContent(): string
    {
        $paragraphs = [
            'Ta strona jest demonstracją. Salon Studio Lumi jest fikcyjny, więc nie podawaj prawdziwych danych.',
            'Rezerwacja zapisuje imię, telefon, adres e-mail, uwagi, usługę, osobę i termin. Dane widać w panelu demo: imię z pierwszą literą nazwiska, końcówkę numeru telefonu i pierwszą literę adresu e-mail (uwagi są ukryte). Na publicznym demo wszystko znika codziennie o 3:00.',
            'Wiadomości (potwierdzenie, przypomnienie, odwołanie) zatrzymują się w skrzynce testowej na serwerze i nie wychodzą na zewnątrz. Po rezerwacji możesz je obejrzeć na stronie; skrzynka nie jest publiczna.',
            'Przyciski kalendarzy Google i Microsoft otwierają te serwisy dopiero po kliknięciu i przekazują im nazwę usługi, osobę, termin i adres salonu.',
            'Strona nie używa analityki ani cookies dla odwiedzających. Ciasteczko logowania powstaje tylko po wejściu do panelu. Adres IP służy przez maksymalnie godzinę do limitu prób, w postaci skrótu.',
            'W prawdziwym wdrożeniu w tym miejscu znalazłyby się: administrator danych, cele i podstawy przetwarzania, okres przechowywania, odbiorcy danych i prawa osoby, której dane dotyczą.',
        ];
        return implode("\n\n", array_map(static fn (string $p): string => "<!-- wp:paragraph -->\n<p>{$p}</p>\n<!-- /wp:paragraph -->", $paragraphs));
    }

    private static function upsert(string $type, string $title, int $order): int
    {
        $existing = get_posts(['post_type' => $type, 'post_status' => 'any', 'title' => $title, 'numberposts' => 1, 'fields' => 'ids']);
        $args = ['post_type' => $type, 'post_title' => $title, 'post_status' => 'publish', 'menu_order' => $order];
        if ($existing) {
            $args['ID'] = (int) $existing[0];
            wp_update_post($args);
            return (int) $existing[0];
        }
        $id = wp_insert_post($args, true);
        if (is_wp_error($id)) {
            throw new \RuntimeException($id->get_error_message());
        }
        return (int) $id;
    }
}
