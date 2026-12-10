<?php

declare(strict_types=1);

namespace Lumi\Client\Wp;

use Lumi\Booking\Wp\Schema as BookingSchema;
use Lumi\Client\Domain\Loyalty\PointsForPrice;
use Lumi\Client\Domain\Stats\OwnerStats;
use Lumi\Client\Domain\Stats\VisitRecord;

/** Owner statistics from the A2 bookings. Customer e-mails become keyed hashes before they reach the domain. */
final class Stats
{
    /** @return array<string,mixed> */
    public function compute(int $weeks, \DateTimeImmutable $now): array
    {
        global $wpdb;
        $table = BookingSchema::bookingsTable();
        // Back a year for returning clients; forward to the end of the current week.
        $rows = $wpdb->get_results($wpdb->prepare(
            "SELECT service_id, start_utc, end_utc, status, customer_email FROM {$table} WHERE start_utc >= %s AND start_utc < %s",
            Clock::db($now->modify('-' . ($weeks + 52) . ' weeks')),
            Clock::db($now->modify('+8 days')),
        ), ARRAY_A) ?: [];
        $titles = [];
        $prices = [];
        $secret = Config::secret();
        $records = [];
        foreach ($rows as $row) {
            $sid = (int) $row['service_id'];
            $titles[$sid] ??= Visits::title($sid);
            $prices[$sid] ??= PointsForPrice::fromPriceText(Visits::price($sid));
            $records[] = new VisitRecord(
                Clock::fromDb((string) $row['start_utc']),
                Clock::fromDb((string) $row['end_utc']),
                (string) $row['status'] !== 'confirmed',
                $titles[$sid],
                $prices[$sid],
                hash_hmac('sha256', strtolower((string) $row['customer_email']), $secret),
            );
        }
        return OwnerStats::compute($records, $weeks, $now);
    }
}
