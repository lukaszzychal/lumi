<?php

declare(strict_types=1);

namespace Lumi\Booking\Wp;

use Lumi\Booking\Domain\AvailabilityCalculator;
use Lumi\Booking\Domain\BookingRejected;
use Lumi\Booking\Domain\BookingRequest;
use Lumi\Booking\Domain\BookingService;
use Lumi\Booking\Domain\CalendarFile;
use Lumi\Booking\Domain\CalendarLinks;
use Lumi\Booking\Domain\CancellationPolicy;
use Lumi\Booking\Domain\RejectionReason;
use Lumi\Booking\Domain\SlotTaken;
use Lumi\Booking\Domain\TimeRange;
use Lumi\Booking\Mail\Message;
use Lumi\Booking\Mail\VisitMail;

/**
 * REST API pluginu (przestrzeń lumi/v1). Odczyt katalogu i dostępności jest publiczny (dane niewrażliwe).
 * Zapis rezerwacji: nonce wp_rest, honeypot, limit prób, walidacja po stronie serwera; o kolizji rozstrzyga baza.
 * Nieoczekiwany błąd logiki rezerwacji kończy się odpowiedzią 501 bez szczegółów.
 */
final class Rest
{
    private const NS = 'lumi/v1';
    private const RATE_LIMIT = 10;      // prób rezerwacji na godzinę z jednego adresu
    private const TOKEN_LIMIT = 60; // odczyty i odwołania po tokenie na godzinę z jednego adresu
    private const MIN_NOTICE_MINUTES = 60;

    public static function register(): void
    {
        add_action('rest_api_init', static function (): void {
            $c = new self();
            register_rest_route(self::NS, '/services', ['methods' => 'GET', 'callback' => [$c, 'services'], 'permission_callback' => '__return_true']);
            register_rest_route(self::NS, '/services/(?P<id>\d+)/staff', ['methods' => 'GET', 'callback' => [$c, 'staffForService'], 'permission_callback' => '__return_true']);
            register_rest_route(self::NS, '/availability', ['methods' => 'GET', 'callback' => [$c, 'availability'], 'permission_callback' => '__return_true']);
            register_rest_route(self::NS, '/bookings', ['methods' => 'POST', 'callback' => [$c, 'createBooking'], 'permission_callback' => [$c, 'checkNonce']]);
            register_rest_route(self::NS, '/bookings/(?P<token>[0-9a-f]{32})', ['methods' => 'GET', 'callback' => [$c, 'showBooking'], 'permission_callback' => '__return_true']);
            register_rest_route(self::NS, '/bookings/(?P<token>[0-9a-f]{32})/calendar', ['methods' => 'GET', 'callback' => [$c, 'calendar'], 'permission_callback' => '__return_true']);
            register_rest_route(self::NS, '/bookings/(?P<token>[0-9a-f]{32})/mails', ['methods' => 'GET', 'callback' => [$c, 'mails'], 'permission_callback' => [self::class, 'mailPreviewEnabled']]);
            register_rest_route(self::NS, '/bookings/(?P<token>[0-9a-f]{32})/cancel', ['methods' => 'POST', 'callback' => [$c, 'cancelBooking'], 'permission_callback' => [$c, 'checkNonce']]);
        });
    }

    public function checkNonce(\WP_REST_Request $request): bool|\WP_Error
    {
        $nonce = (string) $request->get_header('X-WP-Nonce');
        if ($nonce === '' || !wp_verify_nonce($nonce, 'wp_rest')) {
            return new \WP_Error('lumi_bad_nonce', 'Odśwież stronę i spróbuj ponownie.', ['status' => 403]);
        }
        return true;
    }

    public function services(): \WP_REST_Response
    {
        return new \WP_REST_Response(['services' => (new Catalog())->serviceViews()]);
    }

    public function staffForService(\WP_REST_Request $request): \WP_REST_Response|\WP_Error
    {
        $catalog = new Catalog();
        $service = $catalog->service((int) $request['id']);
        if (!$service) {
            return new \WP_Error('lumi_not_found', 'Nie ma takiej usługi.', ['status' => 404]);
        }
        $staff = array_map(static fn ($s) => ['id' => $s->id, 'name' => $s->name] + $catalog->staffView($s->id), $catalog->staffForService($service->id));
        return new \WP_REST_Response(['staff' => $staff]);
    }

