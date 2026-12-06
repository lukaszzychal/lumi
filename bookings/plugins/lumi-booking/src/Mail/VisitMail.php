<?php

declare(strict_types=1);

namespace Lumi\Booking\Mail;

use Lumi\Booking\Domain\CancellationPolicy;

/** Messages about a visit, as plain text and HTML built from the same parts. No WordPress functions. */
final class VisitMail
{
    private const ZONE = 'Europe/Warsaw';
    private const DAYS = ['niedziela', 'poniedziałek', 'wtorek', 'środa', 'czwartek', 'piątek', 'sobota'];
    private const MONTHS = ['stycznia', 'lutego', 'marca', 'kwietnia', 'maja', 'czerwca', 'lipca', 'sierpnia', 'września', 'października', 'listopada', 'grudnia'];
    private const FOOTER = 'To wiadomość demonstracyjna. Studio Lumi to wymyślony salon.';

    /** @param list<MailSection> $sections extra blocks from other plugins */
    public static function confirmation(VisitMailData $d, array $sections = []): Message
    {
        return self::compose(
            $d,
            'Twoja wizyta w Studio Lumi',
            'Wizyta umówiona',
            'Do zobaczenia. Poniżej szczegóły Twojej wizyty.',
            [['Dodaj do kalendarza Google', $d->googleCalendarUrl], ['Inny kalendarz (plik .ics)', $d->calendarFileUrl]],
            ['Odwołaj wizytę', $d->cancelUrl],
            self::cancellationNote(),
            $sections,
        );
    }

    public static function reminder(VisitMailData $d): Message
    {
        return self::compose($d, 'Przypomnienie o wizycie w Studio Lumi', 'Przypominamy o wizycie', 'Czekamy na Ciebie. Poniżej szczegóły wizyty.', [], ['Odwołaj wizytę', $d->cancelUrl], self::cancellationNote());
    }

    public static function cancelledBySalon(VisitMailData $d): Message
    {
        return self::compose($d, 'Odwołana wizyta w Studio Lumi', 'Musimy odwołać wizytę', 'Przepraszamy za kłopot. Ta wizyta się nie odbędzie:', [['Wybierz nowy termin', $d->bookingUrl]], null, '');
    }

    /** @param list<MailSection> $sections extra blocks from other plugins (e.g. the shop's recommendations) */
    public static function thankYou(VisitMailData $d, array $sections): Message
    {
        return self::compose($d, 'Dziękujemy za wizytę w Studio Lumi', 'Dziękujemy za wizytę', 'Mamy nadzieję, że wychodzisz zadowolona. Gdyby coś było nie tak, odpisz na tę wiadomość.', [['Umów kolejną wizytę', $d->bookingUrl]], null, '', $sections);
    }

    private static function cancellationNote(): string
    {
        return 'Nie możesz przyjść? Wizytę odwołasz do ' . CancellationPolicy::MIN_HOURS . ' godzin przed terminem.';
    }

    /**
     * @param list<array{string,string}> $actions main links: label, address
     * @param array{string,string}|null $cancel cancellation link
     * @param list<MailSection> $sections
     */
    private static function compose(VisitMailData $d, string $subject, string $heading, string $lead, array $actions, ?array $cancel, string $note, array $sections = []): Message
    {
        $start = $d->start->setTimezone(new \DateTimeZone(self::ZONE));
        $subject .= ': ' . $start->format('d.m.Y H:i');
        $facts = ['Termin' => self::longDate($start), 'Usługa' => $d->service, 'Osoba' => $d->staff, 'Adres' => $d->address];

        $text = "Cześć {$d->customerName},\n\n{$heading}. {$lead}\n\n";
        foreach ($facts as $label => $value) {
            $text .= "{$label}: {$value}\n";
        }
        foreach ($actions as [$label, $url]) {
            $text .= "\n{$label}:\n{$url}\n";
        }
        if ($cancel !== null) {
            $text .= "\n{$note}\n{$cancel[0]}:\n{$cancel[1]}\n";
        }
        foreach ($sections as $section) {
            $text .= "\n{$section->title}\n" . ($section->intro !== '' ? "{$section->intro}\n" : '');
            foreach ($section->items as [$name, $detail]) {
                $text .= "- {$name}: {$detail}\n";
            }
            if ($section->link !== null) {
                $text .= "{$section->link[0]}:\n{$section->link[1]}\n";
            }
        }
        $text .= "\n" . self::FOOTER . "\n";

        return new Message($subject, $text, self::html($subject, $d->customerName, $heading, $lead, $facts, $actions, $cancel, $note, $sections));
    }

