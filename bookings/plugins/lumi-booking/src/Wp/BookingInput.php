<?php

declare(strict_types=1);

namespace Lumi\Booking\Wp;

/** Walidacja danych żądania rezerwacji (czyste PHP, testowane PHPUnit-em). Komunikaty po polsku, pole => komunikat. */
final readonly class BookingInput
{
    public function __construct(
        public int $serviceId,
        public int $staffId,
        public \DateTimeImmutable $start,
        public string $name,
        public string $phone,
        public string $email,
        public string $notes,
    ) {
    }

    /**
     * @param array<string,mixed> $data
     * @throws InvalidInput gdy dane są błędne (z mapą błędów po polach)
     */
    public static function fromArray(array $data): self
    {
        $errors = [];

        $serviceId = filter_var($data['service_id'] ?? null, FILTER_VALIDATE_INT);
        if ($serviceId === false || $serviceId < 1) {
            $errors['service_id'] = 'Wybierz usługę.';
        }
        $staffId = filter_var($data['staff_id'] ?? null, FILTER_VALIDATE_INT);
        if ($staffId === false || $staffId < 1) {
            $errors['staff_id'] = 'Wybierz osobę.';
        }

        $start = null;
        $rawStart = $data['start'] ?? null;
        if (is_string($rawStart) && preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}(:\d{2})?(Z|[+-]\d{2}:\d{2})$/', $rawStart)) {
            try {
                $start = (new \DateTimeImmutable($rawStart))->setTimezone(new \DateTimeZone('UTC'));
            } catch (\Exception) {
                $start = null;
            }
        }
        if ($start === null) {
            $errors['start'] = 'Wybierz termin.';
        }

        $name = trim((string) ($data['name'] ?? ''));
        if (mb_strlen($name) < 2 || mb_strlen($name) > 120) {
            $errors['name'] = 'Podaj imię (2-120 znaków).';
        }

        $phone = trim((string) ($data['phone'] ?? ''));
        $digits = preg_replace('/\D+/', '', $phone) ?? '';
        if (!preg_match('/^[0-9 +()\-]+$/', $phone) || strlen($digits) < 9 || strlen($digits) > 15) {
            $errors['phone'] = 'Numer jest za krótki lub zawiera niedozwolone znaki. Wpisz 9 cyfr.';
        }

        $email = trim((string) ($data['email'] ?? ''));
        if ($email === '' || mb_strlen($email) > 190 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'Podaj poprawny adres e-mail.';
        }

        $notes = trim((string) ($data['notes'] ?? ''));
        if (mb_strlen($notes) > 500) {
            $errors['notes'] = 'Uwagi mogą mieć do 500 znaków.';
        }

        $consent = $data['consent'] ?? false;
        if ($consent !== true && $consent !== 'true' && $consent !== 1 && $consent !== '1') {
            $errors['consent'] = 'Zgoda na przetwarzanie danych jest wymagana do umówienia wizyty.';
        }

        if ($errors !== []) {
            throw new InvalidInput($errors);
        }
        /** @var int $serviceId @var int $staffId @var \DateTimeImmutable $start */
        return new self($serviceId, $staffId, $start, $name, $phone, $email, $notes);
    }
}
