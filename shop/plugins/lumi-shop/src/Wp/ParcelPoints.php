<?php

declare(strict_types=1);

namespace Lumi\Shop\Wp;

use Lumi\Shop\Domain\Delivery\ParcelPoint;
use Lumi\Shop\Domain\Delivery\PointQuery;

/**
 * Parcel locker search (ADR 0005): the server asks the carrier's public points API, caches answers for a day,
 * limits requests per visitor, and falls back to a bundled list when the API does not answer.
 * The customer's browser never talks to the carrier directly.
 */
final class ParcelPoints
{
    private const API = 'https://api-pl-points.easypack24.net/v1/points';
    private const NS = 'lumi-shop/v1';
    private const CACHE_TTL = DAY_IN_SECONDS;
    private const LIMIT = 30;          // searches per visitor
    private const LIMIT_WINDOW = 600;  // seconds

    public static function register(): void
    {
        add_action('rest_api_init', static function (): void {
            register_rest_route(self::NS, '/points', [
                'methods' => 'GET',
                'callback' => [self::class, 'search'],
                'permission_callback' => '__return_true',
                'args' => ['q' => ['type' => 'string', 'required' => true, 'maxLength' => 20]],
            ]);
        });
    }

    public static function search(\WP_REST_Request $request): \WP_REST_Response
    {
        $query = PointQuery::parse((string) $request->get_param('q'));
        if ($query === null) {
            return new \WP_REST_Response(['message' => 'Wpisz kod pocztowy (np. 00-001) albo numer paczkomatu (np. WAW171M).'], 400);
        }
        if (!self::withinLimit()) {
            return new \WP_REST_Response(['message' => 'Za dużo wyszukiwań. Spróbuj za kilka minut.'], 429);
        }
        [$points, $fallback] = self::lookup($query);
        return new \WP_REST_Response([
            'points' => array_map(static fn (ParcelPoint $p): array => $p->toArray(), $points),
            'fallback' => $fallback,
        ]);
    }

    /** Server-side check before an order is placed: the code must be an operating locker. */
    public static function find(string $code): ?ParcelPoint
    {
        $query = PointQuery::code($code);
        if ($query === null) {
            return null;
        }
        [$points] = self::lookup($query);
        foreach ($points as $point) {
            if ($point->code === $query->value) {
                return $point;
            }
        }
        return null;
    }

    /** @return array{0:list<ParcelPoint>,1:bool} points and whether they come from the bundled fallback list */
    private static function lookup(PointQuery $query): array
    {
        $key = 'lumi_points_' . md5(($query->isPostcode() ? 'p:' : 'c:') . $query->value);
        $cached = get_transient($key);
        if (is_array($cached)) {
            return [array_map([ParcelPoint::class, 'fromArray'], $cached), false];
        }
        $args = $query->isPostcode()
            ? ['relative_post_code' => $query->value, 'type' => 'parcel_locker', 'status' => 'Operating', 'max_distance' => 5000, 'per_page' => 10]
            : ['name' => $query->value, 'type' => 'parcel_locker', 'per_page' => 1];
        $args['fields'] = 'name,type,status,address,location_description,opening_hours,distance';
        // Local test switch for the fallback path (wp option update lumi_shop_points_outage 1); ignored outside local environments.
        $outage = wp_get_environment_type() === 'local' && get_option('lumi_shop_points_outage');
        $response = $outage
            ? new \WP_Error('lumi_outage', 'Simulated outage')
            : wp_remote_get(add_query_arg($args, self::API), ['timeout' => 3, 'headers' => ['Accept' => 'application/json']]);
        $body = is_wp_error($response) || wp_remote_retrieve_response_code($response) !== 200
            ? null
            : json_decode((string) wp_remote_retrieve_body($response), true);
        if (!is_array($body) || !isset($body['items'])) {
            return [self::fallback($query), true];
        }
        $points = ParcelPoint::listFromApi($body);
        set_transient($key, array_map(static fn (ParcelPoint $p): array => $p->toArray(), $points), self::CACHE_TTL);
        return [$points, false];
    }

    /** @return list<ParcelPoint> */
    private static function fallback(PointQuery $query): array
    {
        $file = dirname(__DIR__, 2) . '/assets/parcel-points-fallback.json';
        $data = is_file($file) ? json_decode((string) file_get_contents($file), true) : null;
        $points = ParcelPoint::listFromApi(is_array($data) ? $data : [], 100);
        if (!$query->isPostcode()) {
            return array_values(array_filter($points, static fn (ParcelPoint $p): bool => $p->code === $query->value));
        }
        return array_slice($points, 0, 5);
    }

    private static function withinLimit(): bool
    {
        $ip = (string) apply_filters('lumi_client_ip', isset($_SERVER['REMOTE_ADDR']) ? (string) $_SERVER['REMOTE_ADDR'] : 'unknown');
        $key = 'lumi_points_rl_' . md5($ip);
        $count = (int) get_transient($key);
        if ($count >= self::LIMIT) {
            return false;
        }
        set_transient($key, $count + 1, self::LIMIT_WINDOW);
        return true;
    }
}