    /**
     * Tables and inline styles, because e-mail programs ignore most of modern CSS. No images, so nothing is tracked or blocked.
     *
     * @param array<string,string> $facts
     * @param list<array{string,string}> $actions
     * @param array{string,string}|null $cancel
     * @param list<MailSection> $sections
     */
    private static function html(string $subject, string $name, string $heading, string $lead, array $facts, array $actions, ?array $cancel, string $note, array $sections = []): string
    {
        $sans = "font-family:'DM Sans',Helvetica,Arial,sans-serif;";
        $serif = "font-family:'EB Garamond',Georgia,'Times New Roman',serif;";
        $rows = '';
        foreach ($facts as $label => $value) {
            $rows .= '<tr><td style="' . $sans . 'padding:10px 16px 10px 0;border-top:1px solid #dac1b8;font-size:14px;line-height:22px;color:#54433c;vertical-align:top;width:72px;">' . self::e($label) . '</td>'
                . '<td style="' . $sans . 'padding:10px 0;border-top:1px solid #dac1b8;font-size:15px;line-height:22px;color:#271811;">' . self::e($value) . '</td></tr>';
        }
        $buttons = '';
        foreach ($actions as $i => [$label, $url]) {
            $style = $i === 0 ? 'background:#9e4f2a;color:#ffffff;border:1px solid #9e4f2a;' : 'background:#ffffff;color:#803815;border:1px solid #87736b;';
            $buttons .= '<a href="' . self::e($url) . '" style="' . $sans . $style . 'display:inline-block;margin:0 8px 8px 0;padding:13px 20px;border-radius:4px;font-size:14px;font-weight:bold;text-decoration:none;">' . self::e($label) . '</a>';
        }
        $cancelRow = $cancel === null ? '' : '<p style="' . $sans . 'margin:16px 0 0;font-size:14px;line-height:21px;color:#54433c;">' . self::e($note)
            . ' <a href="' . self::e($cancel[1]) . '" style="color:#803815;">' . self::e($cancel[0]) . '</a></p>';

        $extra = '';
        foreach ($sections as $section) {
            $items = '';
            foreach ($section->items as [$itemName, $detail]) {
                $items .= '<tr><td style="' . $serif . 'padding:10px 0 2px;border-top:1px solid #dac1b8;font-size:18px;line-height:24px;color:#271811;">' . self::e($itemName) . '</td></tr>'
                    . '<tr><td style="' . $sans . 'padding:0 0 10px;font-size:14px;line-height:21px;color:#54433c;">' . self::e($detail) . '</td></tr>';
            }
            $extra .= '<tr><td style="padding:0 22px 24px;"><div style="background:#fffdfc;border:1px solid #dac1b8;border-radius:2px;padding:18px 18px 8px;">'
                . '<h2 style="' . $serif . 'margin:0 0 6px;font-size:24px;line-height:30px;font-weight:normal;color:#271811;">' . self::e($section->title) . '</h2>'
                . ($section->intro !== '' ? '<p style="' . $sans . 'margin:0 0 10px;font-size:15px;line-height:22px;color:#803815;">' . self::e($section->intro) . '</p>' : '')
                . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-bottom:1px solid #dac1b8;margin:0 0 14px;">' . $items . '</table>'
                . ($section->link !== null ? '<a href="' . self::e($section->link[1]) . '" style="' . $sans . 'display:inline-block;margin:0 0 10px;padding:12px 18px;border-radius:4px;background:#9e4f2a;color:#ffffff;font-size:14px;font-weight:bold;text-decoration:none;">' . self::e($section->link[0]) . '</a>' : '')
                . '</div></td></tr>';
        }

        return '<!doctype html><html lang="pl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>' . self::e($subject) . '</title></head>'
            . '<body style="margin:0;padding:0;background:#fff1eb;"><div role="main">'
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#fff1eb;"><tr><td align="center" style="padding:24px 12px;">'
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#fff8f6;border:1px solid #dac1b8;border-radius:8px;">'
            . '<tr><td style="padding:24px 22px 0;"><p style="' . $serif . 'margin:0;font-size:22px;color:#271811;">Studio Lumi</p></td></tr>'
            . '<tr><td style="padding:20px 22px 24px;">'
            . '<h1 style="' . $serif . 'margin:0 0 12px;font-size:30px;line-height:36px;font-weight:normal;color:#271811;">' . self::e($heading) . '</h1>'
            . '<p style="' . $sans . 'margin:0 0 20px;font-size:15px;line-height:23px;color:#271811;">Cześć ' . self::e($name) . ', ' . self::e(mb_strtolower(mb_substr($lead, 0, 1)) . mb_substr($lead, 1)) . '</p>'
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 24px;border-bottom:1px solid #dac1b8;">' . $rows . '</table>'
            . $buttons . $cancelRow
            . '</td></tr>' . $extra . '</table>'
            . '<p style="' . $sans . 'margin:16px 0 0;font-size:12px;line-height:18px;color:#54433c;">' . self::e(self::FOOTER) . '</p>'
            . '</td></tr></table></div></body></html>';
    }

    private static function longDate(\DateTimeImmutable $local): string
    {
        return self::DAYS[(int) $local->format('w')] . ', ' . $local->format('j') . ' ' . self::MONTHS[(int) $local->format('n') - 1] . ' ' . $local->format('Y, H:i');
    }

    private static function e(string $text): string
    {
        return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
