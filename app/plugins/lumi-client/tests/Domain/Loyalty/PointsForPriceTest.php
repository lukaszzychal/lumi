<?php

declare(strict_types=1);

namespace Lumi\Client\Tests\Domain\Loyalty;

use Lumi\Client\Domain\Loyalty\PointsForPrice;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PointsForPriceTest extends TestCase
{
    /** @return iterable<string,array{string,int}> */
    public static function prices(): iterable
    {
        yield 'from price' => ['od 120 zł', 120];
        yield 'plain price' => ['70 zł', 70];
        yield 'thousands with a space' => ['od 1 200 zł', 1200];
        yield 'thousands with a non-breaking space' => ["1\u{00A0}050 zł", 1050];
        yield 'grosze are dropped' => ['120,50 zł', 120];
        yield 'no number' => ['wycena w salonie', 0];
        yield 'empty' => ['', 0];
        yield 'first number of a range' => ['120–180 zł', 120];
    }

    #[DataProvider('prices')]
    public function test_one_point_per_zloty_of_the_catalogue_price(string $price, int $points): void
    {
        // Arrange, Act
        $result = PointsForPrice::fromPriceText($price);

        // Assert
        self::assertSame($points, $result);
    }
}
