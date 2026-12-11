<?php

declare(strict_types=1);

namespace Lumi\Client\Tests\Domain\Notifications;

use Lumi\Client\Domain\Notifications\PushEndpoint;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PushEndpointTest extends TestCase
{
    /** @return iterable<string,array{string,bool}> */
    public static function endpoints(): iterable
    {
        yield 'Chrome (FCM)' => ['https://fcm.googleapis.com/fcm/send/abc:def', true];
        yield 'Firefox' => ['https://updates.push.services.mozilla.com/wpush/v2/gAAA', true];
        yield 'Safari' => ['https://web.push.apple.com/QK7x', true];
        yield 'Apple regional' => ['https://api.push.apple.com/3/device/x', true];
        yield 'Edge' => ['https://wns2-par02p.notify.windows.com/w/?token=x', true];
        yield 'plain http' => ['http://fcm.googleapis.com/fcm/send/abc', false];
        yield 'other host' => ['https://attacker.example.com/collect', false];
        yield 'look-alike suffix' => ['https://evilpush.apple.com.attacker.net/x', false];
        yield 'look-alike prefix' => ['https://notpush.apple.com/x', false];
        yield 'internal name' => ['https://lumi-rezerwacje-wordpress-1/x', false];
        yield 'IPv4 literal' => ['https://10.0.0.1/x', false];
        yield 'IPv6 literal' => ['https://[::1]/x', false];
        yield 'user info trick' => ['https://fcm.googleapis.com@10.0.0.1/x', false];
        yield 'other port' => ['https://fcm.googleapis.com:8443/x', false];
        yield 'not a url' => ['fcm.googleapis.com', false];
    }

    #[DataProvider('endpoints')]
    public function test_only_known_push_services_are_accepted(string $url, bool $allowed): void
    {
        self::assertSame($allowed, PushEndpoint::isAllowed($url));
    }

    public function test_a_too_long_address_is_refused(): void
    {
        self::assertFalse(PushEndpoint::isAllowed('https://fcm.googleapis.com/' . str_repeat('a', PushEndpoint::MAX_LENGTH)));
    }

    public function test_a_test_host_is_accepted_only_when_configured(): void
    {
        self::assertFalse(PushEndpoint::isAllowed('https://push.test.invalid/e2e'));
        self::assertTrue(PushEndpoint::isAllowed('https://push.test.invalid/e2e', ['push.test.invalid']));
    }
}
