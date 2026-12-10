<?php

declare(strict_types=1);

namespace Lumi\Booking\Wp;

use Lumi\Booking\Domain\Clock;
use Lumi\Booking\Domain\ReminderPolicy;

/** Hourly job (WP-Cron or `wp lumi send-reminders`): one reminder e-mail per visit, the day before. */
final class ReminderJob
{
    public const HOOK = 'lumi_send_reminders';

    public function __construct(
        private readonly Clock $clock = new SystemClock(),
        private readonly ReminderPolicy $policy = new ReminderPolicy(),
        private readonly BookingStore $store = new BookingStore(),
        private readonly Mailer $mailer = new Mailer(),
    ) {
    }

    public static function register(): void
    {
        add_action(self::HOOK, static function (): void {
            (new self())->run();
        });
        add_action('init', static function (): void {
            if (!wp_next_scheduled(self::HOOK)) {
                wp_schedule_event(time(), 'hourly', self::HOOK);
            }
        });
    }

    public static function unschedule(): void
    {
        wp_clear_scheduled_hook(self::HOOK);
    }

    /** @return int number of reminders sent */
    public function run(): int
    {
        $now = $this->clock->now();
        $utc = new \DateTimeZone('UTC');
        $sent = 0;
        foreach ($this->store->awaitingReminder($this->policy->visitWindow($now)) as $row) {
            $start = new \DateTimeImmutable((string) $row['start_utc'], $utc);
            $bookedAt = new \DateTimeImmutable((string) $row['created_utc'], $utc);
            $id = (int) $row['id'];
            // The claim is atomic, so two overlapping runs never send the same reminder twice.
            if (!$this->policy->isDue($start, $bookedAt, $now) || !$this->store->claimReminder($id, $now)) {
                continue;
            }
            if ($this->mailer->reminder($row)) {
                $sent++;
                do_action('lumi_booking_reminded', $row); // other plugins add their channel at the same moment (e.g. a push)
                continue;
            }
            $this->store->releaseReminder($id); // the next run tries again
            error_log("lumi-booking: reminder for booking {$id} was not sent");
        }
        return $sent;
    }
}
