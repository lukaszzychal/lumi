<?php
/**
 * Plugin Name: Lumi demo access
 * Description: Public demo account rules (Portfolio360 docs/DEMO-ACCESS.md): panel only, no profile changes, no code changes, login limit.
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

// Code changes only through WP-CLI during deployment.
if (!defined('DISALLOW_FILE_MODS') && !(defined('WP_CLI') && WP_CLI)) {
	define('DISALLOW_FILE_MODS', true);
}
if (!defined('DISALLOW_UNFILTERED_HTML')) {
	define('DISALLOW_UNFILTERED_HTML', true);
}

const LUMI_DEMO_LOGIN = 'demo';
const LUMI_LOGIN_FAILURES = 10; // per address, within 15 minutes

function lumi_is_demo_user(int $user_id = 0): bool {
	$user = $user_id ? get_userdata($user_id) : wp_get_current_user();
	return $user && $user->exists() && $user->user_login === LUMI_DEMO_LOGIN;
}

// The shared account cannot be taken over: no profile, password reset or application passwords.
add_filter('map_meta_cap', static function (array $caps, string $cap, int $user_id): array {
	return in_array($cap, ['edit_user', 'delete_user', 'promote_user'], true) && lumi_is_demo_user($user_id) ? ['do_not_allow'] : $caps;
}, 10, 3);
add_filter('allow_password_reset', static fn ($allow, $user_id) => lumi_is_demo_user((int) $user_id) ? false : $allow, 10, 2);
add_filter('wp_is_application_passwords_available', '__return_false');

// The demo account lives in the panel; every other admin screen leads back to it.
add_action('admin_init', static function (): void {
	global $pagenow;
	if (!lumi_is_demo_user() || wp_doing_ajax()) {
		return;
	}
	// Form posts of those screens go through admin-post.php; each plugin names its actions (and checks its own capability and nonce).
	if ($pagenow === 'admin-post.php' && in_array((string) ($_REQUEST['action'] ?? ''), (array) apply_filters('lumi_demo_admin_actions', []), true)) {
		return;
	}
	// Other plugins may open more of their own screens to the demo account (the shop adds orders and gift cards).
	$allowed = (array) apply_filters('lumi_demo_admin_pages', ['lumi-panel']);
	if ($pagenow !== 'admin.php' || !in_array((string) ($_GET['page'] ?? ''), $allowed, true)) {
		wp_safe_redirect(admin_url('admin.php?page=lumi-panel'));
		exit;
	}
});
add_action('admin_menu', static function (): void {
	if (lumi_is_demo_user()) {
		remove_menu_page('index.php');
		remove_menu_page('profile.php');
	}
}, 99);

add_action('admin_head', static function (): void {
	if (lumi_is_demo_user()) {
		remove_action('admin_notices', 'update_nag', 3); // not the visitor's business
	}
});

add_filter('login_message', static fn (string $message): string => $message
	. '<p class="message">Demo: zaloguj się jako <strong>demo</strong>, hasło <strong>lumi-demo</strong>. Zobaczysz panel wizyt; zmiany znikają codziennie o 3:00.</p>');

// Visitors have no access to the test mailbox, so they may preview their own messages.
add_filter('lumi_mail_preview', '__return_true');

// Failed logins per address. Apache mod_remoteip puts the visitor's address from Caddy into REMOTE_ADDR.
function lumi_login_key(): string {
	return 'lumi_login_' . md5((string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
}
add_action('wp_login_failed', static function (): void {
	set_transient(lumi_login_key(), (int) get_transient(lumi_login_key()) + 1, 15 * MINUTE_IN_SECONDS);
});
add_filter('authenticate', static function ($user) {
	return (int) get_transient(lumi_login_key()) >= LUMI_LOGIN_FAILURES
		? new WP_Error('lumi_login_limited', 'Zbyt wiele nieudanych prób. Spróbuj za 15 minut.')
		: $user;
}, 100);
