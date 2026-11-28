<?php
/** Hero image: small file on phones and an early, high-priority download (it is the LCP element). Favicon. */

declare(strict_types=1);

defined('ABSPATH') || exit;

const LUMI_HERO_SIZES = '(min-width: 1120px) 1120px, 100vw';

function lumi_hero_srcset(): string {
	return get_theme_file_uri('assets/images/hero-interior-800.webp') . ' 800w, ' . get_theme_file_uri('assets/images/hero-interior.webp') . ' 1408w';
}

// The cover block cannot store srcset itself; adding it here keeps the block valid in the editor.
add_filter('render_block_core/cover', static function (string $html): string {
	$tags = new WP_HTML_Tag_Processor($html);
	if (!$tags->next_tag(['class_name' => 'lumi-hero']) || !is_front_page() || !$tags->next_tag('img') || !str_contains((string) $tags->get_attribute('src'), '/hero-interior.webp')) {
		return $html; // another photo chosen by the owner: leave it alone
	}
	$tags->set_attribute('srcset', lumi_hero_srcset());
	$tags->set_attribute('sizes', LUMI_HERO_SIZES);
	$tags->set_attribute('fetchpriority', 'high');
	$tags->set_attribute('loading', 'eager');
	$tags->set_attribute('width', '1408');
	$tags->set_attribute('height', '768');
	return $tags->get_updated_html();
});

// WordPress never delays the first images of a page, but the gallery is far below the hero.
add_filter('render_block_core/image', static function (string $html): string {
	$tags = new WP_HTML_Tag_Processor($html);
	if (!$tags->next_tag('img') || !str_contains((string) $tags->get_attribute('src'), '/assets/images/gallery-')) {
		return $html;
	}
	$tags->set_attribute('loading', 'lazy');
	$tags->set_attribute('decoding', 'async');
	$tags->set_attribute('width', '800');
	$tags->set_attribute('height', '436');
	$tags->remove_attribute('fetchpriority');
	return $tags->get_updated_html();
});

add_action('wp_head', static function (): void {
	echo '<link rel="icon" href="' . esc_url(get_theme_file_uri('assets/favicon.svg')) . '" type="image/svg+xml">' . "\n";
	if (is_front_page()) {
		echo '<link rel="preload" as="image" type="image/webp" fetchpriority="high" imagesrcset="' . esc_attr(lumi_hero_srcset()) . '" imagesizes="' . esc_attr(LUMI_HERO_SIZES) . '">' . "\n";
	}
	foreach (['eb-garamond-latin-400-normal', 'eb-garamond-polish-400-normal', 'dm-sans-latin-wght-normal', 'dm-sans-polish-wght-normal'] as $font) {
		echo '<link rel="preload" as="font" type="font/woff2" crossorigin href="' . esc_url(get_theme_file_uri("assets/fonts/{$font}.woff2")) . '">' . "\n";
	}
}, 1);

add_filter('get_site_icon_url', static fn (): string => get_theme_file_uri('assets/favicon.svg'));
