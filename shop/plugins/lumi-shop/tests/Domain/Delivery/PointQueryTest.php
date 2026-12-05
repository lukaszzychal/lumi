<?php

declare(strict_types=1);

namespace Lumi\Shop\Tests\Domain\Delivery;

use Lumi\Shop\Domain\Delivery\PointQuery;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PointQueryTest extends TestCase
{
    /** @return iterable<string,array{string,string}> */
    public static function postcodes(): iterable
    {
        yield 'with dash' => ['00-001', '00-001'];
        yield 'without dash' => ['00001', '00-001'];
        yield 'spaces around' => ['  02-495 ', '02-495'];
    }

    #[DataProvider('postcodes')]
    public function testRecognisesAPolishPostcode(string $input, string $expected): void
    {
        $query = PointQuery::parse($input);
        self::assertNotNull($query);
        self::assertTrue($query->isPostcode());
        self::assertSame($expected, $query->value);
    }

    /** @return iterable<string,array{string,string}> */
    public static function codes(): iterable
    {
        yield 'typical locker' => ['WAW171M', 'WAW171M'];
        yield 'lower case' => ['waw78h', 'WAW78H'];
        yield 'four letters' => ['PNET0900', 'PNET0900'];
        yield 'spaces' => [' KRA01M ', 'KRA01M'];
    }

    #[DataProvider('codes')]
    public function testRecognisesALockerCode(string $input, string $expected): void
    {
        $query = PointQuery::parse($input);
        self::assertNotNull($query);
        self::assertFalse($query->isPostcode());
        self::assertSame($expected, $query->value);
    }

    /** @return iterable<string,array{string}> */
    public static function rejected(): iterable
    {
        yield 'empty' => [''];
        yield 'city name' => ['Warszawa'];
        yield 'short postcode' => ['00-01'];
        yield 'postcode with letters' => ['0O-001'];
        yield 'digits only, too long' => ['123456'];
        yield 'injection attempt' => ['WAW1M&status=All'];
        yield 'path traversal' => ['../WAW1M'];
        yield 'too long code' => ['ABCDEFGH123456'];
        yield 'no digits' => ['WAWM'];
    }

    #[DataProvider('rejected')]
    public function testRejectsEverythingElse(string $input): void
    {
        self::assertNull(PointQuery::parse($input));
    }
}
