<?php

declare(strict_types=1);

namespace Lumi\Client\Tests\Domain\Auth;

use Lumi\Client\Domain\Auth\CodeCheck;
use Lumi\Client\Domain\Auth\EmailAddress;
use Lumi\Client\Domain\Auth\LoginCode;
use Lumi\Client\Domain\Auth\SessionToken;
use PHPUnit\Framework\TestCase;

final class LoginCodeTest extends TestCase
{
    private const SECRET = 'test-secret-test-secret-test-secret-0001';

    private static function now(): \DateTimeImmutable
    {
        return new \DateTimeImmutable('2026-12-10 12:00:00', new \DateTimeZone('UTC'));
    }

    private static function email(string $value = 'anna@example.com'): EmailAddress
    {
        $email = EmailAddress::parse($value);
        self::assertNotNull($email);
        return $email;
    }

    public function test_the_code_has_six_digits_including_leading_zeros_and_is_stored_only_as_a_hash(): void
    {
        // Arrange, Act
        [$plain, $code] = LoginCode::issue(self::email(), self::SECRET, self::now(), static fn (): int => 42);

        // Assert
        self::assertSame('000042', $plain);
        self::assertStringNotContainsString('000042', $code->hash);
        self::assertEquals(self::now()->modify('+10 minutes'), $code->expiresAt);
    }

    public function test_the_right_code_is_valid_also_with_spaces(): void
    {
        [$plain, $code] = LoginCode::issue(self::email(), self::SECRET, self::now(), static fn (): int => 123456);

        self::assertSame(CodeCheck::Valid, $code->check(self::email(), $plain, self::SECRET, self::now()));
        self::assertSame(CodeCheck::Valid, $code->check(self::email(), '123 456', self::SECRET, self::now()));
    }

    public function test_a_code_for_one_address_does_not_open_another(): void
    {
        [$plain, $code] = LoginCode::issue(self::email(), self::SECRET, self::now(), static fn (): int => 123456);

        self::assertSame(CodeCheck::Wrong, $code->check(self::email('eva@example.com'), $plain, self::SECRET, self::now()));
    }

    public function test_wrong_and_malformed_codes_are_wrong(): void
    {
        [, $code] = LoginCode::issue(self::email(), self::SECRET, self::now(), static fn (): int => 123456);

        self::assertSame(CodeCheck::Wrong, $code->check(self::email(), '654321', self::SECRET, self::now()));
        self::assertSame(CodeCheck::Wrong, $code->check(self::email(), '12345', self::SECRET, self::now()));
        self::assertSame(CodeCheck::Wrong, $code->check(self::email(), "123456' OR 1=1", self::SECRET, self::now()));
    }

    public function test_the_code_expires_after_ten_minutes(): void
    {
        [$plain, $code] = LoginCode::issue(self::email(), self::SECRET, self::now(), static fn (): int => 123456);

        self::assertSame(CodeCheck::Valid, $code->check(self::email(), $plain, self::SECRET, self::now()->modify('+9 minutes 59 seconds')));
        self::assertSame(CodeCheck::Expired, $code->check(self::email(), $plain, self::SECRET, self::now()->modify('+10 minutes')));
    }

    public function test_the_fifth_try_still_counts_and_the_sixth_is_refused_even_with_the_right_code(): void
    {
        [$plain, $code] = LoginCode::issue(self::email(), self::SECRET, self::now(), static fn (): int => 123456);
        $fifth = new LoginCode($code->hash, $code->expiresAt, attempts: LoginCode::MAX_ATTEMPTS);
        $sixth = new LoginCode($code->hash, $code->expiresAt, attempts: LoginCode::MAX_ATTEMPTS + 1);

        self::assertSame(CodeCheck::Valid, $fifth->check(self::email(), $plain, self::SECRET, self::now()));
        self::assertSame(CodeCheck::TooManyAttempts, $sixth->check(self::email(), $plain, self::SECRET, self::now()));
    }

    public function test_a_short_secret_is_a_configuration_error(): void
    {
        $this->expectException(\LogicException::class);
        LoginCode::issue(self::email(), 'short', self::now());
    }

    public function test_email_addresses_are_normalised_and_validated(): void
    {
        self::assertSame('anna@example.com', EmailAddress::parse('  Anna@Example.COM ')?->value);
        self::assertNull(EmailAddress::parse('not-an-address'));
        self::assertNull(EmailAddress::parse(''));
        self::assertNull(EmailAddress::parse(str_repeat('a', 190) . '@example.com'));
    }

    public function test_session_tokens_are_random_and_only_well_formed_tokens_are_hashed(): void
    {
        $a = SessionToken::generate();
        self::assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $a);
        self::assertNotSame($a, SessionToken::generate());
        self::assertSame(hash('sha256', $a), SessionToken::hash($a));
        self::assertNull(SessionToken::hash('abc'));
        self::assertNull(SessionToken::hash(str_repeat('z', 64)));
    }
}
