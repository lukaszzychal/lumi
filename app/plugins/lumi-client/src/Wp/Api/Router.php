<?php

declare(strict_types=1);

namespace Lumi\Client\Wp\Api;

/**
 * Registers routes of the customer app (namespace lumi-client/v1) with the checks every route shares:
 * state changes need the `X-Lumi-Client: 1` header (a cross-site form cannot send it, ADR 0003), customer routes a
 * session, owner routes the owner flag. Unexpected errors become a 500 without details; the log gets the message.
 */
final class Router
{
    public const NS = 'lumi-client/v1';

    public function __construct(private readonly CurrentCustomer $customer)
    {
    }

    /** @param callable(\WP_REST_Request):(\WP_REST_Response|\WP_Error) $handler */
    public function add(string $method, string $path, Access $access, callable $handler): void
    {
        register_rest_route(self::NS, $path, [
            'methods' => $method,
            'permission_callback' => fn (\WP_REST_Request $r): bool|\WP_Error => $this->allow($r, $method, $access),
            'callback' => fn (\WP_REST_Request $r): \WP_REST_Response|\WP_Error => $this->answer($r, $path, $handler),
        ]);
    }

    private function allow(\WP_REST_Request $r, string $method, Access $access): bool|\WP_Error
    {
        if ($method !== 'GET' && $r->get_header('X-Lumi-Client') !== '1') {
            return Errors::forbidden('Odśwież aplikację i spróbuj ponownie.');
        }
        if ($access === Access::Anyone) {
            return true;
        }
        $account = $this->customer->account();
        if ($account === null) {
            return Errors::loginRequired();
        }
        return $access === Access::Owner && !$account['is_owner'] ? Errors::forbidden('Ten ekran jest tylko dla właścicielki salonu.') : true;
    }

    /** @param callable(\WP_REST_Request):(\WP_REST_Response|\WP_Error) $handler */
    private function answer(\WP_REST_Request $r, string $path, callable $handler): \WP_REST_Response|\WP_Error
    {
        try {
            $response = $handler($r);
        } catch (\Throwable $e) {
            error_log('lumi-client: ' . $r->get_method() . ' ' . $path . ': ' . $e->getMessage());
            return Errors::unexpected();
        }
        if ($response instanceof \WP_REST_Response) {
            $response->header('Cache-Control', 'no-store, max-age=0'); // personal data: no copies in caches
        }
        return $response;
    }
}
