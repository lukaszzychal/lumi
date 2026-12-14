<?php

declare(strict_types=1);

namespace Lumi\Client\Tests\Integration;

use PHPUnit\Framework\Attributes\Group;

/**
 * The REST API over HTTP against the local stack (make up install, then make plugin-integration, which also clears
 * rate-limit counters before and restores the demo data after). Skipped when the stack is not running.
 */
#[Group('integration')]
final class RestApiTest extends StackTestCase
{
    private static function freshEmail(string $tag): string
    {
        return "it-{$tag}-" . bin2hex(random_bytes(4)) . '@example.com';
    }

    public function test_requesting_a_code_answers_the_same_for_any_valid_address(): void
    {
        $api = ApiClient::local();

        $known = $api->call('POST', '/auth/code', ['email' => 'klientka@lumi.example']);
        $unknown = $api->call('POST', '/auth/code', ['email' => self::freshEmail('unknown')]);

        self::assertSame(202, $known['status']);
        self::assertSame(202, $unknown['status']);
        self::assertSame($known['body']['message'], $unknown['body']['message']);
    }

    public function test_the_demo_refuses_codes_for_real_looking_addresses(): void
    {
        $response = ApiClient::local()->call('POST', '/auth/code', ['email' => 'someone@gmail.com']);

        self::assertSame(422, $response['status']);
        self::assertSame('lumi_client_demo_address', $response['body']['code']);
        self::assertArrayNotHasKey('demo_mail', $response['body']);
    }

    public function test_an_invalid_address_is_rejected_at_the_boundary(): void
    {
        $response = ApiClient::local()->call('POST', '/auth/code', ['email' => "x' OR 1=1 --"]);

        self::assertSame(422, $response['status']);
    }

    public function test_state_changes_without_the_app_header_are_refused(): void
    {
        $response = ApiClient::local()->call('POST', '/auth/code', ['email' => self::freshEmail('csrf')], appHeader: false);

        self::assertSame(403, $response['status']);
    }

    public function test_the_right_code_starts_a_session_in_an_httponly_lax_cookie(): void
    {
        // Arrange
        $api = ApiClient::local();
        $email = self::freshEmail('login');

        // Act
        $api->loginWithCode($email);
        $me = $api->call('GET', '/me');

        // Assert
        self::assertSame(200, $me['status']);
        self::assertSame($email, $me['body']['account']['email']);
        self::assertFalse($me['body']['account']['is_owner']);
        self::assertArrayHasKey('lumi_client', $api->cookies);
    }

    public function test_the_session_cookie_flags(): void
    {
        $api = ApiClient::local();
        $email = self::freshEmail('cookie');
        $sent = $api->call('POST', '/auth/code', ['email' => $email]);
        preg_match('/(\d{6})/', (string) $sent['body']['demo_mail']['subject'], $m);

        $api->call('POST', '/auth/verify', ['email' => $email, 'code' => $m[1]]);

        $header = implode("\n", $api->setCookies);
        self::assertStringContainsString('lumi_client=', $header);
        self::assertStringContainsStringIgnoringCase('HttpOnly', $header);
        self::assertStringContainsStringIgnoringCase('SameSite=Lax', $header);
        self::assertStringContainsString('path=/wp-json/lumi-client/', $header);
    }

    public function test_a_wrong_code_does_not_log_in_and_five_wrong_tries_lock_the_code(): void
    {
        // Arrange
        $api = ApiClient::local();
        $email = self::freshEmail('lock');
        $sent = $api->call('POST', '/auth/code', ['email' => $email]);
        preg_match('/(\d{6})/', (string) $sent['body']['demo_mail']['subject'], $m);
        $wrong = $m[1] === '000000' ? '111111' : '000000';

        // Act
        for ($i = 0; $i < 5; $i++) {
            $attempt = $api->call('POST', '/auth/verify', ['email' => $email, 'code' => $wrong]);
            self::assertSame(422, $attempt['status']);
        }
        $right = $api->call('POST', '/auth/verify', ['email' => $email, 'code' => $m[1]]);

        // Assert
        self::assertSame(422, $right['status']);
        self::assertSame('lumi_client_code_locked', $right['body']['code']);
        self::assertNull($api->call('GET', '/me')['body']['account']);
    }

