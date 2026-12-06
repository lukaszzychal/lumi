<?php
/**
 * Motyw Studio Lumi (demo): meta description.
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

require_once __DIR__ . '/inc/structured-data.php';
require_once __DIR__ . '/inc/performance.php';

// Motyw blokowy sam nie ładuje style.css: dodajemy go (wersja z daty pliku, żeby zmiana odświeżała cache).
add_action('wp_enqueue_scripts', static function (): void {
	$file = get_stylesheet_directory() . '/style.css';
	wp_enqueue_style('lumi-theme', get_stylesheet_uri(), [], (string) (is_file($file) ? filemtime($file) : '1'));
});

add_action('wp_head', static function (): void {
	$descriptions = [
		'rezerwacja' => 'Umów wizytę w Studio Lumi (fikcyjny salon, wersja demonstracyjna): wybierz usługę, osobę i termin w pięciu krokach.',
		'polityka-prywatnosci' => 'Przykładowa polityka prywatności demo Studio Lumi: jakie dane zapisuje rezerwacja i kiedy znikają.',
		'odwolanie'  => 'Odwołaj wizytę w Studio Lumi (fikcyjny salon, wersja demonstracyjna) z linku z wiadomości e-mail.',
	];
	$slug = is_page() ? (string) get_post_field('post_name', get_queried_object_id()) : '';
	if (is_singular('post')) {
		$descriptions[$slug] = get_the_excerpt(get_queried_object_id());
	} elseif (is_home()) {
		$descriptions[$slug] = 'Porady Studio Lumi (fikcyjny salon, wersja demonstracyjna): włosy, kolor i paznokcie między wizytami.';
	}
	$text = $descriptions[$slug]
		?? 'Studio Lumi: fikcyjny salon fryzjerski, projekt demonstracyjny systemu rezerwacji wizyt na WordPressie.';
	// Child themes and plugins (the shop) describe their own pages.
	$text = (string) apply_filters('lumi_meta_description', $text, $slug);
	echo '<meta name="description" content="' . esc_attr($text) . '">' . "\n";
}, 1);
