<?php

declare(strict_types=1);

namespace Lumi\Client\Wp;

use Lumi\Client\Domain\Auth\CodeCheck;
use Lumi\Client\Domain\Auth\EmailAddress;
use Lumi\Client\Domain\Auth\LoginCode;

/** Stores one pending code per address (a new code replaces the old one) and sends it by e-mail. */
final class LoginCodes
{
    /** @return array{subject:string,text:string} the e-mail that was sent (for the demo preview) */
    public function issue(EmailAddress $email): array
    {
        global $wpdb;
        [$plain, $code] = LoginCode::issue($email, Config::secret(), Clock::now());
        $wpdb->replace(Schema::table('codes'), [
            'email' => $email->value,
            'code_hash' => $code->hash,
            'expires_utc' => Clock::db($code->expiresAt),
            'attempts' => 0,
        ], ['%s', '%s', '%s', '%d']);
        $mail = self::message($plain);
        if (!wp_mail($email->value, $mail['subject'], $mail['text'])) {
            error_log('lumi-client: login code e-mail was not sent');
        }
        return $mail;
    }

    /** Counts the attempt first, so parallel guesses cannot exceed the limit; a valid code is used up. */
    public function verify(EmailAddress $email, string $candidate): CodeCheck
    {
        global $wpdb;
        $table = Schema::table('codes');
        $wpdb->query($wpdb->prepare("UPDATE {$table} SET attempts = attempts + 1 WHERE email = %s", $email->value));
        $row = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table} WHERE email = %s", $email->value), ARRAY_A);
        if (!$row) {
            return CodeCheck::Wrong;
        }
        $code = new LoginCode((string) $row['code_hash'], Clock::fromDb((string) $row['expires_utc']), (int) $row['attempts']);
        $result = $code->check($email, $candidate, Config::secret(), Clock::now());
        if ($result === CodeCheck::Valid) {
            $wpdb->delete($table, ['email' => $email->value], ['%s']);
        }
        return $result;
    }

    /** Expired codes kept a day (a late "kod wygasł" still makes sense), then removed by the hourly job. */
    public static function purgeExpired(): void
    {
        global $wpdb;
        $wpdb->query($wpdb->prepare('DELETE FROM ' . Schema::table('codes') . ' WHERE expires_utc <= %s', Clock::db(Clock::now()->modify('-1 day'))));
    }

    /** The answer to every valid request, whether or not the address has an account. */
    public static function sentNotice(): string
    {
        return 'Jeśli adres jest poprawny, wysłaliśmy na niego ' . LoginCode::DIGITS . '-cyfrowy kod. Kod działa ' . LoginCode::TTL_MINUTES . ' minut.';
    }

    /** @return array{subject:string,text:string} */
    public static function message(string $code): array
    {
        return [
            'subject' => "Kod logowania: {$code} (Studio Lumi)",
            'text' => "Dzień dobry,\n\nTwój kod do aplikacji Studio Lumi: {$code}\n\nKod działa " . LoginCode::TTL_MINUTES . " minut. Jeśli to nie Ty prosisz o kod, zignoruj tę wiadomość.\n\nStudio Lumi (salon fikcyjny, wersja demonstracyjna)",
        ];
    }
}
