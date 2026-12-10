<?php

declare(strict_types=1);

namespace Lumi\Client\Domain\Auth;

/** The customer's identity: the e-mail used for bookings, compared without case and surrounding spaces. */
final readonly class EmailAddress
{
    private function __construct(public string $value)
    {
    }

    public static function parse(string $input): ?self
    {
        $email = mb_strtolower(trim($input));
        if ($email === '' || mb_strlen($email) > 190 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            return null;
        }
        return new self($email);
    }
}