    public function availability(\WP_REST_Request $request): \WP_REST_Response|\WP_Error
    {
        $catalog = new Catalog();
        $service = $catalog->service((int) $request['service']);
        $staff = $catalog->staff((int) $request['staff']);
        $date = (string) $request['date'];
        if (!$service || !$staff || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !self::validDate($date)) {
            return new \WP_Error('lumi_bad_request', 'Podaj usługę, osobę i datę (RRRR-MM-DD).', ['status' => 400]);
        }
        $schedule = $catalog->schedule($staff->id);
        $zone = $schedule->zone();
        $dayStart = new \DateTimeImmutable($date . ' 00:00', $zone);
        try {
            $occupied = (new WpdbSlotRepository())->occupiedSlots($staff->id, new TimeRange($dayStart, $dayStart->modify('+1 day')));
            $starts = (new AvailabilityCalculator(new SystemClock(), self::MIN_NOTICE_MINUTES))->freeStarts($service, $staff, $schedule, $date, $occupied);
        } catch (\LogicException) {
            return $this->notReady();
        }
        $out = array_map(static fn (\DateTimeImmutable $s) => ['start' => $s->format('Y-m-d\TH:i:s\Z'), 'local' => $s->setTimezone($zone)->format('H:i')], $starts);
        return new \WP_REST_Response(['date' => $date, 'service' => $service->id, 'staff' => $staff->id, 'starts' => $out]);
    }

    public function createBooking(\WP_REST_Request $request): \WP_REST_Response|\WP_Error
    {
        $params = (array) $request->get_json_params();
        if (!empty($params['website'])) { // honeypot: pole niewidoczne dla ludzi
            return new \WP_Error('lumi_rejected', 'Nie udało się umówić wizyty.', ['status' => 400]);
        }
        if (!$this->allowAttempt('lumi_rl_', self::RATE_LIMIT)) {
            return new \WP_Error('lumi_rate_limited', 'Zbyt wiele prób. Spróbuj za godzinę.', ['status' => 429]);
        }
        try {
            $input = BookingInput::fromArray($params);
        } catch (InvalidInput $e) {
            return new \WP_Error('lumi_invalid', $e->getMessage(), ['status' => 422, 'errors' => $e->errors]);
        }

        $catalog = new Catalog();
        $service = $catalog->service($input->serviceId);
        $staff = $catalog->staff($input->staffId);
        if (!$service || !$staff) {
            return new \WP_Error('lumi_not_found', 'Nie ma takiej usługi lub osoby.', ['status' => 404]);
        }
        // Fields added by other plugins (e.g. a gift card code) are checked before any slot is taken.
        $extras = Extras::values($params);
        $extraErrors = $extras === [] ? [] : Extras::errors($extras, ['id' => $service->id, 'name' => $service->name, 'price' => (string) get_post_meta($service->id, Catalog::META_PRICE, true)]);
        if ($extraErrors !== []) {
            return new \WP_Error('lumi_invalid', 'Popraw zaznaczone pola.', ['status' => 422, 'errors' => $extraErrors]);
        }
        $slots = new WpdbSlotRepository();
        $domain = new BookingService(new AvailabilityCalculator(new SystemClock(), self::MIN_NOTICE_MINUTES), $slots);

        try {
            $booking = $domain->book(new BookingRequest($staff->id, $service->id, $input->start), $service, $staff, $catalog->schedule($staff->id));
        } catch (BookingRejected $e) {
            $status = $e->reason === RejectionReason::NotAvailable ? 409 : 422;
            return new \WP_Error('lumi_' . $e->reason->value, $this->rejectionMessage($e->reason), ['status' => $status]);
        } catch (SlotTaken) {
            return new \WP_Error('lumi_slot_taken', 'Ten termin przed chwilą zajęła inna osoba. Wybierz inny.', ['status' => 409]);
        } catch (\LogicException) {
            return $this->notReady();
        }

        $store = new BookingStore();
        try {
            $saved = $store->insert([
                'staff_id' => $staff->id, 'service_id' => $service->id,
                'start' => $booking->visit->start, 'end' => $booking->visit->end,
                'name' => $input->name, 'phone' => $input->phone, 'email' => $input->email, 'notes' => $input->notes,
            ]);
        } catch (\Throwable) {
            $slots->release($staff->id, $booking->claimedSlots); // nie zostawiamy zajętych slotów bez rezerwacji
            return new \WP_Error('lumi_error', 'Nie udało się zapisać rezerwacji. Spróbuj ponownie.', ['status' => 500]);
        }
        try {
            $slots->attach($staff->id, $booking->claimedSlots, $saved['id']);
        } catch (\Throwable) {
            $store->delete($saved['id']); // bez rezerwacji nie zostawiamy też zajętych slotów
            $slots->release($staff->id, $booking->claimedSlots);
            return new \WP_Error('lumi_error', 'Nie udało się zapisać rezerwacji. Spróbuj ponownie.', ['status' => 500]);
        }

        $row = $store->findByToken($saved['token']) ?? [];
        $notes = Extras::apply($extras, $row);
        if ($notes instanceof \WP_Error) {
            // The extra could not be applied (e.g. the card was spent a moment ago): no booking without it.
            $slots->releaseByBooking($saved['id']);
            $store->delete($saved['id']);
            $data = (array) $notes->get_error_data();
            return new \WP_Error('lumi_invalid', $notes->get_error_message(), ['status' => 409, 'errors' => (array) ($data['errors'] ?? [])]);
        }
        (new Mailer())->confirmation($row);

        $calendar = new CalendarLinks(VisitContext::calendarEvent($row));
        return new \WP_REST_Response([
            'token' => $saved['token'],
            'start' => $booking->visit->start->format('Y-m-d\TH:i:s\Z'),
            'end' => $booking->visit->end->format('Y-m-d\TH:i:s\Z'),
            'service' => $service->name,
            'staff' => $staff->name,
            'calendar_links' => ['google' => $calendar->google(), 'outlook' => $calendar->outlook(), 'office365' => $calendar->office365()],
            'calendar_url' => VisitContext::calendarUrl($saved['token']),
            'cancel_url' => VisitContext::cancelUrl($saved['token']),
            'notes' => $notes,
        ], 201);
    }

