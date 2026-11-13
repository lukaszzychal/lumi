<?php

declare(strict_types=1);

namespace Lumi\Booking\Tests\Wp;

use Lumi\Booking\Wp\BookingInput;
use Lumi\Booking\Wp\InvalidInput;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class BookingInputTest extends TestCase
{
    /** @return array<string,mixed> */
    private function valid(array $override = []): array
    {
        return $override + [
            'service_id' => 5, 'staff_id' => 13, 'start' => '2026-11-05T09:30:00Z',
            'name' => 'Anna', 'phone' => '+48 600 100 200', 'email' => 'anna@example.com', 'notes' => '', 'consent' => true,
        ];
    }

    #[Test]
    public function accepts_valid_data_and_normalises_the_start_to_utc(): void
    {
        $in = BookingInput::fromArray($this->valid(['start' => '2026-11-05T10:30:00+01:00']));
        self::assertSame('2026-11-05 09:30', $in->start->format('Y-m-d H:i'));
        self::assertSame('UTC', $in->start->getTimezone()->getName());
        self::assertSame(5, $in->serviceId);
    }

    #[Test]
    public function reports_every_wrong_field_at_once(): void
    {
        try {
            BookingInput::fromArray(['service_id' => 'x', 'start' => 'jutro', 'name' => 'A', 'phone' => '12 34', 'email' => 'anna@', 'consent' => false]);
            self::fail('Oczekiwano InvalidInput');
        } catch (InvalidInput $e) {
            self::assertEqualsCanonicalizing(['service_id', 'staff_id', 'start', 'name', 'phone', 'email', 'consent'], array_keys($e->errors));
        }
    }

    #[Test]
    public function consent_is_required_even_when_everything_else_is_fine(): void
    {
        $this->expectException(InvalidInput::class);
        BookingInput::fromArray($this->valid(['consent' => false]));
    }

    #[Test]
    public function rejects_start_without_timezone_to_avoid_guessing(): void
    {
        $this->expectException(InvalidInput::class);
        BookingInput::fromArray($this->valid(['start' => '2026-11-05T09:30:00']));
    }

    #[Test]
    public function phone_must_have_nine_to_fifteen_digits_and_only_phone_characters(): void
    {
        foreach (['12345', 'abc123456789', '600-100-20x'] as $bad) {
            try {
                BookingInput::fromArray($this->valid(['phone' => $bad]));
                self::fail("Oczekiwano błędu dla $bad");
            } catch (InvalidInput $e) {
                self::assertArrayHasKey('phone', $e->errors);
            }
        }
        self::assertSame('600100200', preg_replace('/\D/', '', BookingInput::fromArray($this->valid(['phone' => '600 100 200']))->phone));
    }

    #[Test]
    public function notes_are_limited_to_500_characters(): void
    {
        $this->expectException(InvalidInput::class);
        BookingInput::fromArray($this->valid(['notes' => str_repeat('a', 501)]));
    }
}
