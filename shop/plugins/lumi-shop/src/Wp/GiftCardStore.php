<?php

declare(strict_types=1);

namespace Lumi\Shop\Wp;

use Lumi\Shop\Domain\GiftCard\GiftCardCode;
use Lumi\Shop\Domain\GiftCard\Ledger;
use Lumi\Shop\Domain\GiftCard\Operation;

/**
 * Gift cards in two own tables (ADR 0003): cards (code hash, value, who it is for) and their ledger lines.
 * Every change runs in a transaction that locks the card's row first, so two people settling the same card
 * at once are served one after the other and the balance can never go below zero.
 */
final class GiftCardStore
{
    private const VERSION = '1';
    private const OPTION = 'lumi_shop_gift_db_version';

    public static function cards(): string
    {
        global $wpdb;
        return $wpdb->prefix . 'lumi_gift_cards';
    }

    public static function lines(): string
    {
        global $wpdb;
        return $wpdb->prefix . 'lumi_gift_card_ops';
    }

    public static function install(): void
    {
        global $wpdb;
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        $charset = $wpdb->get_charset_collate();
        $cards = self::cards();
        $lines = self::lines();
        // dbDelta: two spaces after PRIMARY KEY, one field per line. Amounts in grosze, times in UTC.
        dbDelta("CREATE TABLE {$cards} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  code_hash char(64) NOT NULL,
  last_four char(4) NOT NULL,
  amount int(10) unsigned NOT NULL,
  order_id bigint(20) unsigned NOT NULL,
  order_item_id bigint(20) unsigned NOT NULL,
  seq smallint(5) unsigned NOT NULL,
  recipient_email varchar(190) NOT NULL,
  recipient_name varchar(60) NOT NULL,
  created_utc datetime NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY code_hash (code_hash),
  UNIQUE KEY order_item_seq (order_item_id,seq)
) {$charset};");
        dbDelta("CREATE TABLE {$lines} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  card_id bigint(20) unsigned NOT NULL,
  type varchar(10) NOT NULL,
  amount int(10) unsigned NOT NULL,
  visit varchar(64) NULL,
  created_utc datetime NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY one_per_visit (card_id,type,visit),
  KEY card_id (card_id)
) {$charset};");
        update_option(self::OPTION, self::VERSION);
    }

    public static function maybeUpgrade(): void
    {
        if (get_option(self::OPTION) !== self::VERSION) {
            self::install();
        }
    }

    /** Key for code hashes: kept outside the database (environment), WordPress' own salt as the fallback. */
    public static function secret(): string
    {
        $env = getenv('LUMI_GIFT_CARD_SECRET');
        return is_string($env) && strlen($env) >= 32 ? $env : wp_salt('secure_auth') . 'lumi-gift-card';
    }

    /**
     * Issues a card for one unit of an order line. Idempotent: the same order line and unit never get a second card.
     * @return GiftCardCode|null the new code (shown only now), or null when this unit already has a card
     */
    public function issue(int $orderId, int $itemId, int $seq, int $amount, string $email, string $name): ?GiftCardCode
    {
        global $wpdb;
        $code = GiftCardCode::generate();
        $wpdb->query('START TRANSACTION');
        $inserted = $wpdb->query($wpdb->prepare(
            'INSERT IGNORE INTO ' . self::cards() . ' (code_hash, last_four, amount, order_id, order_item_id, seq, recipient_email, recipient_name, created_utc) VALUES (%s, %s, %d, %d, %d, %d, %s, %s, %s)',
            $code->hash(self::secret()), $code->lastFour(), $amount, $orderId, $itemId, $seq, $email, $name, gmdate('Y-m-d H:i:s'),
        ));
        if ($inserted !== 1) {
            $wpdb->query('ROLLBACK');
            return null;
        }
        $this->insertLine((int) $wpdb->insert_id, Operation::issue($amount));
        $wpdb->query('COMMIT');
        return $code;
    }

    /** A fresh code for a card that was never used (the e-mail with the first one did not arrive). */
    public function replaceCode(int $cardId): ?GiftCardCode
    {
        global $wpdb;
        $used = (int) $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM ' . self::lines() . " WHERE card_id = %d AND type <> 'issue'", $cardId));
        if ($used > 0) {
            return null;
        }
        $code = GiftCardCode::generate();
        $wpdb->update(self::cards(), ['code_hash' => $code->hash(self::secret()), 'last_four' => $code->lastFour()], ['id' => $cardId]);
        return $code;
    }

    /** @return array<string,mixed>|null card row for a typed code */
    public function findByCode(GiftCardCode $code): ?array
    {
        global $wpdb;
        $row = $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . self::cards() . ' WHERE code_hash = %s', $code->hash(self::secret())), ARRAY_A);
        return $row ?: null;
    }

    /** @return list<array<string,mixed>> */
    public function forOrder(int $orderId): array
    {
        global $wpdb;
        return $wpdb->get_results($wpdb->prepare('SELECT * FROM ' . self::cards() . ' WHERE order_id = %d ORDER BY order_item_id, seq', $orderId), ARRAY_A) ?: [];
    }

    public function ledger(int $cardId): Ledger
    {
        global $wpdb;
        $rows = $wpdb->get_results($wpdb->prepare('SELECT type, amount, visit FROM ' . self::lines() . ' WHERE card_id = %d ORDER BY id', $cardId), ARRAY_A) ?: [];
        return new Ledger(array_map(static fn (array $r): Operation => Operation::from((string) $r['type'], (int) $r['amount'], $r['visit'] !== null ? (string) $r['visit'] : null), $rows));
    }

    /**
     * Runs one decision on the locked card: $decide gets the current ledger and returns the line to store (or null).
     * Rejections thrown by the ledger roll the transaction back and reach the caller unchanged.
     * @template T
     * @param callable(Ledger):array{0:?Operation,1:T} $decide
     * @return T
     */
    public function change(int $cardId, callable $decide): mixed
    {
        global $wpdb;
        $wpdb->query('START TRANSACTION');
        try {
            $locked = $wpdb->get_var($wpdb->prepare('SELECT id FROM ' . self::cards() . ' WHERE id = %d FOR UPDATE', $cardId));
            if ($locked === null) {
                throw new \RuntimeException('Gift card not found.');
            }
            [$operation, $result] = $decide($this->ledger($cardId));
            if ($operation !== null) {
                $this->insertLine($cardId, $operation);
            }
            $wpdb->query('COMMIT');
            return $result;
        } catch (\Throwable $e) {
            $wpdb->query('ROLLBACK');
            throw $e;
        }
    }

    private function insertLine(int $cardId, Operation $op): void
    {
        global $wpdb;
        $ok = $wpdb->insert(self::lines(), [
            'card_id' => $cardId, 'type' => $op->type->value, 'amount' => $op->amount, 'visit' => $op->visit, 'created_utc' => gmdate('Y-m-d H:i:s'),
        ], ['%d', '%s', '%d', '%s', '%s']);
        if ($ok === false) {
            throw new \RuntimeException('Gift card line not stored: ' . $wpdb->last_error);
        }
    }
}
