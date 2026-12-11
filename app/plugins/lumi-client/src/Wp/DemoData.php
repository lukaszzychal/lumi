<?php

declare(strict_types=1);

namespace Lumi\Client\Wp;

use Lumi\Booking\Domain\AvailabilityCalculator;
use Lumi\Booking\Domain\BookingRequest;
use Lumi\Booking\Domain\BookingService;
use Lumi\Booking\Domain\SlotTaken;
use Lumi\Booking\Domain\TimeRange;
use Lumi\Booking\Wp\BookingStore;
use Lumi\Booking\Wp\Catalog;
use Lumi\Booking\Wp\Schema as BookingSchema;
use Lumi\Booking\Wp\SystemClock;
use Lumi\Booking\Wp\WpdbSlotRepository;
use Lumi\Client\Domain\Auth\EmailAddress;
use Lumi\Client\Domain\Loyalty\EntryType;
use Lumi\Client\Domain\Loyalty\RewardCatalogue;
use Lumi\Client\Domain\SalonTime;

/**
 * Demo accounts and visits relative to today (fictional data). Re-running replaces them, so the nightly reset
 * can call it after restoring the golden state and the dates stay fresh.
 */
final class DemoData
{
    public const CLIENT_EMAIL = 'klientka@lumi.example';
    public const OWNER_EMAIL = 'wlascicielka@lumi.example';
    private const CLIENT_NAME = 'Ewa Demo';
    /** The salon's placeholder number, also in A2 e-mails: demo bookings never carry a real phone. */
    private const DEMO_PHONE = '+48 000 000 000';
    private const HISTORY_LIKE = 'history%@example.invalid';
    private const HISTORY_WEEKS = 12;
    private const HISTORY_CLIENTS = 90;
    /** Extra visits a day per week back from today, so the weekly chart is not flat. */
    private const WEEK_LOAD = [3, 1, 2, 0, 4, 2, 1, 3, 0, 2, 1, 2];
    /** Start hours, afternoons repeated: the salon is busiest after work. */
    private const HOURS = [9, 10, 10, 11, 12, 13, 14, 15, 16, 16, 17, 17, 17, 18];

    /** Days before today and service position in the A2 catalogue (Seeder order). The first one is older than a year: its points have expired. */
    private const CLIENT_PAST = [[400, 4], [120, 0], [90, 5], [60, 2], [35, 0], [14, 7]];

    /** @return array{client_visits:int,history:int,upcoming:bool} */
    public static function run(): array
    {
        self::clear();
        $accounts = new Accounts();
        $owner = EmailAddress::parse(self::OWNER_EMAIL);
        $client = EmailAddress::parse(self::CLIENT_EMAIL);
        if ($owner === null || $client === null) {
            throw new \LogicException('Demo addresses are invalid.');
        }
        $accounts->setOwner($owner, true);
        $account = $accounts->findOrCreate($client);

        $services = self::serviceIds();
        $now = Clock::now();
        foreach (self::CLIENT_PAST as $i => [$daysAgo, $serviceIndex]) {
            $start = self::localDay($now, -$daysAgo)->setTime(10 + $i % 4, 0);
            self::insertPast($services[$serviceIndex], $start, self::CLIENT_NAME, self::CLIENT_EMAIL);
        }
        $upcoming = self::bookUpcoming($services[0]);
        (new Points())->sync($account['id'], $client, $now);
        self::insertRedemption($account['id'], $now->modify('-30 days'));
        return ['client_visits' => count(self::CLIENT_PAST) + ($upcoming ? 1 : 0), 'history' => self::history($services, $now), 'upcoming' => $upcoming];
    }

    private static function clear(): void
    {
        global $wpdb;
        $table = BookingSchema::bookingsTable();
        $ids = $wpdb->get_col($wpdb->prepare("SELECT id FROM {$table} WHERE customer_email = %s OR customer_email LIKE %s", self::CLIENT_EMAIL, self::HISTORY_LIKE)) ?: [];
        $slots = new WpdbSlotRepository();
        foreach ($ids as $id) {
            $slots->releaseByBooking((int) $id);
        }
        $wpdb->query($wpdb->prepare("DELETE FROM {$table} WHERE customer_email = %s OR customer_email LIKE %s", self::CLIENT_EMAIL, self::HISTORY_LIKE));
        $client = EmailAddress::parse(self::CLIENT_EMAIL);
        $account = $client ? (new Accounts())->findByEmail($client) : null;
        if ($account) {
            $wpdb->delete(Schema::table('points'), ['account_id' => $account['id']], ['%d']);
        }
    }

    /** @return list<int> service ids in Seeder order */
    private static function serviceIds(): array
    {
        $ids = get_posts(['post_type' => Catalog::SERVICE, 'post_status' => 'publish', 'numberposts' => -1, 'orderby' => 'menu_order', 'order' => 'ASC', 'fields' => 'ids']);
        if (count($ids) < 8) {
            throw new \RuntimeException('Run `wp lumi seed` first: the A2 catalogue is missing.');
        }
        return array_map('intval', $ids);
    }

    private static function localDay(\DateTimeImmutable $now, int $days): \DateTimeImmutable
    {
        return $now->setTimezone(SalonTime::zone())->modify("{$days} days")->setTime(0, 0);
    }

