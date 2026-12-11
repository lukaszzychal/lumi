<?php

declare(strict_types=1);

namespace Lumi\Client\Domain\Auth;

/** The customer's identity: the e-mail used for bookings, compared without case and surrounding spaces. */
final readonly class EmailAddress
{
    /** Same as the e-mail columns (varchar(190)) in A2 and A4. */
    public const MAX_LENGTH = 190;

    /** Domains reserved for examples (RFC 2606, RFC 6761): nobody receives mail there. */
    private const EXAMPLE_DOMAINS = ['example.com', 'example.net', 'example.org'];
    private const EXAMPLE_TLDS = ['example', 'invalid', 'test'];

    private function __construct(public string $value)
    {
    }

    public static function parse(string $input): ?self
    {
        $email = mb_strtolower(trim($input));
        if ($email === '' || mb_strlen($email) > self::MAX_LENGTH || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            return null;
        }
        return new self($email);
    }

    /**
     * True for addresses that cannot belong to a real person. The demo shows the login code on screen only for
     * these: A2 visitors type their real address into the shared booking database (ADR 0003).
     */
    public function isReservedForExamples(): bool
    {
        $domain = substr($this->value, (int) strrpos($this->value, '@') + 1);
        if (in_array(substr($domain, (int) strrpos($domain, '.') + 1), self::EXAMPLE_TLDS, true)) {
            return true;
        }
        foreach (self::EXAMPLE_DOMAINS as $example) {
            if ($domain === $example || str_ends_with($domain, '.' . $example)) {
                return true;
            }
        }
        return false;
    }
}
