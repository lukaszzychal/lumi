<?php
/**
 * Test wyścigu na prawdziwej bazie. Uruchamiany przez `wp eval-file` (patrz scripts/race-test.sh).
 * Argumenty: staff_id, start (UTC, "Y-m-d H:i"), minuty. Wypisuje WIN albo LOSE.
 * (Bez declare(strict_types): `wp eval-file` wykonuje plik przez eval().)
 */

use Lumi\Booking\Domain\SlotGrid;
use Lumi\Booking\Domain\SlotTaken;
use Lumi\Booking\Wp\WpdbSlotRepository;

[$staffId, $start, $minutes] = [(int) $args[0], new DateTimeImmutable($args[1], new DateTimeZone('UTC')), (int) $args[2]];

try {
    (new WpdbSlotRepository())->claim($staffId, SlotGrid::slotsFor($start, $minutes));
    echo "WIN\n";
} catch (SlotTaken) {
    echo "LOSE\n";
}
