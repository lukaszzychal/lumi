<?php

declare(strict_types=1);

namespace Lumi\Client\Wp\Api;

use Lumi\Client\Wp\Clock;
use Lumi\Client\Wp\Stats;

/** Aggregated statistics for the salon owner, without personal data. */
final class OwnerRoutes
{
    private const RANGES = [4, 8, 12];

    public function __construct(private readonly Stats $stats)
    {
    }

    public function register(Router $router): void
    {
        $router->add('GET', '/owner/stats', Access::Owner, $this->stats(...));
    }

    private function stats(\WP_REST_Request $r): \WP_REST_Response|\WP_Error
    {
        $weeks = (int) ($r->get_param('weeks') ?? 8);
        if (!in_array($weeks, self::RANGES, true)) {
            return Errors::invalid('Zakres: 4, 8 albo 12 tygodni.');
        }
        return new \WP_REST_Response($this->stats->compute($weeks, Clock::now()));
    }
}
