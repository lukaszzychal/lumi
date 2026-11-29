<?php

declare(strict_types=1);

namespace Lumi\Booking\Wp;

use Lumi\Booking\Domain\SlotRepository;
use Lumi\Booking\Domain\SlotTaken;
use Lumi\Booking\Domain\TimeRange;

/**
 * Adapter portu SlotRepository na tabeli (staff_id, slot_start) z kluczem głównym.
 * Gwarancja braku podwójnych rezerwacji pochodzi z bazy: równoległe INSERT-y tego samego slotu
 * kończą się błędem duplikatu dla przegranego, a transakcja cofa wszystkie jego sloty.
 */
final class WpdbSlotRepository implements SlotRepository
{
    private const DUPLICATE_KEY = 1062;
    private const DEADLOCK = 1213;
    private const LOCK_TIMEOUT = 1205;

    public function occupiedSlots(int $staffId, TimeRange $range): array
    {
        global $wpdb;
        $table = Schema::slotsTable();
        $rows = $wpdb->get_col($wpdb->prepare(
            "SELECT slot_start FROM {$table} WHERE staff_id = %d AND slot_start >= %s AND slot_start < %s ORDER BY slot_start",
            $staffId,
            self::fmt($range->start),
            self::fmt($range->end),
        ));
        $utc = new \DateTimeZone('UTC');
        return array_map(static fn (string $s) => new \DateTimeImmutable($s, $utc), $rows ?: []);
    }

    public function claim(int $staffId, array $slots): void
    {
        global $wpdb;
        $table = Schema::slotsTable();
        // Stała kolejność wstawiania ogranicza zakleszczenia przy nakładających się rezerwacjach.
        usort($slots, static fn (\DateTimeImmutable $a, \DateTimeImmutable $b) => $a <=> $b);

        $previous = $wpdb->suppress_errors(true);
        try {
            $wpdb->query('START TRANSACTION');
            foreach ($slots as $slot) {
                $result = $wpdb->query($wpdb->prepare("INSERT INTO {$table} (staff_id, slot_start) VALUES (%d, %s)", $staffId, self::fmt($slot)));
                if ($result === false) {
                    $errno = $this->errno();
                    $wpdb->query('ROLLBACK');
                    if (in_array($errno, [self::DUPLICATE_KEY, self::DEADLOCK, self::LOCK_TIMEOUT], true)) {
                        throw new SlotTaken('Slot zajęty: ' . $slot->format(DATE_ATOM));
                    }
                    throw new \RuntimeException('Błąd bazy przy zajmowaniu slotu: ' . $wpdb->last_error);
                }
            }
            $wpdb->query('COMMIT');
        } finally {
            $wpdb->suppress_errors($previous);
        }
    }

    public function release(int $staffId, array $slots): void
    {
        global $wpdb;
        $table = Schema::slotsTable();
        foreach ($slots as $slot) {
            $wpdb->query($wpdb->prepare("DELETE FROM {$table} WHERE staff_id = %d AND slot_start = %s", $staffId, self::fmt($slot)));
        }
    }

    /** Przypisuje zajęte sloty do zapisanej rezerwacji (do późniejszego zwolnienia przy odwołaniu). */
    public function attach(int $staffId, array $slots, int $bookingId): void
    {
        global $wpdb;
        $table = Schema::slotsTable();
        foreach ($slots as $slot) {
            $wpdb->query($wpdb->prepare("UPDATE {$table} SET booking_id = %d WHERE staff_id = %d AND slot_start = %s", $bookingId, $staffId, self::fmt($slot)));
        }
    }

    public function releaseByBooking(int $bookingId): void
    {
        global $wpdb;
        $table = Schema::slotsTable();
        $wpdb->query($wpdb->prepare("DELETE FROM {$table} WHERE booking_id = %d", $bookingId));
    }

    private function errno(): int
    {
        global $wpdb;
        $dbh = $wpdb->dbh;
        if ($dbh instanceof \mysqli) {
            return (int) $dbh->errno;
        }
        return str_contains(strtolower((string) $wpdb->last_error), 'duplicate') ? self::DUPLICATE_KEY : 0;
    }

    private static function fmt(\DateTimeImmutable $d): string
    {
        return $d->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    }
}
