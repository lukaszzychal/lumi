<?php
/**
 * Plugin Name: Lumi Client (demo)
 * Description: Studio Lumi customer app API: passwordless accounts, visit history, loyalty points, Web Push, owner statistics (fictional salon, demo).
 * Version: 0.1.0
 * Requires PHP: 8.4
 * Requires at least: 6.5
 * Requires Plugins: lumi-booking
 * Text Domain: lumi-client
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

require_once __DIR__ . '/vendor/autoload.php';

register_activation_hook(__FILE__, [\Lumi\Client\Wp\Schema::class, 'install']);
register_deactivation_hook(__FILE__, [\Lumi\Client\Wp\HourlyJob::class, 'unschedule']);
add_action('plugins_loaded', [\Lumi\Client\Wp\Schema::class, 'maybeUpgrade']);

\Lumi\Client\Wp\Rest::register();
\Lumi\Client\Wp\ReminderPush::register();
\Lumi\Client\Wp\HourlyJob::register();
\Lumi\Client\Wp\StaffLoginNotice::register();
if (defined('WP_CLI') && WP_CLI) {
    \WP_CLI::add_command('lumi-client', \Lumi\Client\Wp\Cli::class);
}
