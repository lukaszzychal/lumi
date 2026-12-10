<?php

declare(strict_types=1);

namespace Lumi\Client\Wp;

use Lumi\Client\Domain\Auth\EmailAddress;
use Lumi\Client\Domain\Loyalty\EarningPolicy;
use Lumi\Client\Domain\Loyalty\EntryType;
use Lumi\Client\Domain\Loyalty\LedgerEntry;
use Lumi\Client\Domain\Loyalty\NotEnoughPoints;
use Lumi\Client\Domain\Loyalty\PointsForPrice;
use Lumi\Client\Domain\Loyalty\PointsLedger;
use Lumi\Client\Domain\Loyalty\Reward;

/** The points ledger in the database (ADR 0004): append-only rows, earnings unique per booking, redemptions under a row lock. */
final class Points
{
    public function __construct(private readonly Visits $visits = new Visits())
    {
    }

    /** Adds earnings for visits that took place. Safe to repeat: the unique key (type, booking) ignores duplicates. */
    public function sync(int $accountId, EmailAddress $email, \DateTimeImmutable $now): int
    {
        global $wpdb;
        $added = 0;
        foreach ($this->visits->rowsFor($email) as $row) {
            $end = Clock::fromDb((string) $row['end_utc']);
            $points = PointsForPrice::fromPriceText(Visits::price((int) $row['service_id']));
            if ($points < 1 || !EarningPolicy::earns((string) $row['status'], $end, $now)) {
                continue;
            }
            $added += (int) $wpdb->query($wpdb->prepare(
                'INSERT IGNORE INTO ' . Schema::table('points') . ' (account_id, type, points, at_utc, booking_id, label) VALUES (%d, %s, %d, %s, %d, %s)',
                $accountId,
                EntryType::Earn->value,
                $points,
                Clock::db($end),
                (int) $row['id'],
                mb_substr(Visits::title((int) $row['service_id']), 0, 190),
            ));
        }
        return $added;
    }

    /** @return list<array<string,mixed>> */
    public function rows(int $accountId): array
    {
        global $wpdb;
        $table = Schema::table('points');
        return $wpdb->get_results($wpdb->prepare("SELECT * FROM {$table} WHERE account_id = %d ORDER BY at_utc DESC, id DESC", $accountId), ARRAY_A) ?: [];
    }

    public function ledger(int $accountId): PointsLedger
    {
        return new PointsLedger(array_map(self::entry(...), $this->rows($accountId)));
    }

    /**
     * Two parallel redemptions are serialised by locking the account row; the balance is read inside the transaction.
     * @return array{code:string,points:int}
     * @throws NotEnoughPoints
     */
    public function redeem(int $accountId, Reward $reward, \DateTimeImmutable $now): array
    {
        global $wpdb;
        $wpdb->query('START TRANSACTION');
        try {
            $wpdb->get_var($wpdb->prepare('SELECT id FROM ' . Schema::table('accounts') . ' WHERE id = %d FOR UPDATE', $accountId));
            $entry = $this->ledger($accountId)->redeem($reward->cost, $now, $reward->name);
            $code = self::rewardCode();
            $ok = $wpdb->insert(Schema::table('points'), [
                'account_id' => $accountId,
                'type' => EntryType::Redeem->value,
                'points' => $entry->points,
                'at_utc' => Clock::db($entry->at),
                'label' => $reward->name,
                'reward_code' => $code,
            ], ['%d', '%s', '%d', '%s', '%s', '%s']);
            if ($ok === false) {
                throw new \RuntimeException('Redemption was not saved.');
            }
            $wpdb->query('COMMIT');
            return ['code' => $code, 'points' => $entry->points];
        } catch (\Throwable $e) {
            $wpdb->query('ROLLBACK');
            throw $e;
        }
    }

    /** @param array<string,mixed> $row */
    public static function entry(array $row): LedgerEntry
    {
        return new LedgerEntry(EntryType::from((string) $row['type']), (int) $row['points'], Clock::fromDb((string) $row['at_utc']), $row['booking_id'] === null ? null : (int) $row['booking_id'], (string) $row['label']);
    }

    /** Short code to show at the desk; unambiguous letters only (no 0/O, 1/I). */
    private static function rewardCode(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $out = '';
        for ($i = 0; $i < 8; $i++) {
            $out .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }
        return 'LUMI-' . substr($out, 0, 4) . '-' . substr($out, 4);
    }
}
