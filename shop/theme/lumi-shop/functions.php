<?php
/**
 * Studio Lumi: shop child theme.
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

add_action('after_setup_theme', static function (): void {
	add_theme_support('woocommerce');
});

// The parent theme enqueues its own style.css via get_stylesheet_uri(), which in a child theme points here,
// so the parent sheet is added explicitly first.
add_action('wp_enqueue_scripts', static function (): void {
	$parent = get_template_directory() . '/style.css';
	wp_enqueue_style('lumi-parent', get_template_directory_uri() . '/style.css', [], (string) (is_file($parent) ? filemtime($parent) : '1'));
}, 5);
