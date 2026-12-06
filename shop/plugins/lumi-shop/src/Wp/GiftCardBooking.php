<?php

declare(strict_types=1);

namespace Lumi\Shop\Wp;

use Lumi\Shop\Domain\GiftCard\GiftCardCode;
use Lumi\Shop\Domain\GiftCard\GiftCardRejected;
use Lumi\Shop\Domain\GiftCard\ServicePrice;

/**
 * A gift card used when booking a visit (ADR 0003), through the booking plugin's generic extras:
 * the code is checked before the slot is taken, the "from" price is held right after the booking is saved
 * (a failure rolls the booking back), the hold is released when the visit is cancelled, and the salon settles
 * the final price after the visit (GiftCardSettlement).
 */
final class GiftCardBooking
{
    public const FIELD = 'gift_code';
    private const ATTEMPTS = 10;       // wrong codes per visitor
    private const ATTEMPT_WINDOW = 900; // seconds
    private const SAME_ANSWER = 'Nie znaleźliśmy karty o tym kodzie albo nie ma na niej środków.';

    public static function register(): void
    {
        add_filter('lumi_booking_extra_fields', static fn (array $fields): array => [...$fields, [
            'name' => self::FIELD,
            'label' => 'Kod karty podarunkowej',
            'hint' => '(nieobowiązkowo) zarezerwujemy z karty cenę usługi',
            'maxlength' => 40,
        ]]);
        add_filter('lumi_booking_extras_errors', [self::class, 'check'], 10, 3);
        add_filter('lumi_booking_extras_apply', [self::class, 'hold'], 10, 3);
        add_action('lumi_booking_cancelled', [self::class, 'release']);
        add_filter('lumi_mail_sections', [self::class, 'mailSection'], 10, 3);
    }

    public static function visitRef(int $bookingId): string
    {
        return 'booking:' . $bookingId;
    }

    /**
     * Before the booking: the code must be a card with money on it. A wrong code and an empty card get the same
     * answer, and wrong attempts are limited, so codes cannot be guessed by trying.
     * @param array<string,string> $errors
     * @param array<string,string> $values
     * @param array<string,mixed> $service
     * @return array<string,string>
     */
    public static function check(array $errors, array $values, array $service): array
    {
        $typed = $values[self::FIELD] ?? '';
        if ($typed === '') {
            return $errors;
        }
        if (self::attempts() >= self::ATTEMPTS) {
            $errors[self::FIELD] = 'Za dużo prób. Spróbuj za kwadrans albo podaj kod w salonie.';
            return $errors;
        }
        $card = self::card($typed);
        if ($card === null || (new GiftCardStore())->ledger((int) $card['id'])->available() === 0) {
            self::countAttempt();
            $errors[self::FIELD] = self::SAME_ANSWER;
        }
        return $errors;
    }

    /**
     * After the booking is saved: holds the service's "from" price (or what is left on the card).
     * @param list<string>|\WP_Error $notes
     * @param array<string,string> $values
     * @param array<string,mixed> $row booking table row
     * @return list<string>|\WP_Error
     */
    public static function hold($notes, array $values, array $row)
    {
        $typed = $values[self::FIELD] ?? '';
        if ($typed === '' || $notes instanceof \WP_Error) {
            return $notes;
        }
        $card = self::card($typed);
        $refuse = static fn (string $message): \WP_Error => new \WP_Error('lumi_gift_card', $message, ['errors' => [self::FIELD => $message]]);
        if ($card === null) {
            return $refuse(self::SAME_ANSWER);
        }
        $store = new GiftCardStore();
        $price = ServicePrice::fromLabel((string) get_post_meta((int) $row['service_id'], '_lumi_price', true));
        try {
            $held = $store->change((int) $card['id'], static function ($ledger) use ($row, $price): array {
                $op = $ledger->hold(self::visitRef((int) $row['id']), $price ?? $ledger->available());
                return [$op, $op->amount];
            });
        } catch (GiftCardRejected $e) {
            // Spent a moment ago by someone else: the booking is rolled back by the booking plugin.
            return $refuse('Środki z tej karty zostały przed chwilą wykorzystane. Spróbuj bez karty albo z inną.');
        }
        $notes[] = sprintf('Z karty …%s zarezerwowaliśmy %s. Dokładną kwotę rozliczymy w salonie po wizycie; jeśli ją odwołasz, środki wrócą na kartę.', $card['last_four'], ServicePrice::format($held));
        return $notes;
    }

    /** @param array<string,mixed> $row booking table row */
    public static function release(array $row): void
    {
        $cardId = self::cardForVisit((int) $row['id']);
        if ($cardId === null) {
            return;
        }
        (new GiftCardStore())->change($cardId, static function ($ledger) use ($row): array {
            $op = $ledger->release(self::visitRef((int) $row['id']));
            return [$op, $op?->amount ?? 0];
        });
    }

    /**
     * @param list<array<string,mixed>> $sections
     * @param array<string,mixed> $row
     * @return list<array<string,mixed>>
     */
    public static function mailSection(array $sections, string $kind, array $row): array
    {
        if ($kind !== 'confirmation') {
            return $sections;
        }
        $cardId = self::cardForVisit((int) $row['id']);
        if ($cardId === null) {
            return $sections;
        }
        $ledger = (new GiftCardStore())->ledger($cardId);
        $held = $ledger->heldFor(self::visitRef((int) $row['id']));
        if ($held === 0) {
            return $sections;
        }
        $sections[] = [
            'title' => 'Karta podarunkowa',
            'intro' => '',
            'items' => [['Zarezerwowane z karty', ServicePrice::format($held)], ['Zostaje na karcie do wykorzystania', ServicePrice::format($ledger->available())]],
            'link' => null,
        ];
        return $sections;
    }

    /** Card that holds or settled money for this visit. */
    public static function cardForVisit(int $bookingId): ?int
    {
        global $wpdb;
        $id = $wpdb->get_var($wpdb->prepare('SELECT card_id FROM ' . GiftCardStore::lines() . " WHERE visit = %s AND type IN ('hold','settle') ORDER BY id DESC LIMIT 1", self::visitRef($bookingId)));
        return $id === null ? null : (int) $id;
    }

    /** @return array<string,mixed>|null */
    public static function card(string $typed): ?array
    {
        $code = GiftCardCode::parse($typed);
        return $code === null ? null : (new GiftCardStore())->findByCode($code);
    }

    private static function attemptKey(): string
    {
        $ip = (string) apply_filters('lumi_client_ip', isset($_SERVER['REMOTE_ADDR']) ? (string) $_SERVER['REMOTE_ADDR'] : 'unknown');
        return 'lumi_gift_try_' . md5($ip);
    }

    private static function attempts(): int
    {
        return (int) get_transient(self::attemptKey());
    }

    private static function countAttempt(): void
    {
        set_transient(self::attemptKey(), self::attempts() + 1, self::ATTEMPT_WINDOW);
    }
}
