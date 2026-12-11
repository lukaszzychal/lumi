<?php

declare(strict_types=1);

namespace App\Features\Messaging;

use App\Domain\Messaging\SmsGateway;
use App\Domain\Messaging\SmsGatewayUnavailable;
use App\Domain\Messaging\SmsMessage;
use App\Domain\Messaging\SmsStatus;
use App\Models\SmsMessage as OutboxLine;
use App\Models\Tenant;
use Illuminate\Support\Facades\DB;

/**
 * Sends through the configured gateway and keeps every attempt in the outbox, in three steps:
 * 1. claim: a short transaction locks the tenant row, checks the plan's monthly limit and writes the line as
 *    pending (the unique reminder index makes a racing duplicate fail here, before anything is sent);
 * 2. send: the gateway is called outside any transaction and lock, so a slow provider holds up nobody;
 * 3. record the result on the line.
 */
final class SmsOutbox
{
    public function __construct(private readonly SmsGateway $gateway) {}

    /** @param array{salon_id?: int|null, appointment_id?: int|null} $context */
    public function send(Tenant $tenant, string $kind, SmsMessage $message, array $context = []): OutboxLine
    {
        $line = $this->claim($tenant, $kind, $message, $context);
        if ($line->status !== SmsStatus::Pending) {
            return $line;
        }

        try {
            $line->provider_id = $this->gateway->send($message);
            $line->status = SmsStatus::Sent;
            $line->sent_at = now();
        } catch (SmsGatewayUnavailable $e) {
            report($e);
            $line->status = SmsStatus::Failed;
        }
        $line->save();

        return $line;
    }

    public static function partsUsedThisMonth(int $tenantId): int
    {
        $using = array_values(array_filter(SmsStatus::cases(), fn (SmsStatus $s) => $s->usesAllowance()));

        return (int) OutboxLine::query()
            ->where('tenant_id', $tenantId)
            ->whereIn('status', $using)
            ->where('created_at', '>=', now()->startOfMonth())
            ->sum('parts');
    }

    /** @param array{salon_id?: int|null, appointment_id?: int|null} $context */
    private function claim(Tenant $tenant, string $kind, SmsMessage $message, array $context): OutboxLine
    {
        return DB::transaction(function () use ($tenant, $kind, $message, $context): OutboxLine {
            // Parallel workers of one chain queue here, so together they cannot overshoot the monthly limit.
            Tenant::query()->whereKey($tenant->id)->lockForUpdate()->first();
            $left = $tenant->plan->limits()->smsLeft(self::partsUsedThisMonth($tenant->id));

            return OutboxLine::create([
                'salon_id' => $context['salon_id'] ?? null,
                'appointment_id' => $context['appointment_id'] ?? null,
                'kind' => $kind,
                'to' => $message->to->e164,
                'body' => $message->body,
                'parts' => $message->parts(),
                'gateway' => $this->gateway->name(),
                'status' => $left < $message->parts() ? SmsStatus::OverLimit : SmsStatus::Pending,
            ]);
        });
    }
}
