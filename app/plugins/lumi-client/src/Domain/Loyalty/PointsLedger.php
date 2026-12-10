<?php

declare(strict_types=1);

namespace Lumi\Client\Domain\Loyalty;

/**
 * Balance and expiry computed from the ledger (ADR 0004). Each earning is a lot that expires twelve calendar months
 * after the visit, counted on the Warsaw wall clock; redemptions use the oldest unexpired lots first.
 */
final class PointsLedger
{
    public const VALID_MONTHS = 12;
    private const ZONE = 'Europe/Warsaw';

    /** @var list<LedgerEntry> */
    private array $entries;

    /** @param list<LedgerEntry> $entries */
    public function __construct(array $entries)
    {
        // Earnings before redemptions at the same instant: a redemption can only use what existed when it happened.
        usort($entries, static fn (LedgerEntry $a, LedgerEntry $b): int => [$a->at, $a->type === EntryType::Redeem] <=> [$b->at, $b->type === EntryType::Redeem]);
        $this->entries = $entries;
    }

    public static function expiresAt(\DateTimeImmutable $earnedAt): \DateTimeImmutable
    {
        $local = $earnedAt->setTimezone(new \DateTimeZone(self::ZONE))->modify('+' . self::VALID_MONTHS . ' months');
        return $local->setTimezone(new \DateTimeZone('UTC'));
    }

    public function balance(\DateTimeImmutable $now): int
    {
        return array_sum(array_column($this->openLots($now), 'points'));
    }

    /** @return array{points:int,at:\DateTimeImmutable}|null the oldest points still waiting to expire */
    public function nextExpiry(\DateTimeImmutable $now): ?array
    {
        $lots = $this->openLots($now);
        return $lots === [] ? null : ['points' => $lots[0]['points'], 'at' => $lots[0]['expires']];
    }

    /** The entry to append; the caller stores it inside the same transaction that read this ledger. */
    public function redeem(int $cost, \DateTimeImmutable $now, string $label = ''): LedgerEntry
    {
        if ($cost < 1) {
            throw new \InvalidArgumentException('A reward costs at least one point.');
        }
        $balance = $this->balance($now);
        if ($balance < $cost) {
            throw new NotEnoughPoints($balance, $cost);
        }
        return new LedgerEntry(EntryType::Redeem, $cost, $now, null, $label);
    }

    /** @return list<array{points:int,expires:\DateTimeImmutable}> unexpired remainders, oldest first */
    private function openLots(\DateTimeImmutable $now): array
    {
        $lots = [];
        foreach ($this->entries as $entry) {
            if ($entry->at > $now) {
                break;
            }
            if ($entry->type === EntryType::Earn) {
                $lots[] = ['points' => $entry->points, 'expires' => self::expiresAt($entry->at)];
                continue;
            }
            $lots = self::consume(self::unexpired($lots, $entry->at), $entry->points);
        }
        return self::unexpired($lots, $now);
    }

    /**
     * @param list<array{points:int,expires:\DateTimeImmutable}> $lots
     * @return list<array{points:int,expires:\DateTimeImmutable}>
     */
    private static function unexpired(array $lots, \DateTimeImmutable $at): array
    {
        return array_values(array_filter($lots, static fn (array $lot): bool => $lot['expires'] > $at && $lot['points'] > 0));
    }

    /**
     * @param list<array{points:int,expires:\DateTimeImmutable}> $lots
     * @return list<array{points:int,expires:\DateTimeImmutable}>
     */
    private static function consume(array $lots, int $points): array
    {
        foreach ($lots as $i => $lot) {
            $used = min($lot['points'], $points);
            $lots[$i]['points'] -= $used;
            $points -= $used;
        }
        if ($points > 0) {
            // Stored redemptions were checked when written, so this means the data was changed by hand.
            throw new \LogicException('The ledger redeems more points than were available.');
        }
        return self::unexpired($lots, new \DateTimeImmutable('@0'));
    }
}
