<?php

declare(strict_types=1);

namespace Lumi\Client\Wp;

use Lumi\Booking\Domain\AvailabilityCalculator;
use Lumi\Booking\Domain\TimeRange;
use Lumi\Booking\Wp\BookingStore;
use Lumi\Booking\Wp\Catalog;
use Lumi\Booking\Wp\SystemClock;
use Lumi\Booking\Wp\WpdbSlotRepository;
use Lumi\Client\Domain\Auth\EmailAddress;
use Lumi\Client\Domain\Booking\BookingWeek;
use Lumi\Client\Domain\Booking\FreeSlots;

/**
 * Booking from the app. Catalogue and free hours come from the A2 classes; the booking itself goes through the A2
 * endpoint, so its validation, slot locking (unique slots in the database decide a race), extras and the
 * confirmation e-mail stay in one place. The e-mail is always the session's address: nobody books for someone else.
 */
final class Booking
{
    /** Same notice as A2 (Rest::MIN_NOTICE_MINUTES): no visit sooner than an hour from now. */
    private const MIN_NOTICE_MINUTES = 60;
    private const ZONE = 'Europe/Warsaw';

    public function __construct(private readonly Catalog $catalog = new Catalog())
    {
    }

    /** @return list<array{id:int,name:string,duration:int,price:string,group:string}> */
    public function services(): array
    {
        return array_map(static fn (array $s): array => [
            'id' => (int) $s['id'], 'name' => (string) $s['name'], 'duration' => (int) $s['duration'],
            'price' => (string) $s['price'], 'group' => (string) $s['group'],
        ], $this->catalog->serviceViews());
    }

    /** @return list<array{id:int,name:string,role:string}>|null null when there is no such service */
    public function staff(int $serviceId): ?array
    {
        if (!$this->catalog->service($serviceId)) {
            return null;
        }
        return array_map(fn ($s): array => ['id' => $s->id, 'name' => $s->name] + $this->catalog->staffView($s->id), $this->catalog->staffForService($serviceId));
    }

    /**
     * Seven days with their free hours. $staffId null means "dowolna osoba": every person who performs the service.
     *
     * @return list<array{date:string,starts:list<array{start:string,local:string,staff:list<int>}>}>|null null for an unknown service or person
     */
    public function week(int $serviceId, ?int $staffId, int $week): ?array
    {
        $service = $this->catalog->service($serviceId);
        if (!$service || !BookingWeek::allowed($week)) {
            return null;
        }
        $people = $this->catalog->staffForService($serviceId);
        if ($staffId !== null) {
            $people = array_values(array_filter($people, static fn ($s) => $s->id === $staffId));
            if ($people === []) {
                return null;
            }
        }
        $zone = new \DateTimeZone(self::ZONE);
        $calculator = new AvailabilityCalculator(new SystemClock(), self::MIN_NOTICE_MINUTES);
        $slots = new WpdbSlotRepository();
        $today = (new \DateTimeImmutable('now', $zone))->format('Y-m-d');
        $days = [];
        foreach (BookingWeek::days($today, $week) as $date) {
            $dayStart = new \DateTimeImmutable($date . ' 00:00', $zone);
            $range = new TimeRange($dayStart, $dayStart->modify('+1 day'));
            $byStaff = [];
            foreach ($people as $person) {
                $byStaff[$person->id] = $calculator->freeStarts($service, $person, $this->catalog->schedule($person->id), $date, $slots->occupiedSlots($person->id, $range));
            }
            $days[] = ['date' => $date, 'starts' => array_map(static fn (array $s): array => [
                'start' => Clock::iso($s['start']),
                'local' => $s['start']->setTimezone($zone)->format('H:i'),
                'staff' => $s['staff'],
            ], FreeSlots::merge($byStaff))];
        }
        return $days;
    }

    /**
     * Name and phone from the customer's latest booking, to fill the form in.
     *
     * @param list<array<string,mixed>> $rows newest first
     * @return array{name:string,phone:string,email:string}
     */
    public static function profile(EmailAddress $email, array $rows): array
    {
        $latest = $rows[0] ?? [];
        return ['name' => (string) ($latest['customer_name'] ?? ''), 'phone' => (string) ($latest['customer_phone'] ?? ''), 'email' => $email->value];
    }

    /**
     * @param array<string,mixed> $input fields from the app
     * @return array{status:int,body:array<string,mixed>,row:array<string,mixed>|null}
     */
    public function book(EmailAddress $email, array $input): array
    {
        $request = new \WP_REST_Request('POST', '/lumi/v1/bookings');
        $request->set_header('X-WP-Nonce', wp_create_nonce('wp_rest'));
        $request->set_header('Content-Type', 'application/json');
        $request->set_body((string) wp_json_encode([
            'service_id' => $input['service_id'] ?? null,
            'staff_id' => $input['staff_id'] ?? null,
            'start' => $input['start'] ?? null,
            'name' => is_string($input['name'] ?? null) ? $input['name'] : '',
            'phone' => is_string($input['phone'] ?? null) ? $input['phone'] : '',
            'notes' => is_string($input['notes'] ?? null) ? $input['notes'] : '',
            'consent' => ($input['consent'] ?? false) === true,
            'email' => $email->value,
        ]));
        $response = rest_do_request($request);
        $status = $response->get_status();
        if ($response->is_error()) {
            $error = $response->as_error();
            $data = (array) $error->get_error_data();
            return ['status' => $status, 'body' => ['code' => $error->get_error_code(), 'message' => $error->get_error_message(), 'errors' => (array) ($data['errors'] ?? [])], 'row' => null];
        }
        $token = (string) ($response->get_data()['token'] ?? '');
        return ['status' => $status, 'body' => [], 'row' => (new BookingStore())->findByToken($token)];
    }
}