    private static function staffFor(int $serviceId, int $n = 0): int
    {
        $staff = (new Catalog())->staffForService($serviceId);
        return $staff === [] ? 0 : $staff[$n % count($staff)]->id;
    }

    /** Past visits skip the slot table (it only matters for future availability) and are marked as already reminded and thanked. */
    private static function insertPast(int $serviceId, \DateTimeImmutable $localStart, string $name, string $email, bool $cancelled = false, int $n = 0): void
    {
        global $wpdb;
        $service = (new Catalog())->service($serviceId);
        if (!$service) {
            return;
        }
        $start = $localStart->setTimezone(new \DateTimeZone('UTC'));
        $wpdb->insert(BookingSchema::bookingsTable(), [
            'token' => bin2hex(random_bytes(16)),
            'staff_id' => self::staffFor($serviceId, $n),
            'service_id' => $serviceId,
            'start_utc' => Clock::db($start),
            'end_utc' => Clock::db($start->modify("+{$service->durationMinutes} minutes")),
            'customer_name' => $name,
            'customer_phone' => self::DEMO_PHONE,
            'customer_email' => $email,
            'notes' => '',
            'status' => $cancelled ? BookingStore::CANCELLED : BookingStore::CONFIRMED,
            'created_utc' => Clock::db($start->modify('-7 days')),
            'reminder_utc' => Clock::db($start->modify('-1 day')),
            'followup_utc' => Clock::db($start->modify('+3 hours')),
        ]);
    }

    /** A real A2 booking three to ten days ahead, so it can be cancelled (more than 12 hours before) and reminded. */
    private static function bookUpcoming(int $serviceId): bool
    {
        $catalog = new Catalog();
        $service = $catalog->service($serviceId);
        if (!$service) {
            return false;
        }
        $slots = new WpdbSlotRepository();
        $calculator = new AvailabilityCalculator(new SystemClock());
        foreach ($catalog->staffForService($serviceId) as $staff) {
            $schedule = $catalog->schedule($staff->id);
            for ($d = 3; $d <= 10; $d++) {
                $date = self::localDay(Clock::now(), $d)->format('Y-m-d');
                $dayStart = new \DateTimeImmutable($date . ' 00:00', $schedule->zone());
                $occupied = $slots->occupiedSlots($staff->id, new TimeRange($dayStart, $dayStart->modify('+1 day')));
                foreach ($calculator->freeStarts($service, $staff, $schedule, $date, $occupied) as $start) {
                    try {
                        $booking = (new BookingService($calculator, $slots))->book(new BookingRequest($staff->id, $service->id, $start), $service, $staff, $schedule);
                    } catch (\DomainException|SlotTaken) {
                        continue; // taken meanwhile: try the next start
                    }
                    $saved = (new BookingStore())->insert([
                        'staff_id' => $staff->id, 'service_id' => $service->id, 'start' => $booking->visit->start, 'end' => $booking->visit->end,
                        'name' => self::CLIENT_NAME, 'phone' => self::DEMO_PHONE, 'email' => self::CLIENT_EMAIL, 'notes' => '',
                    ]);
                    $slots->attach($staff->id, $booking->claimedSlots, $saved['id']);
                    return true;
                }
            }
        }
        return false;
    }

    private static function insertRedemption(int $accountId, \DateTimeImmutable $at): void
    {
        global $wpdb;
        $reward = RewardCatalogue::find('coffee-blowdry');
        if (!$reward) {
            return;
        }
        $wpdb->insert(Schema::table('points'), [
            'account_id' => $accountId, 'type' => EntryType::Redeem->value, 'points' => $reward->cost, 'at_utc' => Clock::db($at),
            'label' => $reward->name, 'reward_code' => 'LUMI-DEMO-KAWA',
        ], ['%d', '%s', '%d', '%s', '%s', '%s']);
    }

    /**
     * Twelve weeks of past salon traffic for the owner statistics: a fixed pattern (no randomness), some clients
     * come back, about one visit in twelve is cancelled. Only invented addresses under example.invalid.
     * @param list<int> $services
     */
    private static function history(array $services, \DateTimeImmutable $now): int
    {
        $made = 0;
        $n = 0;
        $weights = [0, 0, 0, 1, 2, 4, 4, 5, 6, 6, 7, 7, 3]; // service positions, frequent ones repeated
        for ($day = self::HISTORY_WEEKS * 7; $day >= 1; $day--) {
            $date = self::localDay($now, -$day);
            if ((int) $date->format('N') === 7) {
                continue; // closed on Sundays
            }
            $perDay = 3 + $day % 5 + self::WEEK_LOAD[intdiv($day - 1, 7) % count(self::WEEK_LOAD)]; // busier and quieter weeks
            for ($k = 0; $k < $perDay; $k++) {
                $n++;
                $client = ($n * 7 + $k) % self::HISTORY_CLIENTS;
                $hour = self::HOURS[($n * 5 + $day) % count(self::HOURS)];
                self::insertPast($services[$weights[$n % count($weights)]], $date->setTime($hour, ($n % 2) * 30), 'Klientka ' . ($client + 1), "history{$client}@example.invalid", $n % 12 === 0, $n);
                $made++;
            }
        }
        return $made;
    }
}
