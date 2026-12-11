<?php

declare(strict_types=1);

namespace Lumi\Client\Tests\Integration;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/**
 * Booking from the app against the local stack: session, ownership, A2 validation and the slot race.
 * Each run of make plugin-integration clears the rate-limit counters first and restores the demo data after.
 */
#[Group('integration')]
final class BookingApiTest extends TestCase
{
    protected function setUp(): void
    {
        if (!ApiClient::reachable()) {
            self::markTestSkipped('Local stack is not running (make up install).');
        }
    }

    private static function client(): ApiClient
    {
        $api = ApiClient::local();
        $api->loginDemo('client');
        return $api;
    }

    /** @return array{service:int,staff:int,start:string} the n-th free hour of the first service with "dowolna osoba" */
    private static function freeHour(ApiClient $api, int $nth): array
    {
        $service = (int) $api->call('GET', '/booking/services')['body']['services'][0]['id'];
        for ($week = 0; $week < 8; $week++) {
            $starts = [];
            foreach ($api->call('GET', "/booking/week?service={$service}&staff=any&week={$week}")['body']['days'] as $day) {
                array_push($starts, ...$day['starts']);
            }
            if (isset($starts[$nth])) {
                return ['service' => $service, 'staff' => (int) $starts[$nth]['staff'][0], 'start' => (string) $starts[$nth]['start']];
            }
        }
        throw new \RuntimeException('No free hour in the booking horizon.');
    }

    /** @param array{service:int,staff:int,start:string} $hour */
    private static function body(array $hour, array $extra = []): array
    {
        return $extra + ['service_id' => $hour['service'], 'staff_id' => $hour['staff'], 'start' => $hour['start'], 'name' => 'Ola', 'phone' => '600 100 200', 'consent' => true];
    }

    public function test_booking_routes_need_a_session_and_the_app_header(): void
    {
        $guest = ApiClient::local();
        $client = self::client();

        self::assertSame(401, $guest->call('GET', '/booking/services')['status']);
        self::assertSame(401, $guest->call('GET', '/booking/week?service=4&staff=any')['status']);
        self::assertSame(401, $guest->call('POST', '/booking', ['service_id' => 4])['status']);
        self::assertSame(403, $client->call('POST', '/booking', ['service_id' => 4], appHeader: false)['status']);
    }

    public function test_the_catalogue_fills_the_form_from_the_last_booking(): void
    {
        $body = self::client()->call('GET', '/booking/services')['body'];

        self::assertNotEmpty($body['services']);
        self::assertSame('klientka@lumi.example', $body['profile']['email']);
        self::assertNotSame('', $body['profile']['name']);
        self::assertNotSame('', $body['profile']['phone']);
    }

    public function test_the_week_shows_only_future_days_inside_the_horizon(): void
    {
        $api = self::client();
        $service = (int) $api->call('GET', '/booking/services')['body']['services'][0]['id'];
        $today = (new \DateTimeImmutable('now', new \DateTimeZone('Europe/Warsaw')))->format('Y-m-d');

        $week = $api->call('GET', "/booking/week?service={$service}&staff=any&week=0");

        self::assertSame(200, $week['status']);
        self::assertCount(7, $week['body']['days']);
        self::assertSame($today, $week['body']['days'][0]['date']);
        foreach ($week['body']['days'] as $day) {
            foreach ($day['starts'] as $start) {
                self::assertGreaterThan(time() + 3600 - 60, strtotime($start['start']), 'no hour sooner than the A2 notice');
            }
        }
        self::assertSame(404, $api->call('GET', "/booking/week?service={$service}&staff=any&week=8")['status']);
        self::assertSame(404, $api->call('GET', '/booking/week?service=999999&staff=any&week=0')['status']);
        self::assertSame(400, $api->call('GET', "/booking/week?service={$service}&staff=nobody&week=0")['status']);
    }

    public function test_a_booking_is_always_made_for_the_session_address(): void
    {
        // Arrange
        $api = self::client();
        $hour = self::freeHour($api, 0);

        // Act: the body tries to book for somebody else
        $created = $api->call('POST', '/booking', self::body($hour, ['email' => 'someone-else@example.com']));

        // Assert
        self::assertSame(201, $created['status'], json_encode($created['body']));
        self::assertSame('upcoming', $created['body']['visit']['state']);
        self::assertArrayHasKey('calendar', $created['body']['visit']);
        self::assertArrayNotHasKey('token', $created['body']['visit']);
        $ids = array_column($api->call('GET', '/visits')['body']['visits'], 'id');
        self::assertContains($created['body']['visit']['id'], $ids);
    }

    public function test_a_past_hour_is_refused(): void
    {
        $api = self::client();
        $hour = self::freeHour($api, 0);
        $hour['start'] = gmdate('Y-m-d\TH:00:00\Z', time() - 86400);

        $response = $api->call('POST', '/booking', self::body($hour));

        self::assertSame(409, $response['status']);
    }

    public function test_wrong_details_come_back_per_field(): void
    {
        $api = self::client();
        $hour = self::freeHour($api, 1);

        $response = $api->call('POST', '/booking', self::body($hour, ['name' => 'O', 'phone' => '12', 'consent' => false]));

        self::assertSame(422, $response['status']);
        self::assertEqualsCanonicalizing(['name', 'phone', 'consent'], array_keys($response['body']['data']['errors']));
    }

    public function test_two_people_booking_the_same_hour_at_once_get_one_visit(): void
    {
        // Arrange: two customers aim at the same free hour
        $first = self::client();
        $second = ApiClient::local();
        $second->loginWithCode('it-race-' . bin2hex(random_bytes(4)) . '@example.com');
        $hour = self::freeHour($first, 2);

        // Act
        $multi = curl_multi_init();
        $handles = [];
        foreach ([$first, $second] as $i => $api) {
            $handles[$i] = $api->handle('POST', '/booking', self::body($hour));
            curl_multi_add_handle($multi, $handles[$i]);
        }
        do {
            curl_multi_exec($multi, $running);
            curl_multi_select($multi);
        } while ($running > 0);
        $statuses = [];
        foreach ([$first, $second] as $i => $api) {
            $statuses[] = $api->finish($handles[$i], (string) curl_multi_getcontent($handles[$i]))['status'];
        }

        // Assert
        sort($statuses);
        self::assertSame([201, 409], $statuses);
    }

    public function test_a_visit_booked_in_another_session_stays_out_of_reach(): void
    {
        // Arrange
        $other = ApiClient::local();
        $other->loginWithCode('it-other-' . bin2hex(random_bytes(4)) . '@example.com');
        $visit = $other->call('POST', '/booking', self::body(self::freeHour($other, 3)))['body']['visit'];
        $client = self::client();

        // Act
        $cancel = $client->call('POST', "/visits/{$visit['id']}/cancel");
        $list = array_column($client->call('GET', '/visits')['body']['visits'], 'id');

        // Assert
        self::assertSame(404, $cancel['status']);
        self::assertNotContains($visit['id'], $list);
    }
}
