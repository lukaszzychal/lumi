<?php

declare(strict_types=1);

namespace App\Features\Messaging;

use App\Domain\Messaging\SmsGateway;
use App\Domain\Messaging\SmsMessage;
use Illuminate\Support\Str;

/**
 * Demo adapter: nothing leaves the server. The message is kept in the outbox table by the caller
 * and shown in "Skrzynka SMS (demo)".
 */
final class SandboxSmsGateway implements SmsGateway
{
    public function send(SmsMessage $message): string
    {
        return 'sandbox-'.Str::ulid();
    }

    public function name(): string
    {
        return 'sandbox';
    }
}
