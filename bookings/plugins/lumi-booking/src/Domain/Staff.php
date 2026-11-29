<?php

declare(strict_types=1);

namespace Lumi\Booking\Domain;

final readonly class Staff
{
    /** @param list<int> $serviceIds usługi, które ta osoba wykonuje */
    public function __construct(
        public int $id,
        public string $name,
        public array $serviceIds,
    ) {
    }

    public function performs(Service $service): bool
    {
        return in_array($service->id, $this->serviceIds, true);
    }
}
