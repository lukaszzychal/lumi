<?php

declare(strict_types=1);

namespace Lumi\Client\Wp\Api;

use Lumi\Client\Domain\Loyalty\NotEnoughPoints;
use Lumi\Client\Domain\Loyalty\RewardCatalogue;
use Lumi\Client\Wp\Clock;
use Lumi\Client\Wp\Points;

/** Points balance, history and rewards (ADR 0004). */
final class PointsRoutes
{
    public function __construct(private readonly CurrentCustomer $customer, private readonly Points $points)
    {
    }

    public function register(Router $router): void
    {
        $router->add('GET', '/points', Access::Customer, $this->show(...));
        $router->add('POST', '/points/redeem', Access::Customer, $this->redeem(...));
    }

    private function show(): \WP_REST_Response
    {
        $now = Clock::now();
        $id = $this->customer->id();
        $this->points->sync($id, $this->customer->email(), $now); // see VisitRoutes::list: points show at once
        return new \WP_REST_Response($this->points->view($id, $now));
    }

    private function redeem(\WP_REST_Request $r): \WP_REST_Response|\WP_Error
    {
        $reward = RewardCatalogue::find((string) ($r->get_json_params()['reward'] ?? ''));
        if ($reward === null) {
            return Errors::invalid('Nie ma takiej nagrody.');
        }
        $now = Clock::now();
        $id = $this->customer->id();
        $this->points->sync($id, $this->customer->email(), $now);
        try {
            $result = $this->points->redeem($id, $reward, $now);
        } catch (NotEnoughPoints $e) {
            return Errors::conflict('lumi_client_points', "Masz {$e->balance} pkt, ta nagroda kosztuje {$e->cost} pkt.");
        }
        return new \WP_REST_Response(['code' => $result['code'], 'reward' => $reward->name] + $this->points->view($id, $now), 201);
    }
}
