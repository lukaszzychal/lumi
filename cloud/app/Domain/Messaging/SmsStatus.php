<?php

declare(strict_types=1);

namespace App\Domain\Messaging;

/**
 * Where an outbox line stands. Pending is written (and committed) before the gateway is called, so a reminder
 * is claimed once even if the worker dies mid-send: at most one text per visit, never two.
 */
enum SmsStatus: string
{
    case Pending = 'pending';
    case Sent = 'sent';
    case Failed = 'failed';
    case OverLimit = 'over_limit';

    /** Parts that use the plan's monthly allowance: sent ones, and ones on their way. */
    public function usesAllowance(): bool
    {
        return $this === self::Pending || $this === self::Sent;
    }

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'W drodze',
            self::Sent => 'Wysłany (sandbox)',
            self::Failed => 'Błąd bramki',
            self::OverLimit => 'Poza limitem planu',
        };
    }
}
