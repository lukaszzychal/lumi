<?php

declare(strict_types=1);

namespace App\Features\Messaging;

use App\Domain\Messaging\SmsGateway;
use App\Domain\Messaging\SmsGatewayUnavailable;
use App\Domain\Messaging\SmsMessage;

/**
 * Placeholder for SMSAPI.pl, a Polish provider. Switched off on purpose: the demo must never text real people.
 * A real adapter would POST to https://api.smsapi.pl/sms.do with the token from env and return the message id.
 */
final class SmsApiGateway implements SmsGateway
{
    public function send(SmsMessage $message): string
    {
        throw new SmsGatewayUnavailable('SMSAPI adapter is disabled in this build; use SMS_GATEWAY=sandbox.');
    }

    public function name(): string
    {
        return 'smsapi';
    }
}
