<?php

declare(strict_types=1);

namespace Lumi\Shop\Tests\Domain\Delivery;

use Lumi\Shop\Domain\Delivery\ParcelPoint;
use PHPUnit\Framework\TestCase;

final class ParcelPointTest extends TestCase
{
    /** @return array<string,mixed> */
    private static function item(array $override = []): array
    {
        return array_merge([
            'name' => 'WAW171M',
            'type' => ['parcel_locker'],
            'status' => 'Operating',
            'location_description' => 'Hotel Gromada',
            'opening_hours' => '24/7',
            'distance' => 263,
            'address' => ['line1' => 'pl. Powstańców Warszawy 2A', 'line2' => '00-030 Warszawa'],
        ], $override);
    }

    public function testMapsAnOperatingLockerFromTheApi(): void
    {
        $point = ParcelPoint::fromApi(self::item());
        self::assertNotNull($point);
        self::assertSame('WAW171M', $point->code);
        self::assertSame('pl. Powstańców Warszawy 2A, 00-030 Warszawa', $point->address);
        self::assertSame('Hotel Gromada', $point->hint);
        self::assertSame('całą dobę', $point->hours);
        self::assertSame(263, $point->distanceMeters);
    }

    public function testKeepsOtherOpeningHoursAsGiven(): void
    {
        self::assertSame('pn-pt 8-20', ParcelPoint::fromApi(self::item(['opening_hours' => 'pn-pt 8-20']))?->hours);
    }

    public function testSkipsPointsThatAreNotWorkingLockers(): void
    {
        self::assertNull(ParcelPoint::fromApi(self::item(['status' => 'Created'])), 'not yet in service');
        self::assertNull(ParcelPoint::fromApi(self::item(['status' => 'Disabled'])));
        self::assertNull(ParcelPoint::fromApi(self::item(['type' => ['pop']])), 'a shop counter, not a locker');
        self::assertNull(ParcelPoint::fromApi(self::item(['name' => '../x'])), 'unexpected code');
        self::assertNull(ParcelPoint::fromApi(['status' => 404, 'key' => 'point_not_found']), 'error body with HTTP 200');
    }

    public function testListKeepsOnlyUsableLockersUpToTheLimit(): void
    {
        $response = ['items' => [
            self::item(['name' => 'WAW1M']),
            self::item(['name' => 'WAW2M', 'status' => 'Created']),
            self::item(['name' => 'WAW3M']),
            self::item(['name' => 'WAW3M']),
            self::item(['name' => 'WAW4M']),
        ]];
        $codes = array_map(static fn (ParcelPoint $p): string => $p->code, ParcelPoint::listFromApi($response, 2));
        self::assertSame(['WAW1M', 'WAW3M'], $codes);
    }

    public function testListIsEmptyForAnErrorBody(): void
    {
        self::assertSame([], ParcelPoint::listFromApi(['status' => 404, 'key' => 'point_not_found']));
        self::assertSame([], ParcelPoint::listFromApi([]));
    }

    public function testRoundTripsThroughAnArrayForTheCache(): void
    {
        $point = ParcelPoint::fromApi(self::item());
        self::assertEquals($point, ParcelPoint::fromArray($point->toArray()));
    }
}
