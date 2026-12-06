<?php
// Race check on the real database: run by scripts/gift-card-race.sh in N parallel processes.
// Arguments: card id, visit reference, price in grosze. Prints SETTLED <from card>, or REJECTED <reason>.
// (No declare(strict_types): `wp eval-file` runs the file through eval().)
use Lumi\Shop\Domain\GiftCard\GiftCardRejected;
use Lumi\Shop\Wp\GiftCardStore;

[$cardId, $visit, $price] = [(int) $args[0], (string) $args[1], (int) $args[2]];
try {
    $fromCard = (new GiftCardStore())->change($cardId, static function ($ledger) use ($visit, $price): array {
        $settlement = $ledger->settle($visit, $price);
        usleep(200000); // widen the window: without the row lock, others would read the same balance now
        return [$settlement->operation, $settlement->fromCard];
    });
    echo "SETTLED {$fromCard}\n";
} catch (GiftCardRejected $e) {
    echo "REJECTED {$e->reason->value}\n";
}
