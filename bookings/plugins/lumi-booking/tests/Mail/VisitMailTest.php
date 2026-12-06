<?php

declare(strict_types=1);

namespace Lumi\Booking\Tests\Mail;

use Lumi\Booking\Mail\MailSection;
use Lumi\Booking\Mail\VisitMail;
use Lumi\Booking\Mail\VisitMailData;
use Lumi\Booking\Tests\Support\Fixtures;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class VisitMailTest extends TestCase
{
    private const CANCEL = 'https://lumi.test/odwolanie/?token=abc&x=1';

    private function data(string $name = 'Anna'): VisitMailData
    {
        return new VisitMailData($name, 'Strzyżenie damskie', 'Jakub', Fixtures::utc('2026-12-01 10:30'), 'ul. Przykładowa 12, Warszawa',
            self::CANCEL, 'https://lumi.test/ics', 'https://calendar.google.com/x', 'https://lumi.test/rezerwacja/');
    }

    #[Test]
    public function confirmation_says_what_when_where_and_how_to_cancel_in_both_versions(): void
    {
        $mail = VisitMail::confirmation($this->data());
        self::assertSame('Twoja wizyta w Studio Lumi: 01.12.2026 10:30', $mail->subject);
        foreach ([$mail->text, $mail->html] as $body) {
            foreach (['Anna', 'Strzyżenie damskie', 'Jakub', 'wtorek, 1 grudnia 2026, 10:30', 'ul. Przykładowa 12, Warszawa', '12 godzin'] as $part) {
                self::assertStringContainsString($part, $body);
            }
        }
        self::assertStringContainsString(self::CANCEL, $mail->text);
        self::assertStringContainsString('href="https://lumi.test/odwolanie/?token=abc&amp;x=1"', $mail->html);
        self::assertStringContainsString('href="https://calendar.google.com/x"', $mail->html);
        self::assertStringContainsString('href="https://lumi.test/ics"', $mail->html);
    }

    #[Test]
    public function reminder_repeats_the_term_and_the_cancellation_link(): void
    {
        $mail = VisitMail::reminder($this->data());
        self::assertSame('Przypomnienie o wizycie w Studio Lumi: 01.12.2026 10:30', $mail->subject);
        self::assertStringContainsString(self::CANCEL, $mail->text);
        self::assertStringContainsString('wtorek, 1 grudnia 2026, 10:30', $mail->html);
    }

    #[Test]
    public function cancellation_by_the_salon_offers_a_new_visit_and_no_dead_links(): void
    {
        $mail = VisitMail::cancelledBySalon($this->data());
        self::assertSame('Odwołana wizyta w Studio Lumi: 01.12.2026 10:30', $mail->subject);
        foreach ([$mail->text, $mail->html] as $body) {
            self::assertStringContainsString('https://lumi.test/rezerwacja/', $body);
            self::assertStringNotContainsString('token=', $body);
            self::assertStringNotContainsString('calendar.google.com', $body);
        }
    }

    #[Test]
    public function text_typed_by_a_client_cannot_become_markup(): void
    {
        $html = VisitMail::confirmation($this->data('<img src=x onerror=alert(1)>"'))->html;
        self::assertStringNotContainsString('<img', $html);
        self::assertStringContainsString('&lt;img src=x', $html);
    }

    #[Test]
    public function html_is_self_contained_and_has_a_language_and_title(): void
    {
        $html = VisitMail::confirmation($this->data())->html;
        self::assertStringContainsString('<html lang="pl">', $html);
        self::assertStringContainsString('<title>Twoja wizyta w Studio Lumi: 01.12.2026 10:30</title>', $html);
        self::assertDoesNotMatchRegularExpression('/<(img|script|link|iframe)\b|url\(/i', $html);
    }

    #[Test]
    public function thank_you_after_the_visit_invites_back_and_carries_extra_sections(): void
    {
        $section = new MailSection('Polecamy po tej wizycie', 'Marta poleca do domu:', [['Maska <b>z keratyną</b>', 'Raz w tygodniu, 69 zł']], ['Zobacz zestaw', 'https://lumi.test/sklep/?wizyta=odbudowa&x=1']);
        $mail = VisitMail::thankYou($this->data(), [$section]);
        self::assertSame('Dziękujemy za wizytę w Studio Lumi: 01.12.2026 10:30', $mail->subject);
        foreach ([$mail->text, $mail->html] as $body) {
            foreach (['Anna', 'Strzyżenie damskie', 'Jakub', 'Polecamy po tej wizycie', 'Marta poleca do domu:', 'Raz w tygodniu, 69 zł', 'https://lumi.test/rezerwacja/'] as $part) {
                self::assertStringContainsString($part, $body);
            }
            self::assertStringNotContainsString('token=', $body, 'nothing to cancel after the visit');
        }
        self::assertStringContainsString('https://lumi.test/sklep/?wizyta=odbudowa&x=1', $mail->text);
        self::assertStringContainsString('href="https://lumi.test/sklep/?wizyta=odbudowa&amp;x=1"', $mail->html);
        self::assertStringContainsString('&lt;b&gt;z keratyną&lt;/b&gt;', $mail->html, 'section text is escaped');
    }

    #[Test]
    public function thank_you_without_sections_still_reads_well(): void
    {
        $mail = VisitMail::thankYou($this->data(), []);
        self::assertStringContainsString('Umów kolejną wizytę', $mail->html);
        self::assertStringNotContainsString('Polecamy', $mail->text);
    }

    #[Test]
    public function a_section_link_must_be_a_web_address(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new MailSection('X', '', [], ['Klik', 'javascript:alert(1)']);
    }
}
