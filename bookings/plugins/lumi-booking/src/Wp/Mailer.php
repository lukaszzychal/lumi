<?php

declare(strict_types=1);

namespace Lumi\Booking\Wp;

use Lumi\Booking\Mail\Message;
use Lumi\Booking\Mail\VisitMail;

/** Sends visit messages as HTML with a plain-text version. On the demo they stop in a test mailbox. */
final class Mailer
{
    /** @param array<string,mixed> $row booking table row */
    public function confirmation(array $row): bool
    {
        return self::send((string) $row['customer_email'], VisitMail::confirmation(VisitContext::mailData($row)));
    }

    /** @param array<string,mixed> $row booking table row */
    public function reminder(array $row): bool
    {
        return self::send((string) $row['customer_email'], VisitMail::reminder(VisitContext::mailData($row)));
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
