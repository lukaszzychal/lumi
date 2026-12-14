<?php

declare(strict_types=1);

namespace Lumi\Client\Wp\Api;

use Lumi\Client\Domain\Booking\BookingWeek;
use Lumi\Client\Wp\Booking;
use Lumi\Client\Wp\Clock;
use Lumi\Client\Wp\RateLimit;
use Lumi\Client\Wp\Visits;

/** Booking in the app on the A2 booking core (ADR 0007). */
final class BookingRoutes
{
    private const BOOKINGS_PER_ACCOUNT = 10; // same as the A2 limit per address

    public function __construct(
        private readonly CurrentCustomer $customer,
        private readonly Booking $booking,
        private readonly Visits $visits,
    ) {
    }

    public function register(Router $router): void
    {
        $router->add('GET', '/booking/services', Access::Customer, $this->services(...));
        $router->add('GET', '/booking/services/(?P<id>\d+)/staff', Access::Customer, $this->staff(...));
        $router->add('GET', '/booking/week', Access::Customer, $this->week(...));
        $router->add('POST', '/booking', Access::Customer, $this->book(...));
    }

    private function services(): \WP_REST_Response
    {
        $email = $this->customer->email();
        return new \WP_REST_Response([
            'services' => $this->booking->services(),
            'profile' => Booking::profile($email, $this->visits->rowsFor($email)),
        ]);
    }

    private function staff(\WP_REST_Request $r): \WP_REST_Response|\WP_Error
    {
        $staff = $this->booking->staff((int) $r['id']);
        return $staff === null ? Errors::notFound('Nie ma takiej usługi.') : new \WP_REST_Response(['staff' => $staff]);
    }

    private function week(\WP_REST_Request $r): \WP_REST_Response|\WP_Error
    {
        $positive = ['options' => ['min_range' => 1]];
        $service = filter_var($r['service'], FILTER_VALIDATE_INT, $positive);
        $staff = $r['staff'] === 'any' ? null : filter_var($r['staff'], FILTER_VALIDATE_INT, $positive);
        $week = filter_var($r['week'] ?? 0, FILTER_VALIDATE_INT);
        if ($service === false || $staff === false || $week === false) {
            return Errors::invalid('Wybierz usługę, osobę i tydzień.');
        }
        $days = $this->booking->week($service, $staff, $week);
        return $days === null
            ? Errors::notFound('Nie ma takiej usługi, osoby albo tygodnia.')
            : new \WP_REST_Response(['week' => $week, 'last_week' => BookingWeek::MAX_WEEKS - 1, 'days' => $days]);
    }

    private function book(\WP_REST_Request $r): \WP_REST_Response|\WP_Error
    {
        if (!RateLimit::allow('booking', (string) $this->customer->id(), self::BOOKINGS_PER_ACCOUNT)) {
            return Errors::rateLimited();
        }
        $row = $this->booking->book($this->customer->email(), (array) $r->get_json_params());
        if ($row instanceof \WP_Error) {
            return $row; // the A2 answer as it is: status, message and field errors
        }
        return new \WP_REST_Response(['visit' => $this->visits->view($row, Clock::now())], 201);
    }
}
