<?php

declare(strict_types=1);

namespace Lumi\Client\Tests\Domain\Auth;

use Lumi\Client\Domain\Auth\EmailAddress;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class EmailAddressTest extends TestCase
{
    public function test_addresses_are_compared_without_case_and_spaces(): void
    {
        self::assertSame('ola@example.com', EmailAddress::parse('  Ola@Example.COM ')?->value);
    }

    public function test_invalid_or_too_long_addresses_are_refused(): void
    {
        self::assertNull(EmailAddress::parse('nie-adres'));
        self::assertNull(EmailAddress::parse(str_repeat('a', EmailAddress::MAX_LENGTH) . '@example.com'));
    }

    /** @return iterable<string,array{string,bool}> */
    public static function domains(): iterable
    {
        yield 'demo salon' => ['klientka@lumi.example', true];
        yield 'example.com' => ['ola@example.com', true];
        yield 'example.org' => ['ola@example.org', true];
        yield 'example.net' => ['ola@example.net', true];
        yield 'subdomain of example.com' => ['ola@mail.example.com', true];
        yield '.invalid' => ['history1@example.invalid', true];
        yield '.test' => ['ola@salon.test', true];
        yield 'real provider' => ['ola@gmail.com', false];
        yield 'look-alike' => ['ola@example.com.pl', false];
        yield 'look-alike prefix' => ['ola@notexample.com', false];
    }

    #[DataProvider('domains')]
    public function test_only_reserved_example_domains_count_as_demo_addresses(string $address, bool $reserved): void
    {
        self::assertSame($reserved, EmailAddress::parse($address)?->isReservedForExamples());
    }
}
