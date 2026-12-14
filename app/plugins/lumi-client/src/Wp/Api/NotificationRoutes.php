<?php

declare(strict_types=1);

namespace Lumi\Client\Wp\Api;

use Lumi\Client\Domain\Notifications\PushEndpoint;
use Lumi\Client\Domain\Notifications\PushMessage;
use Lumi\Client\Wp\Accounts;
use Lumi\Client\Wp\Config;
use Lumi\Client\Wp\Push;
use Lumi\Client\Wp\RateLimit;

/** Reminder preference, this browser's push subscription and a test message (ADR 0005). */
final class NotificationRoutes
{
    private const TEST_PUSH_PER_ACCOUNT = 5;
    /** base64url of a 65-byte P-256 point and of a 16-byte secret, with or without padding. */
    private const P256DH = '/^[A-Za-z0-9_-]{86,88}={0,2}$/';
    private const AUTH = '/^[A-Za-z0-9_-]{22,24}={0,2}$/';

    public function __construct(
        private readonly CurrentCustomer $customer,
        private readonly Accounts $accounts,
        private readonly Push $push,
    ) {
    }

    public function register(Router $router): void
    {
        $router->add('GET', '/notifications', Access::Customer, $this->settings(...));
        $router->add('PUT', '/notifications', Access::Customer, $this->save(...));
        $router->add('POST', '/notifications/subscription', Access::Customer, $this->subscribe(...));
        $router->add('DELETE', '/notifications/subscription', Access::Customer, $this->unsubscribe(...));
        $router->add('POST', '/notifications/test', Access::Customer, $this->test(...));
    }

    private function settings(): \WP_REST_Response
    {
        $me = $this->customer->require();
        return new \WP_REST_Response(['reminders' => $me['notify_reminders'], 'devices' => $this->push->count($me['id']), 'push_ready' => Config::vapid() !== null]);
    }

    private function save(\WP_REST_Request $r): \WP_REST_Response|\WP_Error
    {
        $reminders = $r->get_json_params()['reminders'] ?? null;
        if (!is_bool($reminders)) {
            return Errors::invalid('Nieprawidłowe ustawienia.');
        }
        $this->accounts->setReminders($this->customer->id(), $reminders);
        $this->customer->refresh();
        return $this->settings();
    }

    private function subscribe(\WP_REST_Request $r): \WP_REST_Response|\WP_Error
    {
        $p = $r->get_json_params();
        $endpoint = (string) ($p['endpoint'] ?? '');
        $keys = is_array($p['keys'] ?? null) ? $p['keys'] : [];
        $p256dh = (string) ($keys['p256dh'] ?? '');
        $auth = (string) ($keys['auth'] ?? '');
        if (!PushEndpoint::isAllowed($endpoint, Config::pushTestHosts()) || preg_match(self::P256DH, $p256dh) !== 1 || preg_match(self::AUTH, $auth) !== 1) {
            return Errors::invalid('Przeglądarka przesłała niepełne dane powiadomień.');
        }
        $this->push->subscribe($this->customer->id(), $endpoint, $p256dh, $auth);
        return $this->settings();
    }

    private function unsubscribe(\WP_REST_Request $r): \WP_REST_Response
    {
        $this->push->unsubscribe($this->customer->id(), (string) ($r->get_json_params()['endpoint'] ?? ''));
        return $this->settings();
    }

    private function test(): \WP_REST_Response|\WP_Error
    {
        $id = $this->customer->id();
        if (!RateLimit::allow('test_push', (string) $id, self::TEST_PUSH_PER_ACCOUNT)) {
            return Errors::rateLimited('Wysłano już kilka powiadomień testowych. Spróbuj za godzinę.');
        }
        return new \WP_REST_Response(['sent' => $this->push->send($id, PushMessage::test())]);
    }
}
