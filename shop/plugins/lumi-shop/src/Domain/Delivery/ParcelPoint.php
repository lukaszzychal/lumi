<?php

declare(strict_types=1);

namespace Lumi\Shop\Domain\Delivery;

/** A parcel locker the customer can pick, mapped from the carrier's public points API. */
final class ParcelPoint
{
    public function __construct(
        public readonly string $code,
        public readonly string $address,
        public readonly string $hint,
        public readonly string $hours,
        public readonly ?int $distanceMeters,
    ) {
    }

    /** @param array<string,mixed> $item one entry of the API's `items` (or a single point response) */
    public static function fromApi(array $item): ?self
    {
        $code = PointQuery::code((string) ($item['name'] ?? ''));
        $types = (array) ($item['type'] ?? []);
        if ($code === null || ($item['status'] ?? '') !== 'Operating' || !in_array('parcel_locker', $types, true)) {
            return null;
        }
        $address = (array) ($item['address'] ?? []);
        $hours = trim((string) ($item['opening_hours'] ?? ''));
        return new self(
            $code->value,
            implode(', ', array_filter([trim((string) ($address['line1'] ?? '')), trim((string) ($address['line2'] ?? ''))])),
            trim((string) ($item['location_description'] ?? '')),
            $hours === '24/7' ? 'całą dobę' : $hours,
            isset($item['distance']) && is_numeric($item['distance']) ? (int) $item['distance'] : null,
        );
    }

    /**
     * The API answers errors with HTTP 200 and an error body, so an unexpected shape simply means "no points".
     * @param array<string,mixed> $response
     * @return list<self>
     */
    public static function listFromApi(array $response, int $limit = 5): array
    {
        $points = [];
        foreach ((array) ($response['items'] ?? []) as $item) {
            $point = is_array($item) ? self::fromApi($item) : null;
            if ($point !== null && !isset($points[$point->code])) {
                $points[$point->code] = $point;
            }
            if (count($points) >= $limit) {
                break;
            }
        }
        return array_values($points);
    }

    /** @return array{code:string,address:string,hint:string,hours:string,distance:?int} */
    public function toArray(): array
    {
        return ['code' => $this->code, 'address' => $this->address, 'hint' => $this->hint, 'hours' => $this->hours, 'distance' => $this->distanceMeters];
    }

    /** @param array<string,mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self((string) $data['code'], (string) $data['address'], (string) $data['hint'], (string) $data['hours'], isset($data['distance']) ? (int) $data['distance'] : null);
    }
}
