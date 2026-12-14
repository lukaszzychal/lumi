<?php

declare(strict_types=1);

namespace App\Domain\Messaging;

/** Port for text messages. Adapters: the demo outbox (sandbox) and a switched-off stub for a real provider. */
interface SmsGateway
{
    /** @return string provider message id */
    public function send(SmsMessage $message): string;

    public function name(): string;
}
