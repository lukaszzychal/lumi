<?php

declare(strict_types=1);

namespace Lumi\Client\Wp;

use Lumi\Booking\Wp\Schema as BookingSchema;
use Lumi\Client\Domain\Auth\EmailAddress;

/** Account deletion: the person disappears from past bookings, the salon keeps the visit (date, service, person). */
final class Anonymiser
{
    public static function bookings(EmailAddress $email, int $accountId): void
    {
        global $wpdb;
        $table = BookingSchema::bookingsTable();
        // A distinct placeholder per deleted account keeps the "returning client" statistic honest.
        $placeholder = 'deleted-' . substr(hash_hmac('sha256', $email->value . '|' . $accountId, Config::secret()), 0, 16) . '@example.invalid';
        $wpdb->query($wpdb->prepare(
            "UPDATE {$table} SET customer_name = %s, customer_phone = '', customer_email = %s, notes = NULL WHERE LOWER(customer_email) = %s",
            'Konto usunięte',
            $placeholder,
            $email->value,
        ));
    }
}