    public function test_a_code_is_single_use(): void
    {
        $api = ApiClient::local();
        $email = self::freshEmail('once');
        $sent = $api->call('POST', '/auth/code', ['email' => $email]);
        preg_match('/(\d{6})/', (string) $sent['body']['demo_mail']['subject'], $m);

        self::assertSame(200, $api->call('POST', '/auth/verify', ['email' => $email, 'code' => $m[1]])['status']);
        self::assertSame(422, (new ApiClient($api->base))->call('POST', '/auth/verify', ['email' => $email, 'code' => $m[1]])['status']);
    }

    public function test_code_requests_are_limited_per_address(): void
    {
        $api = ApiClient::local();
        $email = self::freshEmail('limit');

        $statuses = [];
        for ($i = 0; $i < 6; $i++) {
            $statuses[] = $api->call('POST', '/auth/code', ['email' => $email])['status'];
        }

        self::assertSame([202, 202, 202, 202, 202, 429], $statuses);
    }

    public function test_customer_routes_need_a_session_and_owner_routes_need_the_owner(): void
    {
        $anonymous = ApiClient::local();
        $client = ApiClient::local();
        $client->loginDemo('client');
        $owner = ApiClient::local();
        $owner->loginDemo('owner');

        self::assertSame(401, $anonymous->call('GET', '/visits')['status']);
        self::assertSame(401, $anonymous->call('GET', '/owner/stats')['status']);
        self::assertSame(403, $client->call('GET', '/owner/stats')['status']);
        self::assertSame(200, $owner->call('GET', '/owner/stats?weeks=8')['status']);
        self::assertSame(422, $owner->call('GET', '/owner/stats?weeks=99')['status']);
    }

    public function test_owner_statistics_contain_no_personal_data(): void
    {
        $owner = ApiClient::local();
        $owner->loginDemo('owner');

        $raw = json_encode($owner->call('GET', '/owner/stats?weeks=12')['body']);

        self::assertStringNotContainsString('@', (string) $raw);
        self::assertStringNotContainsString('Klientka', (string) $raw);
        self::assertStringNotContainsString('+48', (string) $raw);
    }

    public function test_a_customer_cannot_cancel_somebody_elses_visit(): void
    {
        // Arrange: the owner's statistics prove there are other visits; a fresh customer owns none.
        $stranger = ApiClient::local();
        $stranger->loginWithCode(self::freshEmail('idor'));
        $client = ApiClient::local();
        $client->loginDemo('client');
        $visit = $client->call('GET', '/visits')['body']['visits'][0];

        // Act
        $attempt = $stranger->call('POST', '/visits/' . $visit['id'] . '/cancel');

        // Assert: same answer as a visit that does not exist, and the visit is untouched.
        self::assertSame(404, $attempt['status']);
        self::assertSame(404, $stranger->call('POST', '/visits/999999999/cancel')['status']);
        self::assertSame($visit['state'], $client->call('GET', '/visits')['body']['visits'][0]['state']);
    }

    public function test_visit_views_never_expose_contact_data_or_tokens(): void
    {
        $client = ApiClient::local();
        $client->loginDemo('client');

        $visits = $client->call('GET', '/visits')['body']['visits'];

        self::assertNotEmpty($visits);
        foreach ($visits as $v) {
            self::assertArrayNotHasKey('token', $v);
            self::assertArrayNotHasKey('customer_phone', $v);
        }
    }

    public function test_redeeming_takes_points_and_refuses_beyond_the_balance(): void
    {
        $client = ApiClient::local();
        $client->loginDemo('client');
        $before = $client->call('GET', '/points')['body']['balance'];

        $ok = $client->call('POST', '/points/redeem', ['reward' => 'coffee-blowdry']);
        $tooMuch = $client->call('POST', '/points/redeem', ['reward' => 'colour-discount']);
        $unknown = $client->call('POST', '/points/redeem', ['reward' => 'free-car']);

        self::assertSame(201, $ok['status']);
        self::assertMatchesRegularExpression('/^LUMI-[A-Z2-9]{4}-[A-Z2-9]{4}$/', $ok['body']['code']);
        self::assertSame($before - 300, $ok['body']['balance']);
        self::assertSame(409, $tooMuch['status']);
        self::assertSame(422, $unknown['status']);
    }

