<?php

declare(strict_types=1);

namespace Lumi\Client\Tests\Integration;

/** Minimal HTTP client with a cookie jar, for tests against the local stack (make up install). */
final class ApiClient
{
    /** @var array<string,string> */
    public array $cookies = [];
    /** @var list<string> raw Set-Cookie headers of the last response */
    public array $setCookies = [];

    public function __construct(public readonly string $base)
    {
    }

    public static function local(): self
    {
        return new self(rtrim(getenv('LUMI_A4_URL') ?: 'http://localhost:8082', '/') . '/wp-json/lumi-client/v1');
    }

    public static function reachable(): bool
    {
        $h = curl_init(self::local()->base . '/config');
        curl_setopt_array($h, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 3]);
        curl_exec($h);
        return curl_getinfo($h, CURLINFO_HTTP_CODE) === 200;
    }

    /**
     * @param array<string,mixed>|null $json
     * @return array{status:int,body:array<string,mixed>}
     */
    public function call(string $method, string $path, ?array $json = null, bool $appHeader = true): array
    {
        $handle = $this->handle($method, $path, $json, $appHeader);
        $raw = (string) curl_exec($handle);
        return $this->finish($handle, $raw);
    }

    /** @return \CurlHandle */
    public function handle(string $method, string $path, ?array $json = null, bool $appHeader = true): \CurlHandle
    {
        $h = curl_init($this->base . $path);
        $headers = ['Accept: application/json'];
        if ($appHeader) {
            $headers[] = 'X-Lumi-Client: 1';
        }
        if ($json !== null) {
            $headers[] = 'Content-Type: application/json';
            curl_setopt($h, CURLOPT_POSTFIELDS, json_encode($json));
        }
        if ($this->cookies !== []) {
            $headers[] = 'Cookie: ' . implode('; ', array_map(static fn ($k, $v) => "{$k}={$v}", array_keys($this->cookies), $this->cookies));
        }
        curl_setopt_array($h, [CURLOPT_CUSTOMREQUEST => $method, CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_HTTPHEADER => $headers, CURLOPT_TIMEOUT => 20]);
        return $h;
    }

    /** @return array{status:int,body:array<string,mixed>} */
    public function finish(\CurlHandle $h, string $raw): array
    {
        $headerSize = curl_getinfo($h, CURLINFO_HEADER_SIZE);
        $head = substr($raw, 0, $headerSize);
        $this->setCookies = [];
        foreach (explode("\r\n", $head) as $line) {
            if (stripos($line, 'Set-Cookie:') === 0) {
                $cookie = trim(substr($line, 11));
                $this->setCookies[] = $cookie;
                [$pair] = explode(';', $cookie, 2);
                [$name, $value] = explode('=', $pair, 2) + [1 => ''];
                if ($value === '' || $value === 'deleted') {
                    unset($this->cookies[$name]);
                } else {
                    $this->cookies[$name] = $value;
                }
            }
        }
        $body = json_decode(substr($raw, $headerSize), true);
        return ['status' => (int) curl_getinfo($h, CURLINFO_HTTP_CODE), 'body' => is_array($body) ? $body : []];
    }

    /** Logs in with the e-mail code flow, reading the code from the demo preview. */
    public function loginWithCode(string $email): void
    {
        $sent = $this->call('POST', '/auth/code', ['email' => $email]);
        if (!preg_match('/(\d{6})/', (string) ($sent['body']['demo_mail']['subject'] ?? ''), $m)) {
            throw new \RuntimeException('No demo mail in the response (is LUMI_CLIENT_DEMO=1?): ' . json_encode($sent));
        }
        $this->call('POST', '/auth/verify', ['email' => $email, 'code' => $m[1]]);
    }

    public function loginDemo(string $role): void
    {
        $this->call('POST', '/auth/demo', ['role' => $role]);
    }
}