    public function showBooking(\WP_REST_Request $request): \WP_REST_Response|\WP_Error
    {
        if (!$this->allowAttempt('lumi_rl_t_', self::TOKEN_LIMIT)) {
            return new \WP_Error('lumi_rate_limited', 'Zbyt wiele prób. Spróbuj później.', ['status' => 429]);
        }
        $row = (new BookingStore())->findByToken((string) $request['token']);
        if (!$row) {
            return new \WP_Error('lumi_not_found', 'Nie znaleziono wizyty.', ['status' => 404]);
        }
        $catalog = new Catalog();
        $service = $catalog->service((int) $row['service_id']);
        $staff = $catalog->staff((int) $row['staff_id']);
        $start = new \DateTimeImmutable((string) $row['start_utc'], new \DateTimeZone('UTC'));
        return new \WP_REST_Response([
            'status' => $row['status'],
            'service' => $service?->name,
            'staff' => $staff?->name,
            'start' => $start->format('Y-m-d\TH:i:s\Z'),
            'can_cancel' => $row['status'] === BookingStore::CONFIRMED && $this->hoursUntil($start) >= CancellationPolicy::MIN_HOURS,
        ]);
    }

    /** The preview is a demo feature: the site owner turns it on with a filter. */
    public static function mailPreviewEnabled(): bool
    {
        return (bool) apply_filters('lumi_mail_preview', false);
    }

    /** The client's own messages, so that a demo visitor can see them without a mailbox. */
    public function mails(\WP_REST_Request $request): \WP_REST_Response|\WP_Error
    {
        if (!$this->allowAttempt('lumi_rl_t_', self::TOKEN_LIMIT)) {
            return new \WP_Error('lumi_rate_limited', 'Zbyt wiele prób. Spróbuj później.', ['status' => 429]);
        }
        $row = (new BookingStore())->findByToken((string) $request['token']);
        if (!$row) {
            return new \WP_Error('lumi_not_found', 'Nie znaleziono wizyty.', ['status' => 404]);
        }
        $data = VisitContext::mailData($row);
        $view = static fn (string $label, Message $m): array => ['label' => $label, 'subject' => $m->subject, 'html' => $m->html];
        return new \WP_REST_Response(['mails' => [
            $view('Potwierdzenie', VisitMail::confirmation($data)),
            $view('Przypomnienie', VisitMail::reminder($data)),
            $view('Po wizycie', Mailer::thankYouMessage($row)),
            $view('Odwołanie', VisitMail::cancelledBySalon($data)),
        ]], 200, ['Cache-Control' => 'no-store, max-age=0']);
    }

