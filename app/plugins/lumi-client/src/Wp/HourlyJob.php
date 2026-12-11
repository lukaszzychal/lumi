<?php

declare(strict_types=1);

namespace Lumi\Client\Wp;

use Lumi\Client\Domain\Auth\EmailAddress;

/** Hourly housekeeping: points for visits that ended (also for customers who do not open the app), old sessions and codes. */
final class HourlyJob
{
    public const HOOK = 'lumi_client_hourly';

    public static function register(): void
    {
        add_action(self::HOOK, [self::class, 'run']);
        add_action('init', static function (): void {
            if (!wp_next_scheduled(self::HOOK)) {
                wp_schedule_event(time(), 'hourly', self::HOOK);
            }
        });
    }

    public static function unschedule(): void
    {
        wp_clear_scheduled_hook(self::HOOK);
    }

    /** @return int points entries added */
    public static function run(): int
    {
        $added = self::syncPoints();
        Sessions::purgeExpired();
        LoginCodes::purgeExpired();
        return $added;
    }

    private static function syncPoints(): int
    {
        global $wpdb;
        $points = new Points();
        $now = Clock::now();
        $added = 0;
        foreach ($wpdb->get_results('SELECT id, email FROM ' . Schema::table('accounts'), ARRAY_A) ?: [] as $row) {
            $email = EmailAddress::parse((string) $row['email']);
            if ($email) {
                $added += $points->sync((int) $row['id'], $email, $now);
            }
        }
        return $added;
    }
}
