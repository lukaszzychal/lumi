<?php

declare(strict_types=1);

namespace Lumi\Booking\Wp;

use Lumi\Booking\Domain\CancellationPolicy;

/** Maile do klientki (zwykły tekst; w środowisku lokalnym trafiają do Mailpit). Szablon HTML dojdzie w osobnym plasterku. */
final class Mailer
{
    /** @param array<string,mixed> $row wiersz z tabeli rezerwacji */
    public function confirmation(array $row, string $serviceName, string $staffName): bool
    {
        $zone = new \DateTimeZone('Europe/Warsaw');
        $start = (new \DateTimeImmutable((string) $row['start_utc'], new \DateTimeZone('UTC')))->setTimezone($zone);
        $cancel = self::cancelUrl((string) $row['token']);
        $body = "Cześć {$row['customer_name']},\n\n"
            . 'Twoja wizyta w Studio Lumi (demo, fikcyjny salon) jest umówiona.' . "\n\n"
            . "Usługa: {$serviceName}\n"
            . "Osoba: {$staffName}\n"
            . 'Termin: ' . $start->format('Y-m-d') . ' o ' . $start->format('H:i') . "\n"
            . 'Adres: ul. Przykładowa 12, Warszawa' . "\n\n"
            . "Dodaj do kalendarza:\n" . self::calendarUrl((string) $row['token']) . "\n\n"
            . "Jeśli nie możesz przyjść, odwołaj wizytę (do " . CancellationPolicy::MIN_HOURS . " godzin przed terminem):\n{$cancel}\n\n"
            . "To wiadomość demonstracyjna.\n";
        return wp_mail((string) $row['customer_email'], 'Twoja wizyta w Studio Lumi: ' . $start->format('d.m.Y H:i'), $body);
    }

    /** @param array<string,mixed> $row booking table row */
    public function reminder(array $row, string $serviceName, string $staffName): bool
    {
        $start = (new \DateTimeImmutable((string) $row['start_utc'], new \DateTimeZone('UTC')))->setTimezone(new \DateTimeZone('Europe/Warsaw'));
        $cancel = self::cancelUrl((string) $row['token']);
        $body = "Cześć {$row['customer_name']},\n\n"
            . 'Przypominamy o Twojej wizycie w Studio Lumi (demo, fikcyjny salon).' . "\n\n"
            . "Usługa: {$serviceName}\n"
            . "Osoba: {$staffName}\n"
            . 'Termin: ' . $start->format('Y-m-d') . ' o ' . $start->format('H:i') . "\n"
            . 'Adres: ul. Przykładowa 12, Warszawa' . "\n\n"
            . 'Nie możesz przyjść? Odwołaj wizytę (do ' . CancellationPolicy::MIN_HOURS . " godzin przed terminem):\n{$cancel}\n\n"
            . "To wiadomość demonstracyjna.\n";
        return wp_mail((string) $row['customer_email'], 'Przypomnienie o wizycie w Studio Lumi: ' . $start->format('d.m.Y H:i'), $body);
    }

    /** Wiadomość po odwołaniu przez salon (atrapa: lokalnie trafia do Mailpit, nic nie wychodzi na zewnątrz). */
    public function cancelledBySalon(array $row, string $serviceName, string $staffName): bool
    {
        $start = (new \DateTimeImmutable((string) $row['start_utc'], new \DateTimeZone('UTC')))->setTimezone(new \DateTimeZone('Europe/Warsaw'));
        $body = "Cześć {$row['customer_name']},\n\n"
            . 'Niestety musimy odwołać Twoją wizytę w Studio Lumi (demo, fikcyjny salon). Przepraszamy za kłopot.' . "\n\n"
            . "Usługa: {$serviceName}\n"
            . "Osoba: {$staffName}\n"
            . 'Termin: ' . $start->format('Y-m-d') . ' o ' . $start->format('H:i') . "\n\n"
            . "Nowy termin umówisz tutaj:\n" . home_url('/rezerwacja/') . "\n\n"
            . "To wiadomość demonstracyjna.\n";
        return wp_mail((string) $row['customer_email'], 'Odwołana wizyta w Studio Lumi: ' . $start->format('d.m.Y H:i'), $body);
    }

    public static function calendarUrl(string $token): string
    {
        return rest_url("lumi/v1/bookings/{$token}/calendar");
    }

    public static function cancelUrl(string $token): string
    {
        return home_url('/odwolanie/?token=' . rawurlencode($token));
    }
}