    /** The visit as a file for the client's calendar (.ics). */
    public function calendar(\WP_REST_Request $request): \WP_REST_Response|\WP_Error
    {
        if (!$this->allowAttempt('lumi_rl_t_', self::TOKEN_LIMIT)) {
            return new \WP_Error('lumi_rate_limited', 'Zbyt wiele prób. Spróbuj później.', ['status' => 429]);
        }
        $row = (new BookingStore())->findByToken((string) $request['token']);
        if (!$row || $row['status'] !== BookingStore::CONFIRMED) {
            return new \WP_Error('lumi_not_found', 'Nie znaleziono wizyty.', ['status' => 404]);
        }
        $ics = (new CalendarFile(VisitContext::calendarEvent($row)))->toString();

        // REST answers are JSON; this one route sends the file itself.
        add_filter('rest_pre_serve_request', static function (bool $served, \WP_HTTP_Response $result) use ($ics): bool {
            if ($served || $result->get_data() !== $ics) {
                return $served;
            }
            echo $ics;
            return true;
        }, 10, 2);
        return new \WP_REST_Response($ics, 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'inline; filename="wizyta-studio-lumi.ics"',
            'Cache-Control' => 'no-store, max-age=0',
        ]);
    }

    public function cancelBooking(\WP_REST_Request $request): \WP_REST_Response|\WP_Error
    {
        if (!$this->allowAttempt('lumi_rl_t_', self::TOKEN_LIMIT)) {
            return new \WP_Error('lumi_rate_limited', 'Zbyt wiele prób. Spróbuj później.', ['status' => 429]);
        }
        $store = new BookingStore();
        $row = $store->findByToken((string) $request['token']);
        if (!$row) {
            return new \WP_Error('lumi_not_found', 'Nie znaleziono wizyty.', ['status' => 404]);
        }
        if ($row['status'] !== BookingStore::CONFIRMED) {
            return new \WP_Error('lumi_already_cancelled', 'Ta wizyta jest już odwołana.', ['status' => 409]);
        }
        $start = new \DateTimeImmutable((string) $row['start_utc'], new \DateTimeZone('UTC'));
        if ($this->hoursUntil($start) < CancellationPolicy::MIN_HOURS) {
            return new \WP_Error('lumi_too_late', 'Wizytę można odwołać najpóźniej ' . CancellationPolicy::MIN_HOURS . ' godzin przed terminem. Zadzwoń do salonu.', ['status' => 409]);
        }
        (new WpdbSlotRepository())->releaseByBooking((int) $row['id']);
        $store->markCancelled((int) $row['id']);
        do_action('lumi_booking_cancelled', $row);
        return new \WP_REST_Response(['status' => BookingStore::CANCELLED]);
    }

    private function hoursUntil(\DateTimeImmutable $start): float
    {
        return ($start->getTimestamp() - (new SystemClock())->now()->getTimestamp()) / 3600;
    }

    /**
     * Limit prób na godzinę dla adresu klienta (osobny licznik na grupę: rezerwacje, odwołania i odczyt tokenu).
     * Za proxy REMOTE_ADDR jest adresem proxy: podaj prawdziwy adres filtrem `lumi_client_ip`.
     * Licznik w transiencie nie jest atomowy; do dema wystarcza, przy produkcji użyj cache obiektowego lub limitu na serwerze WWW.
     */
    private function allowAttempt(string $prefix, int $limit): bool
    {
        $ip = (string) apply_filters('lumi_client_ip', isset($_SERVER['REMOTE_ADDR']) ? (string) $_SERVER['REMOTE_ADDR'] : 'unknown');
        $key = $prefix . md5($ip);
        $count = (int) get_transient($key);
        if ($count >= $limit) {
            return false;
        }
        set_transient($key, $count + 1, HOUR_IN_SECONDS);
        return true;
    }

    private function rejectionMessage(RejectionReason $r): string
    {
        return match ($r) {
            RejectionReason::StaffDoesNotPerformService => 'Ta osoba nie wykonuje wybranej usługi.',
            RejectionReason::NotOnGrid => 'Wybierz godzinę z listy wolnych terminów.',
            RejectionReason::NotAvailable => 'Ten termin nie jest już dostępny. Wybierz inny.',
        };
    }

    private function notReady(): \WP_Error
    {
        return new \WP_Error('lumi_core_not_ready', 'Rezerwacja online jest chwilowo niedostępna. Zadzwoń do salonu: +48 000 000 000.', ['status' => 501]);
    }

    private static function validDate(string $d): bool
    {
        $dt = \DateTimeImmutable::createFromFormat('!Y-m-d', $d);
        return $dt !== false && $dt->format('Y-m-d') === $d;
    }
}
