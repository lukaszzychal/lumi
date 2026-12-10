<?php

declare(strict_types=1);

namespace Lumi\Client\Wp;

/** Settings from the environment (server .env), never from code. Constants in wp-config.php win for tests. */
final class Config
{
    public static function secret(): string
    {
        $secret = self::value('LUMI_CLIENT_SECRET');
        if (strlen($secret) < 32) {
            throw new \LogicException('LUMI_CLIENT_SECRET is missing or shorter than 32 characters.');
        }
        return $secret;
    }

    /** Demo server only: shows the visitor the e-mail their own action sent and enables the demo logins (ADR 0003). */
    public static function demo(): bool
    {
        return in_array(strtolower(self::value('LUMI_CLIENT_DEMO')), ['1', 'true', 'yes'], true);
    }

    /** @return array{public:string,private:string,subject:string}|null */
    public static function vapid(): ?array
    {
        $public = self::value('LUMI_VAPID_PUBLIC_KEY');
        $private = self::value('LUMI_VAPID_PRIVATE_KEY');
        if ($public === '' || $private === '') {
            return null;
        }
        return ['public' => $public, 'private' => $private, 'subject' => self::value('LUMI_VAPID_SUBJECT') ?: 'mailto:salon@lumi.example'];
    }

    /** Where the A2 booking wizard lives (the app links to it for "Umów ponownie", ADR 0006). */
    public static function bookingUrl(): string
    {
        return self::value('LUMI_BOOKING_URL') ?: home_url('/rezerwacja/');
    }

    /** Cookies are Secure everywhere except plain-HTTP localhost during development. */
    public static function secureCookie(): bool
    {
        $host = (string) ($_SERVER['HTTP_HOST'] ?? '');
        return !preg_match('/^(localhost|127\.0\.0\.1)(:\d+)?$/', $host) || is_ssl();
    }

    private static function value(string $name): string
    {
        if (defined($name)) {
            return (string) constant($name);
        }
        $value = getenv($name);
        return $value === false ? '' : trim($value);
    }
}
