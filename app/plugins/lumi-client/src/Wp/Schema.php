<?php

declare(strict_types=1);

namespace Lumi\Client\Wp;

/** Own tables. Visits stay in the A2 bookings table; this plugin only reads it (ADR 0001). Times in UTC. */
final class Schema
{
    public const VERSION = '2';
    private const OPTION = 'lumi_client_db_version';

    public static function table(string $name): string
    {
        global $wpdb;
        return $wpdb->prefix . 'lumi_client_' . $name;
    }

    public static function install(): void
    {
        global $wpdb;
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        $charset = $wpdb->get_charset_collate();
        $accounts = self::table('accounts');
        $codes = self::table('codes');
        $sessions = self::table('sessions');
        $points = self::table('points');
        $push = self::table('push');

        dbDelta("CREATE TABLE {$accounts} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  email varchar(190) NOT NULL,
  is_owner tinyint(1) NOT NULL DEFAULT 0,
  notify_reminders tinyint(1) NOT NULL DEFAULT 1,
  created_utc datetime NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY email (email)
) {$charset};");

        dbDelta("CREATE TABLE {$codes} (
  email varchar(190) NOT NULL,
  code_hash char(64) NOT NULL,
  expires_utc datetime NOT NULL,
  attempts tinyint(3) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY  (email)
) {$charset};");

        dbDelta("CREATE TABLE {$sessions} (
  token_hash char(64) NOT NULL,
  account_id bigint(20) unsigned NOT NULL,
  created_utc datetime NOT NULL,
  expires_utc datetime NOT NULL,
  PRIMARY KEY  (token_hash),
  KEY account_id (account_id)
) {$charset};");

        // Earnings are unique per booking (idempotent sync); redemptions have no booking, and NULLs never collide.
        dbDelta("CREATE TABLE {$points} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  account_id bigint(20) unsigned NOT NULL,
  type varchar(10) NOT NULL,
  points int(10) unsigned NOT NULL,
  at_utc datetime NOT NULL,
  booking_id bigint(20) unsigned NULL,
  label varchar(190) NOT NULL DEFAULT '',
  reward_code varchar(20) NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY earn_once (type,booking_id),
  KEY account_at (account_id,at_utc)
) {$charset};");

        dbDelta("CREATE TABLE {$push} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  account_id bigint(20) unsigned NOT NULL,
  endpoint_hash char(64) NOT NULL,
  endpoint text NOT NULL,
  p256dh varchar(200) NOT NULL,
  auth varchar(60) NOT NULL,
  created_utc datetime NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY endpoint_hash (endpoint_hash),
  KEY account_id (account_id)
) {$charset};");

        // Version 2 dropped the points notification (never sent; YAGNI). dbDelta adds columns but never removes them.
        if ($wpdb->get_var($wpdb->prepare("SHOW COLUMNS FROM {$accounts} LIKE %s", 'notify_points'))) {
            $wpdb->query("ALTER TABLE {$accounts} DROP COLUMN notify_points");
        }

        update_option(self::OPTION, self::VERSION);
    }

    public static function maybeUpgrade(): void
    {
        if (get_option(self::OPTION) !== self::VERSION) {
            self::install();
        }
    }
}
