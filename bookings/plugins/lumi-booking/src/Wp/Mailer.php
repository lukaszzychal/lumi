<?php

declare(strict_types=1);

namespace Lumi\Booking\Wp;

use Lumi\Booking\Mail\MailSection;
use Lumi\Booking\Mail\Message;
use Lumi\Booking\Mail\VisitMail;

/** Sends visit messages as HTML with a plain-text version. On the demo they stop in a test mailbox. */
final class Mailer
{
    /** @param array<string,mixed> $row booking table row */
    public function confirmation(array $row): bool
    {
        return self::send((string) $row['customer_email'], self::confirmationMessage($row));
    }

    /** @param array<string,mixed> $row */
    public static function confirmationMessage(array $row): Message
    {
        return VisitMail::confirmation(VisitContext::mailData($row), self::sections('confirmation', $row));
    }

    /** @param array<string,mixed> $row booking table row */
    public function reminder(array $row): bool
    {
        return self::send((string) $row['customer_email'], VisitMail::reminder(VisitContext::mailData($row)));
    }

    /** Thank-you after the visit (other plugins may add blocks, see sections()). @param array<string,mixed> $row booking table row */
    public function thankYou(array $row): bool
    {
        return self::send((string) $row['customer_email'], self::thankYouMessage($row));
    }

    /** The thank-you message itself (also shown in the booking's message preview). @param array<string,mixed> $row */
    public static function thankYouMessage(array $row): Message
    {
        return VisitMail::thankYou(VisitContext::mailData($row), self::sections('follow_up', $row));
    }

    /**
     * Blocks other plugins add to a visit e-mail through `lumi_mail_sections` ($sections, $kind, $row), where $kind is
     * "confirmation" or "follow_up" and each block is ['title', 'intro', 'items' => [[name, detail]], 'link' => [label, url] | null].
     * @param array<string,mixed> $row
     * @return list<MailSection>
     */
    private static function sections(string $kind, array $row): array
    {
        $sections = [];
        foreach ((array) apply_filters('lumi_mail_sections', [], $kind, $row) as $raw) {
            try {
                $sections[] = new MailSection(
                    (string) ($raw['title'] ?? ''),
                    (string) ($raw['intro'] ?? ''),
                    array_values(array_map(static fn ($i): array => [(string) ($i[0] ?? ''), (string) ($i[1] ?? '')], (array) ($raw['items'] ?? []))),
                    isset($raw['link'][0], $raw['link'][1]) ? [(string) $raw['link'][0], (string) $raw['link'][1]] : null,
                );
            } catch (\InvalidArgumentException $e) {
                error_log('lumi-booking: mail section skipped: ' . $e->getMessage());
            }
        }
        return $sections;
    }

    /** @param array<string,mixed> $row booking table row */
    public function cancelledBySalon(array $row): bool
    {
        return self::send((string) $row['customer_email'], VisitMail::cancelledBySalon(VisitContext::mailData($row)));
    }

    private static function send(string $to, Message $message): bool
    {
        // wp_mail has no argument for the plain-text version.
        $addText = static function ($mailer) use ($message): void {
            $mailer->AltBody = $message->text;
        };
        add_action('phpmailer_init', $addText);
        try {
            return wp_mail($to, $message->subject, $message->html, ['Content-Type: text/html; charset=UTF-8']);
        } finally {
            remove_action('phpmailer_init', $addText);
        }
    }
}
