<?php

declare(strict_types=1);

namespace Lumi\Client\Wp\Api;

use Lumi\Client\Wp\Accounts;
use Lumi\Client\Wp\Anonymiser;
use Lumi\Client\Wp\Clock;
use Lumi\Client\Wp\Points;
use Lumi\Client\Wp\Push;
use Lumi\Client\Wp\Visits;

/** The customer's own data: export as JSON and deleting the account (GDPR). */
final class AccountRoutes
{
    public function __construct(
        private readonly CurrentCustomer $customer,
        private readonly Accounts $accounts,
        private readonly Visits $visits,
        private readonly Points $points,
        private readonly Push $push,
    ) {
    }

    public function register(Router $router): void
    {
        $router->add('GET', '/account/export', Access::Customer, $this->export(...));
        $router->add('DELETE', '/account', Access::Customer, $this->delete(...));
    }

    private function export(): \WP_REST_Response
    {
        $me = $this->customer->require();
        $now = Clock::now();
        $response = new \WP_REST_Response([
            'exported_at' => Clock::iso($now),
            'account' => CurrentCustomer::view($me),
            'visits' => $this->visits->viewsFor($this->customer->email(), $now),
            'points' => $this->points->view($me['id'], $now),
            'push_devices' => $this->push->count($me['id']),
        ]);
        $response->header('Content-Disposition', 'attachment; filename="studio-lumi-moje-dane.json"');
        return $response;
    }

    /** Deletes the account and anonymises the customer's past bookings (the salon keeps the counts, not the person). */
    private function delete(): \WP_REST_Response|\WP_Error
    {
        $me = $this->customer->require();
        if ($me['is_owner']) {
            return Errors::conflict('lumi_client_owner', 'Konta właścicielki nie można usunąć z aplikacji.');
        }
        $email = $this->customer->email();
        if ($this->visits->hasUpcoming($email, Clock::now())) {
            return Errors::conflict('lumi_client_upcoming', 'Masz zaplanowaną wizytę. Odwołaj ją albo zadzwoń do salonu, potem usuń konto.');
        }
        Anonymiser::bookings($email, $me['id']);
        $this->accounts->delete($me['id']);
        $this->customer->signOut();
        return new \WP_REST_Response(['deleted' => true]);
    }
}
