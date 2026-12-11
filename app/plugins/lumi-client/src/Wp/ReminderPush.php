<?php

declare(strict_types=1);

namespace Lumi\Client\Wp;

use Lumi\Client\Domain\Auth\EmailAddress;
use Lumi\Client\Domain\Notifications\PushMessage;

/**
 * The A2 reminder job decides when a visit is reminded (one rule, ADR 0005). After its e-mail went out
 * it fires `lumi_booking_reminded`; the same moment sends a push to the customer's devices if she wants it.
 */
final class ReminderPush
{
    public static function register(): void
    {
        add_action('lumi_booking_reminded', [self::class, 'onReminded']);
    }

    /** @param array<string,mixed> $row A2 booking row */
    public static function onReminded(array $row): void
    {
        $email = EmailAddress::parse((string) ($row['customer_email'] ?? ''));
        $account = $email ? (new Accounts())->findByEmail($email) : null;
        if ($account === null || !$account['notify_reminders']) {
            return;
        }
        try {
            (new Push())->send($account['id'], PushMessage::reminder((int) $row['id'], SalonCatalogue::name((int) $row['service_id']), Clock::fromDb((string) $row['start_utc'])));
        } catch (\Throwable $e) {
            // The e-mail reminder already went out; a push failure must not break the A2 job.
            error_log('lumi-client: reminder push failed: ' . $e->getMessage());
        }
    }
}
