<?php

declare(strict_types=1);

namespace App\Features\Clients;

use App\Models\Appointment;
use App\Models\Client;
use App\Models\SmsMessage;
use Illuminate\Support\Facades\DB;

/**
 * GDPR erasure of a client. Without visits the card is deleted. With visits the personal data is removed
 * (name, phone, e-mail, notes, the text and number of her SMS) while the visits stay for revenue and reports.
 */
final class ClientErasure
{
    public const ANONYMOUS_FIRST_NAME = 'Dane usunięte';

    public static function hasVisits(Client $client): bool
    {
        return Appointment::query()->where('client_id', $client->id)->exists();
    }

    /** @return bool true when deleted, false when anonymised */
    public function erase(Client $client): bool
    {
        if (! self::hasVisits($client)) {
            $client->delete();

            return true;
        }
        DB::transaction(function () use ($client): void {
            $client->forceFill([
                'first_name' => self::ANONYMOUS_FIRST_NAME,
                'last_name' => '(RODO #'.$client->id.')',
                'phone' => null,
                'email' => null,
                'notes' => null,
                'sms_consent' => false,
                'anonymised_at' => now(),
            ])->save();
            SmsMessage::query()
                ->whereIn('appointment_id', Appointment::query()->where('client_id', $client->id)->select('id'))
                ->update(['to' => '+48*********', 'body' => 'Treść usunięta na prośbę klienta (RODO).']);
        });

        return false;
    }
}
