<?php

declare(strict_types=1);

namespace Lumi\Booking\Wp;

/**
 * Dane dla panelu właścicielki (Vue): rezerwacje w zakresie dni i godziny pracy zespołu.
 * Tylko dla administratora (uprawnienie + nonce ciasteczka WordPressa). Widoki liczy front, tu są surowe dane.
 */
final class AdminRest
{
    public const MAX_DAYS = 14;

    public static function register(): void
    {
        add_action('rest_api_init', static function (): void {
            register_rest_route('lumi/v1', '/admin/overview', [
                'methods' => 'GET',
                'callback' => [new self(), 'overview'],
                'permission_callback' => [Access::class, 'canManage'],
                'args' => [
                    'from' => ['type' => 'string', 'validate_callback' => static fn ($v): bool => self::isValidDate((string) $v)],
                    'days' => ['type' => 'integer', 'default' => 1, 'minimum' => 1, 'maximum' => self::MAX_DAYS],
                ],
            ]);
            register_rest_route('lumi/v1', '/admin/bookings/(?P<id>\\d+)/cancel', [
                'methods' => 'POST',
                'callback' => [new self(), 'cancel'],
                'permission_callback' => [Access::class, 'canManage'],
            ]);
        });
    }

    /** Odwołanie przez właścicielkę: bez limitu godzin (limit dotyczy klientki), zwalnia sloty. */
    public function cancel(\WP_REST_Request $request): \WP_REST_Response|\WP_Error
    {
        $store = new BookingStore();
        $row = $store->findById((int) $request['id']);
        if (!$row) {
            return new \WP_Error('lumi_not_found', 'Nie znaleziono wizyty.', ['status' => 404]);
        }
        if ($row['status'] !== BookingStore::CONFIRMED) {
            return new \WP_Error('lumi_already_cancelled', 'Ta wizyta jest już odwołana.', ['status' => 409]);
        }
        (new WpdbSlotRepository())->releaseByBooking((int) $row['id']);
        $store->markCancelled((int) $row['id']);
        // Mail to atrapa (Mailpit); jego błąd nie cofa odwołania.
        $mailed = false;
        try {
            $mailed = (new Mailer())->cancelledBySalon($row, get_the_title((int) $row['service_id']), get_the_title((int) $row['staff_id']));
        } catch (\Throwable) {
            $mailed = false;
        }
        return new \WP_REST_Response(['id' => (int) $row['id'], 'status' => BookingStore::CANCELLED, 'mailed' => $mailed]);
    }

