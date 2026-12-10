<?php

declare(strict_types=1);

namespace App\Features\Messaging;

use App\Domain\Messaging\SmsGateway;
use App\Domain\Messaging\SmsGatewayUnavailable;
use App\Domain\Messaging\SmsMessage;
use App\Models\SmsMessage as OutboxLine;
use App\Models\Tenant;
use Illuminate\Support\Facades\DB;

/**
 * Sends through the configured gateway and keeps every attempt in the outbox. The plan's monthly SMS limit is
 * checked under a lock on the tenant row, so parallel workers cannot overshoot it together.
 */
final class SmsOutbox
{
    public function __construct(private readonly SmsGateway $gateway) {}

    /** @param array{salon_id?: int|null, appointment_id?: int|null} $context */
    public function send(Tenant $tenant, string $kind, SmsMessage $message, array $context = []): OutboxLine
    {
        return DB::transaction(function () use ($tenant, $kind, $message, $context): OutboxLine {
            Tenant::query()->whereKey($tenant->id)->lockForUpdate()->first();
            $left = $tenant->plan->limits()->smsLeft(self::partsSentThisMonth($tenant->id));

            $line = new OutboxLine([
                'salon_id' => $context['salon_id'] ?? null,
                'appointment_id' => $context['appointment_id'] ?? null,
                'kind' => $kind,
                'to' => $message->to->e164,
                'body' => $message->body,
                'parts' => $message->parts(),
                'gateway' => $this->gateway->name(),
            ]);

            if ($left < $message->parts()) {
                $line->status = 'over_limit';
                $line->save();

                return $line;
            }

            try {
                $line->provider_id = $this->gateway->send($message);
                $line->status = 'sent';
                $line->sent_at = now();
            } catch (SmsGatewayUnavailable $e) {
                report($e);
                $line->status = 'failed';
            }
            $line->save();

            return $line;
        });
    }

    public static function partsSentThisMonth(int $tenantId): int
    {
        return (int) OutboxLine::query()
            ->where('tenant_id', $tenantId)
            ->where('status', 'sent')
            ->where('created_at', '>=', now()->startOfMonth())
            ->sum('parts');
    }
}
