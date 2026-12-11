<?php

declare(strict_types=1);

namespace Lumi\Client\Wp;

use Lumi\Client\Wp\Api\AccountRoutes;
use Lumi\Client\Wp\Api\AuthRoutes;
use Lumi\Client\Wp\Api\BookingRoutes;
use Lumi\Client\Wp\Api\CurrentCustomer;
use Lumi\Client\Wp\Api\NotificationRoutes;
use Lumi\Client\Wp\Api\OwnerRoutes;
use Lumi\Client\Wp\Api\PointsRoutes;
use Lumi\Client\Wp\Api\Router;
use Lumi\Client\Wp\Api\VisitRoutes;

/** The customer app API (lumi-client/v1): builds the adapters once and lets each feature register its routes. */
final class Rest
{
    public static function register(): void
    {
        add_action('rest_api_init', static function (): void {
            $accounts = new Accounts();
            $visits = new Visits();
            $points = new Points($visits);
            $push = new Push();
            $customer = new CurrentCustomer(new Sessions(), $accounts);
            $router = new Router($customer);

            (new AuthRoutes($customer, $accounts, new LoginCodes()))->register($router);
            (new VisitRoutes($customer, $visits, $points))->register($router);
            (new BookingRoutes($customer, new Booking(), $visits))->register($router);
            (new PointsRoutes($customer, $points))->register($router);
            (new NotificationRoutes($customer, $accounts, $push))->register($router);
            (new AccountRoutes($customer, $accounts, $visits, $points, $push))->register($router);
            (new OwnerRoutes(new Stats()))->register($router);
        });
    }
}
