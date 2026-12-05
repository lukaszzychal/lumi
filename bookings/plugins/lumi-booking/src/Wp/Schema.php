<?php

declare(strict_types=1);

namespace Lumi\Booking\Wp;

/** Własne tabele (ADR 0002): rezerwacje oraz zajętość slotów z kluczem głównym (staff_id, slot_start). */
final class Schema
{
    public const VERSION = '3';
    private const OPTION = 'lumi_booking_db_version';

    public static function bookingsTable(): string
    {
        global $wpdb;
        return $wpdb->prefix . 'lumi_bookings';
    }

    public static function slotsTable(): string
    {
        global $wpdb;
        return $wpdb->prefix . 'lumi_slots';
    }

    public static function install(): void
    {
        global $wpdb;
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        $charset = $wpdb->get_charset_collate();
        $bookings = self::bookingsTable();
        $slots = self::slotsTable();

        // Uwaga dbDelta: dwie spacje po PRIMARY KEY, każde pole w osobnej linii. Czas zawsze w UTC.
        dbDelta("CREATE TABLE {$bookings} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  token char(32) NOT NULL,
  staff_id bigint(20) unsigned NOT NULL,
  service_id bigint(20) unsigned NOT NULL,
  start_utc datetime NOT NULL,
  end_utc datetime NOT NULL,
  customer_name varchar(120) NOT NULL,
  customer_phone varchar(40) NOT NULL,
  customer_email varchar(190) NOT NULL,
  notes text NULL,
  status varchar(20) NOT NULL DEFAULT 'confirmed',
  created_utc datetime NOT NULL,
  reminder_utc datetime NULL,
  followup_utc datetime NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY token (token),
  KEY staff_start (staff_id,start_utc),
  KEY status (status),
  KEY status_end (status,end_utc)
) {$charset};");

        dbDelta("CREATE TABLE {$slots} (
  staff_id bigint(20) unsigned NOT NULL,
  slot_start datetime NOT NULL,
  booking_id bigint(20) unsigned NULL,
  PRIMARY KEY  (staff_id,slot_start),
  KEY booking_id (booking_id)
) {$charset};");

        update_option(self::OPTION, self::VERSION);
    }

    public static function maybeUpgrade(): void
    {
        if (get_option(self::OPTION) !== self::VERSION) {
            self::install();
        }
    }
}