    public function overview(\WP_REST_Request $request): \WP_REST_Response|\WP_Error
    {
        global $wpdb;
        $zone = new \DateTimeZone('Europe/Warsaw');
        $from = (string) ($request['from'] ?: (new \DateTimeImmutable('now', $zone))->format('Y-m-d'));
        $days = max(1, min(self::MAX_DAYS, (int) ($request['days'] ?: 1)));
        $start = new \DateTimeImmutable($from . ' 00:00:00', $zone);
        $end = $start->modify("+{$days} days");

        $dates = [];
        for ($i = 0; $i < $days; $i++) {
            $dates[] = $start->modify("+{$i} days")->format('Y-m-d');
        }

        $catalog = new Catalog();
        $staffRows = get_posts(['post_type' => Catalog::STAFF, 'numberposts' => -1, 'post_status' => 'publish', 'orderby' => 'title', 'order' => 'ASC']);
        $names = [];
        $staff = [];
        foreach ($staffRows as $post) {
            $schedule = $catalog->schedule($post->ID);
            $work = [];
            foreach ($dates as $date) {
                $work[$date] = array_sum(array_map(static fn ($w) => $w->minutes(), $schedule->windowsFor($date)));
            }
            $names[$post->ID] = $post->post_title;
            $staff[] = ['id' => $post->ID, 'name' => $post->post_title, 'workMinutes' => $work];
        }

        $table = Schema::bookingsTable();
        $utc = new \DateTimeZone('UTC');
        $rows = $wpdb->get_results($wpdb->prepare(
            "SELECT id, staff_id, service_id, start_utc, end_utc, customer_name, customer_phone, customer_email, notes, status, created_utc, reminder_utc FROM {$table}
             WHERE status = %s AND start_utc >= %s AND start_utc < %s ORDER BY start_utc ASC, id ASC",
            BookingStore::CONFIRMED,
            $start->setTimezone($utc)->format('Y-m-d H:i:s'),
            $end->setTimezone($utc)->format('Y-m-d H:i:s'),
        ), ARRAY_A) ?: [];

        $full = Access::canSeeFullContact();
        $bookings = [];
        foreach ($rows as $r) {
            $sample = DemoBookings::isSample((string) $r['customer_email']);
            $s = new \DateTimeImmutable($r['start_utc'], $utc);
            $e = new \DateTimeImmutable($r['end_utc'], $utc);
            $bookings[] = [
                'id' => (int) $r['id'],
                'staffId' => (int) $r['staff_id'],
                'staff' => $names[(int) $r['staff_id']] ?? '',
                'service' => get_the_title((int) $r['service_id']),
                'customer' => self::shortName((string) $r['customer_name']),
                'phone' => $full || $sample ? (string) $r['customer_phone'] : self::maskPhone((string) $r['customer_phone']),
                'phoneHref' => $full && !$sample ? 'tel:' . preg_replace('/[^+\d]/', '', (string) $r['customer_phone']) : null,
                'email' => $full || $sample ? (string) $r['customer_email'] : self::maskEmail((string) $r['customer_email']),
                'notes' => $full || $sample ? (string) $r['notes'] : null, // null: hidden, a visitor may have typed anything
                'price' => (string) get_post_meta((int) $r['service_id'], Catalog::META_PRICE, true),
                'bookedAt' => self::localDateTime((string) $r['created_utc'], $zone),
                'remindedAt' => $r['reminder_utc'] ? self::localDateTime((string) $r['reminder_utc'], $zone) : null,
                'date' => $s->setTimezone($zone)->format('Y-m-d'),
                'start' => $s->setTimezone($zone)->format('H:i'),
                'end' => $e->setTimezone($zone)->format('H:i'),
                'minutes' => (int) (($e->getTimestamp() - $s->getTimestamp()) / 60),
                'status' => (string) $r['status'],
            ];
        }

        return new \WP_REST_Response(['from' => $from, 'days' => $dates, 'staff' => $staff, 'bookings' => $bookings]);
    }

    /** Data YYYY-MM-DD, która istnieje w kalendarzu (2026-13-45 odpada). */
    public static function isValidDate(string $d): bool
    {
        $dt = \DateTimeImmutable::createFromFormat('!Y-m-d', $d);
        return $dt !== false && $dt->format('Y-m-d') === $d;
    }

    /** „+48 600 100 203” -> „••• 203” (public demo account). */
    public static function maskPhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';
        return trim('••• ' . substr($digits, -3));
    }

    /** „anna@example.com” -> „a•••@example.com” (public demo account). */
    public static function maskEmail(string $email): string
    {
        $at = strrpos($email, '@');
        return $at === false || $at === 0 ? '•••' : mb_substr($email, 0, 1) . '•••' . substr($email, $at);
    }

    private static function localDateTime(string $utc, \DateTimeZone $zone): string
    {
        return (new \DateTimeImmutable($utc, new \DateTimeZone('UTC')))->setTimezone($zone)->format('Y-m-d H:i');
    }

    /** „Anna Kowalska” -> „Anna K.” (panel na wspólnym ekranie salonu nie pokazuje pełnych nazwisk). */
    public static function shortName(string $full): string
    {
        $parts = preg_split('/\s+/', trim($full)) ?: [];
        if (count($parts) < 2) {
            return $parts[0] ?? '';
        }
        return $parts[0] . ' ' . mb_strtoupper(mb_substr(end($parts), 0, 1)) . '.';
    }
}
