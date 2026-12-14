<?php

declare(strict_types=1);

namespace Lumi\Client\Wp\Api;

/**
 * Every error answer of the API in one place, so each kind has one code and one status:
 * 422 the request content is not acceptable, 404 nothing of the kind (or not yours), 409 the state forbids it,
 * 429 too many tries, 401 no session, 403 not allowed. Messages are Polish sentences for people.
 */
final class Errors
{
    /** @param array<string,string> $fields per-field messages for the form */
    public static function invalid(string $message, array $fields = [], string $code = 'lumi_client_invalid'): \WP_Error
    {
        return new \WP_Error($code, $message, ['status' => 422, 'errors' => $fields]);
    }

    public static function notFound(string $message): \WP_Error
    {
        return new \WP_Error('lumi_client_not_found', $message, ['status' => 404]);
    }

    public static function conflict(string $code, string $message): \WP_Error
    {
        return new \WP_Error($code, $message, ['status' => 409]);
    }

    public static function rateLimited(string $message = 'Zbyt wiele prób. Spróbuj za godzinę.'): \WP_Error
    {
        return new \WP_Error('lumi_client_rate_limited', $message, ['status' => 429]);
    }

    public static function loginRequired(): \WP_Error
    {
        return new \WP_Error('lumi_client_login', 'Zaloguj się ponownie.', ['status' => 401]);
    }

    public static function forbidden(string $message): \WP_Error
    {
        return new \WP_Error('lumi_client_forbidden', $message, ['status' => 403]);
    }

    public static function unexpected(): \WP_Error
    {
        return new \WP_Error('lumi_client_error', 'Coś poszło nie tak. Spróbuj za chwilę.', ['status' => 500]);
    }
}
