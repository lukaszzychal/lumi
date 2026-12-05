<?php

declare(strict_types=1);

namespace Lumi\Booking\Wp;

use Lumi\Booking\Domain\TimeRange;

/** Zapis i odczyt rezerwacji z własnej tabeli (dane klientki). Czas w UTC. */
final class BookingStore
{
    public const CONFIRMED = 'confirmed';
    public const CANCELLED = 'cancelled';

    /**
     * @param array{staff_id:int,service_id:int,start:\DateTimeImmutable,end:\DateTimeImmutable,name:string,phone:string,email:string,notes:string} $data
     * @return array{id:int,token:string}
     */
    public function insert(array $data): array
    {
        global $wpdb;
        $token = bin2hex(random_bytes(16));
        $ok = $wpdb->insert(Schema::bookingsTable(), [
            'token' => $token,
            'staff_id' => $data['staff_id'],
            'service_id' => $data['service_id'],
            'start_utc' => self::fmt($data['start']),
            'end_utc' => self::fmt($data['end']),
            'customer_name' => $data['name'],
            'customer_phone' => $data['phone'],
            'customer_email' => $data['email'],
            'notes' => $data['notes'],
            'status' => self::CONFIRMED,
            'created_utc' => gmdate('Y-m-d H:i:s'),
        ], ['%s', '%d', '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s']);
        if ($ok === false) {
            throw new \RuntimeException('Nie udało się zapisać rezerwacji: ' . $wpdb->last_error);
        }
        return ['id' => (int) $wpdb->insert_id, 'token' => $token];
    }

    /** @return array<string,mixed>|null */
    public function findByToken(string $token): ?array
    {
        global $wpdb;
        if (!preg_match('/^[0-9a-f]{32}$/', $token)) {
            return null;
        }
        $table = Schema::bookingsTable();
        $row = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table} WHERE token = %s", $token), ARRAY_A);
        return $row ?: null;
    }

    /** @return array<string,mixed>|null */
    public function findById(int $id): ?array
    {
        global $wpdb;
        $table = Schema::bookingsTable();
        $row = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table} WHERE id = %d", $id), ARRAY_A);
        return $row ?: null;
    }

    public function markCancelled(int $id): void
    {
        global $wpdb;
        $wpdb->update(Schema::bookingsTable(), ['status' => self::CANCELLED], ['id' => $id], ['%s'], ['%d']);
    }

    /** @return list<array<string,mixed>> confirmed visits in the window that have not been reminded yet */
    public function awaitingReminder(TimeRange $window): array
    {
        global $wpdb;
        $table = Schema::bookingsTable();
        return $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM {$table} WHERE status = %s AND reminder_utc IS NULL AND start_utc > %s AND start_utc <= %s ORDER BY start_utc ASC, id ASC",
            self::CONFIRMED,
            self::fmt($window->start),
            self::fmt($window->end),
        ), ARRAY_A) ?: [];
    }

    /** Atomically marks the reminder as taken; false when another run was first or the visit was cancelled meanwhile. */
    public function claimReminder(int $id, \DateTimeImmutable $now): bool
    {
        global $wpdb;
        $table = Schema::bookingsTable();
        return $wpdb->query($wpdb->prepare(
            "UPDATE {$table} SET reminder_utc = %s WHERE id = %d AND reminder_utc IS NULL AND status = %s",
            self::fmt($now),
            $id,
            self::CONFIRMED,
        )) === 1;
    }

    public function releaseReminder(int $id): void
    {
        global $wpdb;
        $wpdb->update(Schema::bookingsTable(), ['reminder_utc' => null], ['id' => $id], ['%s'], ['%d']);
    }

    /** @return list<array<string,mixed>> confirmed visits that ended in the window and were not thanked yet */
    public function awaitingFollowUp(TimeRange $window): array
    {
        global $wpdb;
        $table = Schema::bookingsTable();
        return $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM {$table} WHERE status = %s AND followup_utc IS NULL AND end_utc > %s AND end_utc <= %s ORDER BY end_utc ASC, id ASC",
            self::CONFIRMED,
            self::fmt($window->start),
            self::fmt($window->end),
        ), ARRAY_A) ?: [];
    }

    /** Atomically marks the thank-you as taken; false when another run was first or the visit was cancelled. */
    public function claimFollowUp(int $id, \DateTimeImmutable $now): bool
    {
        global $wpdb;
        $table = Schema::bookingsTable();
        return $wpdb->query($wpdb->prepare(
            "UPDATE {$table} SET followup_utc = %s WHERE id = %d AND followup_utc IS NULL AND status = %s",
            self::fmt($now),
            $id,
            self::CONFIRMED,
        )) === 1;
    }

    public function releaseFollowUp(int $id): void
    {
        global $wpdb;
        $wpdb->update(Schema::bookingsTable(), ['followup_utc' => null], ['id' => $id], ['%s'], ['%d']);
    }

    /** Sprzątanie po nieudanym zapisie (zwalniamy rezerwację bez śladu). */
    public function delete(int $id): void
    {
        global $wpdb;
        $wpdb->delete(Schema::bookingsTable(), ['id' => $id], ['%d']);
    }

    private static function fmt(\DateTimeImmutable $d): string
    {
        return $d->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    }
}
