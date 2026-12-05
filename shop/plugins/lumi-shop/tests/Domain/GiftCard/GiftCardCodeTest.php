<?php

declare(strict_types=1);

namespace Lumi\Shop\Tests\Domain\GiftCard;

use Lumi\Shop\Domain\GiftCard\GiftCardCode;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class GiftCardCodeTest extends TestCase
{
    public function testGeneratesSixteenReadableCharactersInFourGroups(): void
    {
        $code = GiftCardCode::generate();
        self::assertMatchesRegularExpression('/^LUMI-[0-9A-HJKMNP-TV-Z]{4}(-[0-9A-HJKMNP-TV-Z]{4}){3}$/', $code->printable());
        self::assertNotSame($code->printable(), GiftCardCode::generate()->printable());
    }

    public function testUsesEightyBitsOfRandomness(): void
    {
        $asked = 0;
        GiftCardCode::generate(static function (int $bytes) use (&$asked): string {
            $asked = $bytes;
            return str_repeat("\xff", $bytes);
        });
        self::assertSame(10, $asked);
    }

    public function testSameBytesGiveTheSameCode(): void
    {
        $bytes = static fn (int $n): string => substr("\x00\x01\x02\x03\x04\x05\x06\x07\x08\x09", 0, $n);
        self::assertSame('LUMI-000G-40R4-0M30-E209', GiftCardCode::generate($bytes)->printable());
    }

    /** @return iterable<string,array{string}> */
    public static function typedVariants(): iterable
    {
        yield 'as printed' => ['LUMI-7K2M-9QXD-4T8R-W3HC'];
        yield 'lower case, no dashes' => ['lumi7k2m9qxd4t8rw3hc'];
        yield 'without prefix, spaces' => [' 7K2M 9QXD 4T8R W3HC '];
    }

    #[DataProvider('typedVariants')]
    public function testUnderstandsHowPeopleTypeACode(string $typed): void
    {
        self::assertSame('7K2M9QXD4T8RW3HC', GiftCardCode::parse($typed)?->value);
    }

    public function testMapsLookAlikeLetters(): void
    {
        self::assertSame('1010000000000001', GiftCardCode::parse('IOLO-0000-0000-000L')?->value);
    }

    /** @return iterable<string,array{string}> */
    public static function rejected(): iterable
    {
        yield 'empty' => [''];
        yield 'too short' => ['LUMI-7K2M-9QXD-4T8R'];
        yield 'too long' => ['LUMI-7K2M-9QXD-4T8R-W3HC-A'];
        yield 'letter U is not used' => ['LUMI-7K2M-9QXD-4T8R-W3HU'];
        yield 'other characters' => ['LUMI-7K2M-9QXD-4T8R-W3H!'];
    }

    #[DataProvider('rejected')]
    public function testRejectsMalformedCodes(string $typed): void
    {
        self::assertNull(GiftCardCode::parse($typed));
    }

    public function testStoresOnlyAKeyedHashAndTheLastFour(): void
    {
        $code = GiftCardCode::parse('LUMI-7K2M-9QXD-4T8R-W3HC');
        $hash = $code->hash('secret-one');
        self::assertSame(64, strlen($hash));
        self::assertStringNotContainsString('7K2M', $hash);
        self::assertNotSame($hash, $code->hash('secret-two'), 'a different secret gives a different hash');
        self::assertSame($hash, GiftCardCode::parse('lumi 7k2m 9qxd 4t8r w3hc')->hash('secret-one'));
        self::assertSame('W3HC', $code->lastFour());
    }

    public function testRefusesAnEmptySecret(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        GiftCardCode::parse('LUMI-7K2M-9QXD-4T8R-W3HC')->hash('');
    }
}
