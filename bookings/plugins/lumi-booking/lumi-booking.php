<?php
/**
 * Plugin Name: Lumi Booking (demo)
 * Description: Plugin rezerwacji Studio Lumi (fikcyjny salon, wersja demonstracyjna).
 * Version: 0.0.1
 * Requires PHP: 8.4
 * Requires at least: 6.5
 * Text Domain: lumi-booking
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

require_once __DIR__ . '/vendor/autoload.php';

register_activation_hook(__FILE__, [\Lumi\Booking\Wp\Schema::class, 'install']);
register_deactivation_hook(__FILE__, static function (): void {
    \Lumi\Booking\Wp\ReminderJob::unschedule();
    \Lumi\Booking\Wp\FollowUpJob::unschedule();
});
add_action('plugins_loaded', [\Lumi\Booking\Wp\Schema::class, 'maybeUpgrade']);

\Lumi\Booking\Wp\PostTypes::register();
\Lumi\Booking\Wp\Rest::register();
\Lumi\Booking\Wp\Blocks::register();
\Lumi\Booking\Wp\Access::register();
\Lumi\Booking\Wp\AdminRest::register();
\Lumi\Booking\Wp\AdminPage::register();
\Lumi\Booking\Wp\Hardening::register();
\Lumi\Booking\Wp\ReminderJob::register();
\Lumi\Booking\Wp\FollowUpJob::register();
if (defined('WP_CLI') && WP_CLI) {
    \WP_CLI::add_command('lumi', \Lumi\Booking\Wp\Cli::class);
}

// Dalsze elementy adaptera (REST, blok) dochodzą w kolejnych plasterkach.
