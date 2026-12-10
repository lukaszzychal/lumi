<?php

declare(strict_types=1);

namespace App\Features\Messaging;

use App\Domain\Messaging\ReminderPolicy;
use App\Domain\Messaging\SmsMessage;
use App\Domain\Scheduling\AppointmentStatus;
use App\Models\Appointment;
use App\Models\SmsMessage as OutboxLine;
use App\Models\Tenant;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;

/**
 * Texts one reminder. Runs on the Redis queue with the visit's tenant restored from the job payload.
 * Safe to run twice: an existing reminder line ends the job, and the unique index stops a racing duplicate.
 */
final class SendAppointmentReminder implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [30, 120];

    public function __construct(public readonly int $appointmentId) {}

    public function handle(SmsOutbox $outbox): void
    {
        $visit = Appointment::query()->with(['client', 'salon', 'service', 'tenant'])->find($this->appointmentId);
        if ($visit === null || $visit->status !== AppointmentStatus::Booked || ! $visit->client->sms_consent) {
            return;
        }
        $phone = $visit->client->phoneNumber();
        if ($phone === null) {
            return;
        }
        if (OutboxLine::query()->where('appointment_id', $visit->id)->where('kind', OutboxLine::KIND_REMINDER)->exists()) {
            return;
        }

        $text = ReminderPolicy::text($visit->salon->name, $visit->starts_at->toDateTimeImmutable(), $visit->service->name);
        /** @var Tenant $tenant */
        $tenant = $visit->tenant;

        try {
            $outbox->send($tenant, OutboxLine::KIND_REMINDER, new SmsMessage($phone, $text), [
                'salon_id' => $visit->salon_id,
                'appointment_id' => $visit->id,
            ]);
        } catch (UniqueConstraintViolationException) {
            // Another worker sent it a moment ago; one reminder is the goal, so this is success.
        }
    }
}
