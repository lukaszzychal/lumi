<?php

declare(strict_types=1);

namespace Lumi\Client\Wp\Api;

use Lumi\Client\Wp\Clock;
use Lumi\Client\Wp\Points;
use Lumi\Client\Wp\Visits;

/** The customer's visits from A2 and cancelling one through the A2 rules. */
final class VisitRoutes
{
    public function __construct(
        private readonly CurrentCustomer $customer,
        private readonly Visits $visits,
        private readonly Points $points,
    ) {
    }

    public function register(Router $router): void
    {
        $router->add('GET', '/visits', Access::Customer, $this->list(...));
        $router->add('POST', '/visits/(?P<id>\d+)/cancel', Access::Customer, $this->cancel(...));
    }

    private function list(): \WP_REST_Response
    {
        $now = Clock::now();
        // A GET that writes: points for a visit that just ended show at once, without waiting for the hourly job.
        $this->points->sync($this->customer->id(), $this->customer->email(), $now);
        return new \WP_REST_Response(['visits' => $this->visits->viewsFor($this->customer->email(), $now)]);
    }

    private function cancel(\WP_REST_Request $r): \WP_REST_Response|\WP_Error
    {
        $email = $this->customer->email();
        $row = $this->visits->ownedRow($email, (int) $r['id']);
        if ($row === null) {
            return Errors::notFound('Nie znaleziono wizyty.'); // same answer for "not yours" and "does not exist"
        }
        $result = $this->visits->cancel($row);
        if ($result instanceof \WP_Error) {
            return $result;
        }
        $fresh = $this->visits->ownedRow($email, (int) $row['id']) ?? $row;
        return new \WP_REST_Response(['visit' => $this->visits->view($fresh, Clock::now())]);
    }
}
