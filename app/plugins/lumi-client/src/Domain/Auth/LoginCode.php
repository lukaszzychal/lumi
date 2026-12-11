<?php

declare(strict_types=1);

namespace Lumi\Client\Domain\Auth;

/**
 * A one-time 6-digit login code (ADR 0003). Only its keyed hash is stored; it lives ten minutes and allows five tries.
 * The hash binds the code to the address, so a code sent to one address never opens another.
 */
final readonly class LoginCode
{
    public const DIGITS = 6;
    public const TTL_MINUTES = 10;
    public const MAX_ATTEMPTS = 5;

    /** @param int $attempts tries so far, this one included: the store counts a try before it is checked */
    public function __construct(
        public string $hash,
        public \DateTimeImmutable $expiresAt,
        public int $attempts = 0,
    ) {
    }

    /** @return array{0:string,1:self} the plain code for the e-mail and what is stored */
    public static function issue(EmailAddress $email, string $secret, \DateTimeImmutable $now, ?callable $randomInt = null): array
    {
        $randomInt ??= random_int(...);
        $code = str_pad((string) $randomInt(0, 10 ** self::DIGITS - 1), self::DIGITS, '0', STR_PAD_LEFT);
        return [$code, new self(self::hashFor($email, $code, $secret), $now->modify('+' . self::TTL_MINUTES . ' minutes'))];
    }

    public static function hashFor(EmailAddress $email, string $code, string $secret): string
    {
        if (strlen($secret) < 32) {
            throw new \LogicException('The login code secret must have at least 32 characters.');
        }
        return hash_hmac('sha256', $email->value . '|' . $code, $secret);
    }

    /** The attempt counts even when it is wrong; the caller stores the increment before answering. */
    public function check(EmailAddress $email, string $candidate, string $secret, \DateTimeImmutable $now): CodeCheck
    {
        if ($this->attempts > self::MAX_ATTEMPTS) {
            return CodeCheck::TooManyAttempts;
        }
        if ($now >= $this->expiresAt) {
            return CodeCheck::Expired;
        }
        $candidate = preg_replace('/\s+/', '', $candidate) ?? '';
        if (preg_match('/^\d{' . self::DIGITS . '}$/', $candidate) !== 1) {
            return CodeCheck::Wrong;
        }
        return hash_equals($this->hash, self::hashFor($email, $candidate, $secret)) ? CodeCheck::Valid : CodeCheck::Wrong;
    }
}
