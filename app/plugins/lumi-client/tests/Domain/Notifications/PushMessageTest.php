<?php

declare(strict_types=1);

namespace Lumi\Client\Tests\Domain\Notifications;

use Lumi\Client\Domain\Notifications\PushMessage;
use PHPUnit\Framework\TestCase;

final class PushMessageTest extends TestCase
{
    public function test_the_reminder_shows_the_warsaw_time_in_polish_without_personal_data(): void
    {
        // 2026-12-11 09:00 UTC is 10:00 in Warsaw (winter).
        $message = PushMessage::reminder(7, 'Manicure hybrydowy', new \DateTimeImmutable('2026-12-11 09:00Z'));

        self::assertSame('Manicure hybrydowy: piątek, 11 grudnia, 10:00. Studio Lumi, ul. Przykładowa 12.', $message->body);
        self::assertSame('visit-7', $message->tag);
    }

    public function test_summer_time_is_respected(): void
    {
        $message = PushMessage::reminder(1, 'Strzyżenie', new \DateTimeImmutable('2026-07-01 08:00Z'));

        self::assertStringContainsString('środa, 1 lipca, 10:00', $message->body);
    }
}
