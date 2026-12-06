<?php

declare(strict_types=1);

namespace Lumi\Shop\Tests\Domain\GiftCard;

use Lumi\Shop\Domain\GiftCard\ServicePrice;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ServicePriceTest extends TestCase
{
    /** @return iterable<string,array{string,?int}> */
    public static function labels(): iterable
    {
        yield '"from" price' => ['od 120 zł', 12000];
        yield 'fixed price' => ['70 zł', 7000];
        yield 'with grosze' => ['od 99,50 zł', 9950];
        yield 'with a dot and one digit' => ['89.5 zł', 8950];
        yield 'non-breaking spaces and thousands' => ["od 1\u{00A0}200 zł", 120000];
        yield 'no amount' => ['wycena w salonie', null];
        yield 'empty' => ['', null];
        yield 'zero' => ['0 zł', null];
    }

    #[DataProvider('labels')]
    public function testReadsTheAmountFromThePriceLabel(string $label, ?int $grosze): void
    {
        self::assertSame($grosze, ServicePrice::fromLabel($label));
    }

    public function testFormatsGroszeForPeople(): void
    {
        self::assertSame("120,00\u{00A0}zł", ServicePrice::format(12000));
        self::assertSame("1\u{00A0}200,50\u{00A0}zł", ServicePrice::format(120050));
    }

    /** @return iterable<string,array{string,?int}> */
    public static function typedAmounts(): iterable
    {
        yield 'whole' => ['140', 14000];
        yield 'comma' => ['140,50', 14050];
        yield 'dot' => ['140.5', 14050];
        yield 'with currency' => ['140 zł', 14000];
        yield 'negative' => ['-10', null];
        yield 'letters' => ['abc', null];
        yield 'too many decimals' => ['1,234', null];
        yield 'too large' => ['100000', null];
    }

    #[DataProvider('typedAmounts')]
    public function testParsesAnAmountTypedByTheSalon(string $typed, ?int $grosze): void
    {
        self::assertSame($grosze, ServicePrice::fromTyped($typed));
    }
}
