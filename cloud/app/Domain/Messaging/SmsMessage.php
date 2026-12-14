<?php

declare(strict_types=1);

namespace App\Domain\Messaging;

final readonly class SmsMessage
{
    public function __construct(
        public PhoneNumber $to,
        public string $body,
    ) {}

    /** GSM-7 without Polish letters fits 160 characters; longer texts cost more parts on real gateways. */
    public function parts(): int
    {
        $length = mb_strlen($this->body);
        $unicode = preg_match('/[^\x00-\x7F]/', $this->body) === 1;
        $single = $unicode ? 70 : 160;
        $multi = $unicode ? 67 : 153;

        return $length <= $single ? 1 : (int) ceil($length / $multi);
    }
}