    public function test_parallel_redemptions_never_take_the_balance_below_zero(): void
    {
        // Arrange: spend down to fewer than 600 points if needed, then fire six 300-point redemptions at once.
        $client = ApiClient::local();
        $client->loginDemo('client');
        $balance = (int) $client->call('GET', '/points')['body']['balance'];
        $expected = intdiv($balance, 300);
        $multi = curl_multi_init();
        $handles = [];
        for ($i = 0; $i < 6; $i++) {
            $handles[$i] = $client->handle('POST', '/points/redeem', ['reward' => 'coffee-blowdry']);
            curl_multi_add_handle($multi, $handles[$i]);
        }

        // Act
        do {
            curl_multi_exec($multi, $running);
            curl_multi_select($multi);
        } while ($running > 0);
        $statuses = array_map(static fn ($h) => curl_getinfo($h, CURLINFO_HTTP_CODE), $handles);

        // Assert
        self::assertSame($expected, count(array_filter($statuses, static fn ($s) => $s === 201)), 'statuses: ' . implode(',', $statuses));
        self::assertSame($balance - 300 * $expected, $client->call('GET', '/points')['body']['balance']);
        self::assertGreaterThanOrEqual(0, $client->call('GET', '/points')['body']['balance']);
    }

    public function test_logout_revokes_the_session_on_the_server(): void
    {
        $client = ApiClient::local();
        $client->loginDemo('client');
        $stolen = $client->cookies;

        $client->call('POST', '/auth/logout');
        $replay = new ApiClient($client->base);
        $replay->cookies = $stolen;

        self::assertNull($replay->call('GET', '/me')['body']['account']);
    }

    public function test_export_and_delete_account(): void
    {
        // Arrange
        $api = ApiClient::local();
        $email = self::freshEmail('delete');
        $api->loginWithCode($email);

        // Act
        $export = $api->call('GET', '/account/export');
        $deleted = $api->call('DELETE', '/account');

        // Assert
        self::assertSame(200, $export['status']);
        self::assertSame($email, $export['body']['account']['email']);
        self::assertArrayHasKey('visits', $export['body']);
        self::assertSame(200, $deleted['status']);
        self::assertNull($api->call('GET', '/me')['body']['account']);
    }

    public function test_an_account_with_an_upcoming_visit_cannot_be_deleted(): void
    {
        $client = ApiClient::local();
        $client->loginDemo('client');

        self::assertSame(409, $client->call('DELETE', '/account')['status']);
    }

    public function test_push_subscription_input_is_validated(): void
    {
        $client = ApiClient::local();
        $client->loginDemo('client');

        $keys = ['p256dh' => str_repeat('B', 87), 'auth' => str_repeat('a', 22)];
        $bad = $client->call('POST', '/notifications/subscription', ['endpoint' => 'http://evil.example/x', 'keys' => ['p256dh' => 'a', 'auth' => 'b']]);
        $internal = $client->call('POST', '/notifications/subscription', ['endpoint' => 'https://10.0.0.1/x', 'keys' => $keys]);
        $foreignHost = $client->call('POST', '/notifications/subscription', ['endpoint' => 'https://lumi-rezerwacje-wordpress-1/x', 'keys' => $keys]);
        $prefs = $client->call('PUT', '/notifications', ['reminders' => false]);
        $badPrefs = $client->call('PUT', '/notifications', ['reminders' => 'yes']);
        $client->call('PUT', '/notifications', ['reminders' => true]);

        self::assertSame(422, $bad['status']);
        self::assertSame(422, $internal['status']);
        self::assertSame(422, $foreignHost['status']);
        self::assertSame(200, $prefs['status']);
        self::assertFalse($prefs['body']['reminders']);
        self::assertSame(422, $badPrefs['status']);
    }

    public function test_the_customer_cancels_her_own_upcoming_visit_through_the_a2_rules(): void
    {
        $client = ApiClient::local();
        $client->loginDemo('client');
        $upcoming = array_values(array_filter($client->call('GET', '/visits')['body']['visits'], static fn ($v) => $v['state'] === 'upcoming' && $v['can_cancel']));
        self::assertNotEmpty($upcoming, 'demo data has an upcoming visit');

        $cancelled = $client->call('POST', '/visits/' . $upcoming[0]['id'] . '/cancel');
        $again = $client->call('POST', '/visits/' . $upcoming[0]['id'] . '/cancel');

        self::assertSame(200, $cancelled['status']);
        self::assertSame('cancelled', $cancelled['body']['visit']['state']);
        self::assertSame(409, $again['status']);
    }
}
