<?php

declare(strict_types=1);

namespace Lumi\Shop\Domain\Delivery;

/** Delivery options of the shop. The value is the WooCommerce shipping method id. */
enum DeliveryMethod: string
{
    case ParcelLocker = 'lumi_parcel_locker';
    case Courier = 'flat_rate';
    case SalonPickup = 'local_pickup';

    public function needsParcelPoint(): bool
    {
        return $this === self::ParcelLocker;
    }
}
