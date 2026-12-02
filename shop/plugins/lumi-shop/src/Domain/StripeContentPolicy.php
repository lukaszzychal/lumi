<?php

declare(strict_types=1);

namespace Lumi\Shop\Domain;

/**
 * Opens the site's strict security headers just enough for Stripe Elements and 3-D Secure / bank redirects:
 * Stripe's script, its API, and its frames. Everything else keeps the values set by the booking plugin.
 */
final class StripeContentPolicy
{
    private const SOURCES = [
        'script-src' => ['https://js.stripe.com'],
        'connect-src' => ['https://api.stripe.com', 'https://m.stripe.network'],
        'frame-src' => ['https://js.stripe.com', 'https://hooks.stripe.com'],
        'img-src' => ['https://*.stripe.com'],
    ];

    /**
     * @param array<string,string> $headers
     * @return array<string,string>
     */
    public static function extend(array $headers): array
    {
        if (isset($headers['Content-Security-Policy'])) {
            $headers['Content-Security-Policy'] = self::extendPolicy($headers['Content-Security-Policy']);
        }
        if (isset($headers['Permissions-Policy'])) {
            $headers['Permissions-Policy'] = preg_replace('/\bpayment=\([^)]*\)/', 'payment=(self "https://js.stripe.com")', $headers['Permissions-Policy']) ?? $headers['Permissions-Policy'];
        }
        return $headers;
    }

    private static function extendPolicy(string $policy): string
    {
        $directives = [];
        foreach (array_filter(array_map('trim', explode(';', $policy))) as $part) {
            $tokens = preg_split('/\s+/', $part) ?: [];
            $directives[strtolower((string) array_shift($tokens))] = $tokens;
        }
        foreach (self::SOURCES as $name => $sources) {
            $current = $directives[$name] ?? ($name === 'frame-src' ? ["'self'"] : $directives['default-src'] ?? ["'self'"]);
            $directives[$name] = array_values(array_unique([...$current, ...$sources]));
        }
        $parts = [];
        foreach ($directives as $name => $tokens) {
            $parts[] = trim($name . ' ' . implode(' ', $tokens));
        }
        return implode('; ', $parts);
    }
}
