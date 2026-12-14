<?php

declare(strict_types=1);

namespace Lumi\Client\Domain\Notifications;

/**
 * Which push addresses the server may send to. The browser chooses the address, so without this list any visitor
 * could make the server POST to any host, including services inside the Docker network.
 */
final class PushEndpoint
{
    public const MAX_LENGTH = 1000;

    /** Push services of Chrome/Android, Firefox, Safari/iOS and Edge; a host matches itself or a subdomain. */
    private const PUSH_HOSTS = ['fcm.googleapis.com', 'push.services.mozilla.com', 'push.apple.com', 'notify.windows.com'];

    /** @param list<string> $extraHosts exact hosts allowed besides the push services (local tests only) */
    public static function isAllowed(string $url, array $extraHosts = []): bool
    {
        if (strlen($url) > self::MAX_LENGTH) {
            return false;
        }
        $parts = parse_url($url);
        if (!is_array($parts) || ($parts['scheme'] ?? '') !== 'https' || isset($parts['user']) || isset($parts['port'])) {
            return false;
        }
        $host = strtolower((string) ($parts['host'] ?? ''));
        if ($host === '' || filter_var(trim($host, '[]'), FILTER_VALIDATE_IP) !== false) {
            return false;
        }
        if (in_array($host, $extraHosts, true)) {
            return true;
        }
        foreach (self::PUSH_HOSTS as $known) {
            if ($host === $known || str_ends_with($host, '.' . $known)) {
                return true;
            }
        }
        return false;
    }
}
