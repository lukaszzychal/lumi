<?php

declare(strict_types=1);

namespace Lumi\Client\Wp;

use Lumi\Booking\Wp\Catalog;

/** Names and prices from the A2 catalogue (services and staff are A2 posts); bookings only store their ids. */
final class SalonCatalogue
{
    /** Price as the salon writes it, e.g. "od 120 zł". */
    public static function price(int $serviceId): string
    {
        return (string) get_post_meta($serviceId, Catalog::META_PRICE, true);
    }

    /** Name of a service or a person. */
    public static function name(int $postId): string
    {
        return (string) get_post_field('post_title', $postId, 'raw');
    }
}
