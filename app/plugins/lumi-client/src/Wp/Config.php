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

    /** Address of the customer app, for the staff login screen; empty when not set or not an http(s) URL. */
    public static function appUrl(): string
    {
        $url = self::value('LUMI_APP_URL');
        return preg_match('#^https?://[^\s"<>]+$#', $url) === 1 ? rtrim($url, '/') : '';
    }

    /**
     * The A2 staff login. On the server WordPress has a fixed address, so its own login URL is right; locally WordPress
     * takes the address from the request, which through the app proxy is the app's, hence the setting.
     */
    public static function staffPanelUrl(): string
    {
        $url = self::value('LUMI_STAFF_PANEL_URL');
        return preg_match('#^https?://[^\s"<>]+$#', $url) === 1 ? $url : wp_login_url();
    }

    /** @return list<string> an extra push host for local tests; empty on the server */
    public static function pushTestHosts(): array
    {
        $host = strtolower(self::value('LUMI_PUSH_TEST_HOST'));
        return $host === '' ? [] : [$host];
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
