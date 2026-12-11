<?php

declare(strict_types=1);

namespace Lumi\Client\Wp;

/**
 * Attempts per hour in transients, like A2. Not atomic: enough for a demo; production would use the object cache or the web server.
 * REMOTE_ADDR must be the visitor: public Caddy → A4 web Caddy (trusted_proxies keeps X-Forwarded-For) → A2 Apache
 * (mod_remoteip). DEPLOY.md step 8 checks it on the server; the A2 filter `lumi_client_ip` can override it.
 */
final class RateLimit
{
    public static function allow(string $group, string $subject, int $perHour): bool
    {
        $key = 'lumi_cl_' . $group . '_' . md5($subject);
        $count = (int) get_transient($key);
        if ($count >= $perHour) {
            return false;
        }
        set_transient($key, $count + 1, HOUR_IN_SECONDS);
        return true;
    }

    public static function ip(): string
    {
        return (string) apply_filters('lumi_client_ip', isset($_SERVER['REMOTE_ADDR']) ? (string) $_SERVER['REMOTE_ADDR'] : 'unknown');
    }
}
