<?php

declare(strict_types=1);

namespace Lumi\Booking\Tests\Wp;

use Lumi\Booking\Wp\AdminRest;
use Lumi\Booking\Wp\DemoBookings;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ContactMaskTest extends TestCase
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

    /** @return iterable<string,array{string,string}> */
    public static function emails(): iterable
    {
        yield 'ordinary' => ['anna@example.com', 'a•••@example.com'];
        yield 'one letter' => ['a@example.com', 'a•••@example.com'];
        yield 'no local part' => ['@example.com', '•••'];
        yield 'not an address' => ['anna', '•••'];
    }

    #[DataProvider('emails')]
    public function testOnlyTheFirstLetterAndDomainStayVisible(string $email, string $masked): void
    {
        self::assertSame($masked, AdminRest::maskEmail($email));
    }

    public function testOnlyExactSeedAddressesCountAsSamples(): void
    {
        self::assertTrue(DemoBookings::isSample(DemoBookings::email(7)));
        foreach (['demo@example.invalid', 'xdemo7@example.invalid', 'demo7@example.invalid.com', 'anna@example.com', "demo7@example.invalid\n"] as $other) {
            self::assertFalse(DemoBookings::isSample($other), $other);
        }
    }
}
