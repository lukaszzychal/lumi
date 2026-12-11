<?php

declare(strict_types=1);

namespace Lumi\Client\Wp;

use Lumi\Client\Domain\Auth\EmailAddress;
use Lumi\Client\Domain\Loyalty\EarningPolicy;
use Lumi\Client\Domain\Loyalty\EntryType;
use Lumi\Client\Domain\Loyalty\LedgerEntry;
use Lumi\Client\Domain\Loyalty\NotEnoughPoints;
use Lumi\Client\Domain\Loyalty\PointsLedger;
use Lumi\Client\Domain\Loyalty\Reward;
use Lumi\Client\Domain\Loyalty\RewardCatalogue;

/** The points ledger in the database (ADR 0004): append-only rows, earnings unique per booking, redemptions under a row lock. */
final class Points
{
    /** The label column is varchar(190). */
    private const LABEL_LENGTH = 190;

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
            $points = EarningPolicy::pointsFor((string) $row['status'], $end, $now, SalonCatalogue::price((int) $row['service_id']));
            if ($points < 1) {
                continue;
            }
            $added += (int) $wpdb->query($wpdb->prepare(
                'INSERT IGNORE INTO ' . Schema::table('points') . ' (account_id, type, points, at_utc, booking_id, label) VALUES (%d, %s, %d, %s, %d, %s)',
                $accountId,
                EntryType::Earn->value,
                $points,
                Clock::db($end),
                (int) $row['id'],
                mb_substr(SalonCatalogue::name((int) $row['service_id']), 0, self::LABEL_LENGTH),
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

    /**
     * What the points screen (and the data export) shows.
     * @return array<string,mixed>
     */
    public function view(int $accountId, \DateTimeImmutable $now): array
    {
        $rows = $this->rows($accountId);
        $ledger = new PointsLedger(array_map(self::entry(...), $rows));
        $balance = $ledger->balance($now);
        $next = $ledger->nextExpiry($now);
        $goal = RewardCatalogue::nextGoal($balance);
        return [
            'balance' => $balance,
            'next_expiry' => $next ? ['points' => $next['points'], 'at' => Clock::iso($next['at'])] : null,
            'next_goal' => $goal ? ['name' => $goal->name, 'cost' => $goal->cost, 'missing' => $goal->cost - $balance] : null,
            'rewards' => array_map(static fn (Reward $r): array => ['id' => $r->id, 'name' => $r->name, 'cost' => $r->cost, 'note' => $r->note, 'available' => $r->cost <= $balance], RewardCatalogue::all()),
            'entries' => array_map(static fn (array $row): array => [
                'id' => (int) $row['id'],
                'type' => (string) $row['type'],
                'points' => (int) $row['points'],
                'at' => Clock::iso(Clock::fromDb((string) $row['at_utc'])),
                'label' => (string) $row['label'],
                'expired' => $row['type'] === EntryType::Earn->value && PointsLedger::expiresAt(Clock::fromDb((string) $row['at_utc'])) <= $now,
                'code' => $row['type'] === EntryType::Redeem->value ? (string) $row['reward_code'] : null,
            ], $rows),
        ];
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
