<?php

declare(strict_types=1);

namespace Lumi\Shop\Domain\Withdrawal;

/**
 * Link to step 2 of the withdrawal (ADR 0006): signed with the shop's key over the order, the buyer's e-mail and
 * the expiry, so knowing an order number is not enough to see the order, and the link cannot be extended or moved.
 */
final class WithdrawalLink
{
    public const VALID_SECONDS = 86400;

    /** @return array{expires:int,signature:string} */
    public static function sign(int $orderId, string $email, int $now, string $secret): array
    {
        $expires = $now + self::VALID_SECONDS;
        return ['expires' => $expires, 'signature' => self::signature($orderId, $email, $expires, $secret)];
    }

    /** A link valid until a given moment (e.g. in the order e-mail, for the whole withdrawal period). @return array{expires:int,signature:string} */
    public static function signUntil(int $orderId, string $email, int $expires, string $secret): array
    {
        return ['expires' => $expires, 'signature' => self::signature($orderId, $email, $expires, $secret)];
    }

    public static function verify(int $orderId, string $email, int $expires, string $signature, int $now, string $secret): bool
    {
        return $now <= $expires && hash_equals(self::signature($orderId, $email, $expires, $secret), $signature);
    }

    private static function signature(int $orderId, string $email, int $expires, string $secret): string
    {
        if ($secret === '') {
            throw new \InvalidArgumentException('A secret is required to sign withdrawal links.');
        }
        return hash_hmac('sha256', 'withdrawal|' . $orderId . '|' . strtolower(trim($email)) . '|' . $expires, $secret);
    }
}
