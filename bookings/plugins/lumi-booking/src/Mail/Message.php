<?php

declare(strict_types=1);

namespace Lumi\Booking\Mail;

final readonly class Message
{
    public function __construct(public string $subject, public string $text, public string $html)
    {
    }
}
