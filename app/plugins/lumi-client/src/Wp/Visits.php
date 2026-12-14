<?php

declare(strict_types=1);

namespace Lumi\Client\Wp;

use Lumi\Booking\Domain\CalendarLinks;
use Lumi\Booking\Domain\CancellationPolicy;
use Lumi\Booking\Wp\Schema as BookingSchema;
use Lumi\Booking\Wp\VisitContext;
use Lumi\Client\Domain\Auth\EmailAddress;
use Lumi\Client\Domain\Loyalty\EarningPolicy;
use Lumi\Client\Domain\Visits\VisitState;

/**
 * Reads the customer's A2 bookings. Every query is filtered by the session's e-mail, so a visit id from the URL
 * can never reach somebody else's booking (no IDOR).
 */
final class Visits
{
    /**
     * LOWER() cannot use an index; with demo-sized tables that is fine (A2 stores the address as typed).
     * @return list<array<string,mixed>> raw booking rows, newest first
     */
    public function rowsFor(EmailAddress $email): array
    {
        global $wpdb;
        $table = BookingSchema::bookingsTable();
        return $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM {$table} WHERE LOWER(customer_email) = %s ORDER BY start_utc DESC, id DESC LIMIT 500",
            $email->value,
        ), ARRAY_A) ?: [];
    }

    /** @return array<string,mixed>|null the booking only when it belongs to this address */
    public function ownedRow(EmailAddress $email, int $id): ?array
    {
        global $wpdb;
        $table = BookingSchema::bookingsTable();
        $row = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table} WHERE id = %d AND LOWER(customer_email) = %s", $id, $email->value), ARRAY_A);
        return $row ?: null;
    }

    /** @return list<array<string,mixed>> what the app shows; never the token, phone or notes */
    public function viewsFor(EmailAddress $email, \DateTimeImmutable $now): array
    {
        return array_map(fn (array $row): array => $this->view($row, $now), $this->rowsFor($email));
    }

    /**
     * @param array<string,mixed> $row
     * @return array<string,mixed>
     */
    public function view(array $row, \DateTimeImmutable $now): array
    {
        $start = Clock::fromDb((string) $row['start_utc']);
        $end = Clock::fromDb((string) $row['end_utc']);
        $state = VisitState::of((string) $row['status'], $start, $end, $now);
        $serviceId = (int) $row['service_id'];
        $staffId = (int) $row['staff_id'];
        $upcoming = $state === VisitState::Upcoming;
        $price = SalonCatalogue::price($serviceId);
        $view = [
            'id' => (int) $row['id'],
            'service' => SalonCatalogue::name($serviceId),
            'staff' => SalonCatalogue::name($staffId),
            'start' => Clock::iso($start),
            'end' => Clock::iso($end),
            'state' => $state->value,
            'price' => $price,
            'points' => EarningPolicy::pointsFor((string) $row['status'], $end, $now, $price),
            'can_cancel' => $upcoming && CancellationPolicy::allows($start, $now),
            'service_id' => $serviceId, // for "Umów ponownie" in the app
            'staff_id' => $staffId,
        ];
        if ($upcoming) {
            $links = new CalendarLinks(VisitContext::calendarEvent($row));
            // The .ics address carries the booking token; it is shown only to the owner of the booking.
            $view['calendar'] = ['google' => $links->google(), 'outlook' => $links->outlook(), 'ics' => VisitContext::calendarUrl((string) $row['token'])];
        }
        return $view;
    }

    /** A planned or running visit blocks deleting the account: the salon still needs the contact. */
    public function hasUpcoming(EmailAddress $email, \DateTimeImmutable $now): bool
    {
        foreach ($this->rowsFor($email) as $row) {
            $state = VisitState::of((string) $row['status'], Clock::fromDb((string) $row['start_utc']), Clock::fromDb((string) $row['end_utc']), $now);
            if ($state === VisitState::Upcoming || $state === VisitState::InProgress) {
                return true;
            }
        }
        return false;
    }

    /**
     * Cancels through the A2 endpoint, so the A2 rules (deadline, slot release, `lumi_booking_cancelled`) apply unchanged.
     * The internal request gets a fresh REST nonce for the anonymous user, exactly as the A2 cancel page would send.
     */
    public function cancel(array $row): \WP_REST_Response|\WP_Error
    {
        $request = new \WP_REST_Request('POST', '/lumi/v1/bookings/' . $row['token'] . '/cancel');
        $request->set_header('X-WP-Nonce', wp_create_nonce('wp_rest'));
        $response = rest_do_request($request);
        if ($response->is_error()) {
            return $response->as_error();
        }
        return $response;
    }
}
