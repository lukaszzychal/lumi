<?php

declare(strict_types=1);

namespace Lumi\Client\Domain\Auth;

/** Opaque session token: 256 random bits for the cookie, only its SHA-256 in the database. */
final class SessionToken
{
    public const TTL_DAYS = 30;

    public static function generate(): string
    {
        return bin2hex(random_bytes(32));
    }

    public static function hash(string $token): ?string
    {
        return preg_match('/^[0-9a-f]{64}$/', $token) === 1 ? hash('sha256', $token) : null;
    }
}
