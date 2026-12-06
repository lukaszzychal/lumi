<?php

declare(strict_types=1);

namespace Lumi\Shop\Domain\GiftCard;

/**
 * Gift card code (ADR 0003): 80 random bits as 16 characters of Crockford's base32 (no I, L, O, U, so codes are
 * easy to read aloud and type). Only a keyed hash and the last four characters are ever stored.
 */
final class GiftCardCode
{
    private const ALPHABET = '0123456789ABCDEFGHJKMNPQRSTVWXYZ';
    private const LENGTH = 16;
    private const PREFIX = 'LUMI';

    private function __construct(public readonly string $value)
    {
    }

    /** @param (callable(int):string)|null $randomBytes for tests; defaults to random_bytes */
    public static function generate(?callable $randomBytes = null): self
    {
        $bytes = ($randomBytes ?? 'random_bytes')(10);
        $bits = '';
        foreach (str_split($bytes) as $byte) {
            $bits .= str_pad(decbin(ord($byte)), 8, '0', STR_PAD_LEFT);
        }
        $value = '';
        foreach (str_split($bits, 5) as $chunk) {
            $value .= self::ALPHABET[bindec($chunk)];
        }
        return new self($value);
    }

    /** What a person typed: any case, spaces, dashes, with or without the LUMI prefix; O read as 0, I and L as 1. */
    public static function parse(string $typed): ?self
    {
        $clean = strtoupper((string) preg_replace('/[\s-]+/', '', $typed));
        if (strlen($clean) === self::LENGTH + strlen(self::PREFIX) && str_starts_with($clean, self::PREFIX)) {
            $clean = substr($clean, strlen(self::PREFIX));
        }
        $clean = strtr($clean, ['O' => '0', 'I' => '1', 'L' => '1']);
        if (strlen($clean) !== self::LENGTH || strspn($clean, self::ALPHABET) !== self::LENGTH) {
            return null;
        }
        return new self($clean);
    }

    public function printable(): string
    {
        return self::PREFIX . '-' . implode('-', str_split($this->value, 4));
    }

    /** Keyed hash for storage and lookup; the secret lives outside the database. */
    public function hash(string $secret): string
    {
        if ($secret === '') {
            throw new \InvalidArgumentException('A secret is required to hash gift card codes.');
        }
        return hash_hmac('sha256', $this->value, $secret);
    }

    public function lastFour(): string
    {
        return substr($this->value, -4);
    }
}
