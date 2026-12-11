<?php

declare(strict_types=1);

namespace App\Features\Messaging;

use App\Domain\Messaging\ReminderPolicy;
use App\Domain\Scheduling\AppointmentStatus;
use App\Models\Appointment;
use App\Tenancy\TenantContext;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Finds visits that are due a reminder, claims each one with a conditional UPDATE and queues a job for it.
 * Overlapping scheduler runs can only claim a visit once: the second UPDATE matches no row.
 */
final class QueueDueReminders
{
    public function __construct(private readonly TenantContext $context) {}

    public function __invoke(): int
    {
        return $this->context->runAsSystem(function (): int {
            $now = now()->toImmutable();
            $candidates = Appointment::query()
                ->where('status', AppointmentStatus::Booked)
                ->whereNull('reminder_claimed_at')
                ->whereBetween('starts_at', [$now, $now->addHours(ReminderPolicy::HOURS_AHEAD)])
                ->whereHas('client', fn ($q) => $q->where('sms_consent', true)->whereNotNull('phone'))
                ->orderBy('starts_at')
                ->limit(500)
                ->get(['id', 'tenant_id', 'starts_at', 'created_at']);

            $queued = 0;
            foreach ($candidates as $visit) {
                if (! ReminderPolicy::isDue($visit->starts_at->toDateTimeImmutable(), $visit->created_at->toDateTimeImmutable(), $now->toDateTimeImmutable())) {
                    continue;
                }
                $claimed = DB::table('appointments')
                    ->where('id', $visit->id)
                    ->whereNull('reminder_claimed_at')
                    ->update(['reminder_claimed_at' => $now]);
                if ($claimed !== 1) {
                    continue;
                }
                try {
                    // Bus::dispatch, not ::dispatch(): a PendingDispatch would only push after runAs() has restored the context.
                    $this->context->runAs($visit->tenant_id, fn () => Bus::dispatch(new SendAppointmentReminder($visit->id)));
                    $queued++;
                } catch (Throwable $e) {
                    // Queue down: release the claim so the next scheduler run tries again, instead of no reminder at all.
                    DB::table('appointments')->where('id', $visit->id)->update(['reminder_claimed_at' => null]);
                    report($e);
                }
            }

            return $queued;
        });
    }
}
