<?php

declare(strict_types=1);

namespace Lumi\Booking\Tests\Wp;

use Lumi\Booking\Wp\AdminRest;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PhoneMaskTest extends TestCase
{
    /** @return iterable<string,array{string,string}> */
    public static function phones(): iterable
    {
        yield 'international' => ['+48 600 100 203', '••• 203'];
        yield 'plain digits' => ['600100203', '••• 203'];
        yield 'brackets and dashes' => ['(22) 600-10-07', '••• 007'];
        yield 'empty' => ['', '•••'];
    }

    #[DataProvider('phones')]
    public function testOnlyTheLastThreeDigitsStayVisible(string $phone, string $masked): void
    {
        self::assertSame($masked, AdminRest::maskPhone($phone));
    }
}
