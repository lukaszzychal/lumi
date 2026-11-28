<?php
/**
 * JSON-LD for the salon home page and articles. Emitted only when the site may be indexed (blog_public), so the demo stays silent.
 * No ratings and no coordinates: reviews and the address are fictional.
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

/** @return array<string,mixed> */
function lumi_salon_structured_data(): array {
	$hours = static fn (array $days, string $opens, string $closes): array => [
		'@type'     => 'OpeningHoursSpecification',
		'dayOfWeek' => $days,
		'opens'     => $opens,
		'closes'    => $closes,
	];
	return [
		'@context'                  => 'https://schema.org',
		'@type'                     => 'HairSalon',
		'name'                      => 'Studio Lumi',
		'url'                       => home_url('/'),
		'inLanguage'                => 'pl-PL',
		'telephone'                 => '+48 000 000 000',
		'address'                   => [
			'@type'           => 'PostalAddress',
			'streetAddress'   => 'ul. Przykładowa 12',
			'postalCode'      => '00-000',
			'addressLocality' => 'Warszawa',
			'addressCountry'  => 'PL',
		],
		'openingHoursSpecification' => [
			$hours(['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'], '09:00', '19:00'),
			$hours(['Saturday'], '09:00', '15:00'),
		],
		'areaServed'                => 'Warszawa',
		'potentialAction'           => ['@type' => 'ReserveAction', 'target' => home_url('/rezerwacja/')],
	];
}

/** @return array<string,mixed> */
function lumi_article_structured_data(WP_Post $post): array {
	return [
		'@context'      => 'https://schema.org',
		'@type'         => 'BlogPosting',
		'headline'      => get_the_title($post),
		'description'   => get_the_excerpt($post),
		'datePublished' => get_post_time('c', true, $post),
		'dateModified'  => get_post_modified_time('c', true, $post),
		'inLanguage'    => 'pl-PL',
		'url'           => get_permalink($post),
		'publisher'     => ['@type' => 'HairSalon', 'name' => 'Studio Lumi'],
	];
}

add_action('wp_head', static function (): void {
	$data = match (true) {
		is_front_page()      => lumi_salon_structured_data(),
		is_singular('post') => lumi_article_structured_data(get_queried_object()),
		default              => null,
	};
	if ($data === null || get_option('blog_public') !== '1') {
		return;
	}
	echo '<script type="application/ld+json">' . wp_json_encode($data, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) . "</script>\n";
});
