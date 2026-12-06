<?php

declare(strict_types=1);

namespace Lumi\Booking\Wp;

use Lumi\Booking\Domain\Clock;
use Lumi\Booking\Domain\FollowUpPolicy;

/** Hourly job (WP-Cron or `wp lumi send-follow-ups`): one thank-you e-mail per visit, a little after it ends. */
final class FollowUpJob
{
    public const HOOK = 'lumi_send_follow_ups';

    public function __construct(
        private readonly Clock $clock = new SystemClock(),
        private readonly FollowUpPolicy $policy = new FollowUpPolicy(),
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

    /** @return int number of thank-you e-mails sent */
    public function run(): int
    {
        $now = $this->clock->now();
        $utc = new \DateTimeZone('UTC');
        $sent = 0;
        foreach ($this->store->awaitingFollowUp($this->policy->visitWindow($now)) as $row) {
            $end = new \DateTimeImmutable((string) $row['end_utc'], $utc);
            $id = (int) $row['id'];
            // The claim is atomic, so two overlapping runs never thank the same client twice.
            if (!$this->policy->isDue($end, $now) || !$this->store->claimFollowUp($id, $now)) {
                continue;
            }
            if ($this->mailer->thankYou($row)) {
                $sent++;
                continue;
            }
            $this->store->releaseFollowUp($id); // the next run tries again
            error_log("lumi-booking: thank-you for booking {$id} was not sent");
        }
        return $sent;
    }
}
