<?php

declare(strict_types=1);

namespace Lumi\Booking\Wp;

/** Polecenia WP-CLI: `wp lumi seed`. */
final class Cli
{
    /**
     * Zakłada dane demo: 8 usług i 3 osoby (fikcyjny salon). Można uruchamiać wielokrotnie.
     *
     * ## EXAMPLES
     *
     *     wp lumi seed
     */
    public function seed(): void
    {
        $r = Seeder::run();
        \WP_CLI::success("Dane demo gotowe: usług {$r['services']}, osób {$r['staff']}.");
    }

    /**
     * Sends due visit reminders now (the same job runs hourly from WP-Cron).
     *
     * @subcommand send-reminders
     */
    public function send_reminders(): void
    {
        \WP_CLI::success('Reminders sent: ' . (new ReminderJob())->run());
    }

    /**
     * Sends due thank-you e-mails after visits now (the same job runs hourly from WP-Cron).
     *
     * @subcommand send-follow-ups
     */
    public function send_follow_ups(): void
    {
        \WP_CLI::success('Thank-you e-mails sent: ' . (new FollowUpJob())->run());
    }

    /**
     * Creates or refreshes the public demo account (panel only).
     *
     * @subcommand demo-user
     */
    public function demo_user(): void
    {
        Access::ensureDemoUser(getenv('DEMO_PUBLIC_PASSWORD') ?: 'lumi-demo');
        \WP_CLI::success('Demo account ready: ' . Access::DEMO_LOGIN);
    }

    /**
     * @subcommand demo-bookings
     *
     * Wstawia przykładowe wizyty na bieżący i następny tydzień (do panelu). Dane fikcyjne. Wielokrotne uruchomienie odtwarza je od nowa.
     *
     * ## EXAMPLES
     *
     *     wp lumi demo-bookings
     */
    public function demo_bookings(): void
    {
        global $wpdb;
        $table = Schema::bookingsTable();
        $old = $wpdb->get_col("SELECT id FROM {$table} WHERE customer_email LIKE '" . DemoBookings::EMAIL_LIKE . "'") ?: [];
        $slots = new WpdbSlotRepository();
        foreach ($old as $id) {
            $slots->releaseByBooking((int) $id);
            (new BookingStore())->delete((int) $id);
        }

        $catalog = new Catalog();
        $zone = new \DateTimeZone('Europe/Warsaw');
        $utc = new \DateTimeZone('UTC');
        $serviceIds = array_map(static fn ($p) => $p->ID, get_posts(['post_type' => Catalog::SERVICE, 'numberposts' => -1, 'orderby' => 'ID', 'order' => 'ASC']));
        $staffPosts = get_posts(['post_type' => Catalog::STAFF, 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC']);
        $names = ['Anna Kowalska', 'Magda Sobczak', 'Piotr Wilk', 'Zofia Bielska', 'Ewa Malik', 'Karolina Pawlak', 'Tomasz Rutkowski', 'Iga Nowak', 'Marek Lis', 'Julia Zając', 'Paulina Dąbrowska', 'Kamil Jabłoński', 'Natalia Wrona', 'Olga Mazur', 'Jan Kwiatkowski', 'Alicja Pietrzak', 'Bartosz Sikora', 'Hanna Górska', 'Michał Baran', 'Dorota Lewandowska', 'Rafał Kubiak', 'Agnieszka Szymańska', 'Łukasz Zawadzki', 'Weronika Adamska'];
        $monday = (new \DateTimeImmutable('now', $zone))->modify('monday this week')->setTime(0, 0);
        $n = 0;
        $made = 0;
        foreach ($staffPosts as $si => $post) {
            $schedule = $catalog->schedule($post->ID);
            for ($d = 0; $d < 14; $d++) {
                $date = $monday->modify("+{$d} days")->format('Y-m-d');
                $windows = $schedule->windowsFor($date);
                if (!$windows) {
                    continue;
                }
                $count = 2 + (($si * 3 + $d * 2) % 4); // 2..5 wizyt dziennie, deterministycznie
                $cursor = new \DateTimeImmutable('@' . (int) (ceil($windows[0]->start->getTimestamp() / 1800) * 1800)); // pierwszy start na siatce 30 min (okno może zaczynać się np. o 09:15)
                for ($k = 0; $k < $count; $k++) {
                    $service = $catalog->service($serviceIds[($n + $si) % count($serviceIds)]);
                    $n++;
                    if (!$service) {
                        continue;
                    }
                    $start = $cursor; // zawsze na siatce 30 min, tak jak prawdziwa rezerwacja
                    $end = $start->modify("+{$service->durationMinutes} minutes");
                    $inWindow = false;
                    foreach ($windows as $w) {
                        $inWindow = $inWindow || ($start >= $w->start && $end <= $w->end);
                    }
                    if (!$inWindow) {
                        break;
                    }
                    $cells = [];
                    $blockEnd = $start->modify('+' . (\Lumi\Booking\Domain\SlotGrid::slotCount($service->occupiedMinutes()) * \Lumi\Booking\Domain\SlotGrid::INTERVAL_MINUTES) . ' minutes'); // sloty po 30 min, jak w BookingService
                    for ($t = $start; $t < $blockEnd; $t = $t->modify('+30 minutes')) {
                        $cells[] = $t;
                    }
                    try {
                        $slots->claim($post->ID, $cells);
                    } catch (\Lumi\Booking\Domain\SlotTaken) {
                        $cursor = $blockEnd;
                        continue;
                    }
                    $row = (new BookingStore())->insert([
                        'staff_id' => $post->ID, 'service_id' => $service->id, 'start' => $start->setTimezone($utc), 'end' => $end->setTimezone($utc),
                        'name' => $names[($n * 5) % count($names)], 'phone' => DemoBookings::phone($n), 'email' => DemoBookings::email($n), 'notes' => DemoBookings::NOTES[$n % count(DemoBookings::NOTES)],
                    ]);
                    $slots->attach($post->ID, $cells, $row['id']);
                    $made++;
                    $cursor = $blockEnd->modify('+' . ((($k + $d) % 2) * 30) . ' minutes'); // koniec zajętych slotów (siatka 30 min), co druga wizyta z przerwą
                }
            }
        }
        \WP_CLI::success("Wstawiono $made wizyt demo (dwa tygodnie od {$monday->format('Y-m-d')}).");
    }
}
