<?php

declare(strict_types=1);

namespace Lumi\Client\Wp;

use Lumi\Client\Domain\Auth\SessionToken;

/** Session cookie (ADR 0003): opaque token, HttpOnly, Secure, SameSite=Lax, path limited to this plugin's API. */
final class Sessions
{
    public const COOKIE = 'lumi_client';
    public const PATH = '/wp-json/lumi-client/';

    public function start(int $accountId): void
    {
        global $wpdb;
        $token = SessionToken::generate();
        $now = Clock::now();
        $expires = $now->modify('+' . SessionToken::TTL_DAYS . ' days');
        $wpdb->insert(Schema::table('sessions'), [
            'token_hash' => SessionToken::hash($token),
            'account_id' => $accountId,
            'created_utc' => Clock::db($now),
            'expires_utc' => Clock::db($expires),
        ], ['%s', '%d', '%s', '%s']);
        $this->sendCookie($token, $expires->getTimestamp());
    }

    /** The account id of a valid session, or null. */
    public function current(): ?int
    {
        $hash = SessionToken::hash((string) ($_COOKIE[self::COOKIE] ?? ''));
        if ($hash === null) {
            return null;
        }
        global $wpdb;
        $table = Schema::table('sessions');
        $id = $wpdb->get_var($wpdb->prepare("SELECT account_id FROM {$table} WHERE token_hash = %s AND expires_utc > %s", $hash, Clock::db(Clock::now())));
        return $id === null ? null : (int) $id;
    }

    public function end(): void
    {
        $hash = SessionToken::hash((string) ($_COOKIE[self::COOKIE] ?? ''));
        if ($hash !== null) {
            global $wpdb;
            $wpdb->delete(Schema::table('sessions'), ['token_hash' => $hash], ['%s']);
        }
        $this->sendCookie('', time() - YEAR_IN_SECONDS);
    }

    /** Expired rows only cost space; the hourly job removes them. */
    public static function purgeExpired(): void
    {
        global $wpdb;
        $wpdb->query($wpdb->prepare('DELETE FROM ' . Schema::table('sessions') . ' WHERE expires_utc <= %s', Clock::db(Clock::now())));
        $wpdb->query($wpdb->prepare('DELETE FROM ' . Schema::table('codes') . ' WHERE expires_utc <= %s', Clock::db(Clock::now()->modify('-1 day'))));
    }

    private function sendCookie(string $value, int $expires): void
    {
        if (headers_sent()) {
            return;
        }
        setcookie(self::COOKIE, $value, [
            'expires' => $expires,
            'path' => self::PATH,
            'secure' => Config::secureCookie(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }
}
