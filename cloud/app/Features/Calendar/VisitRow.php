<?php

declare(strict_types=1);

namespace App\Features\Calendar;

use App\Domain\Shared\Money;
use App\Http\Present;
use App\Models\Appointment;

/** One visit as every screen shows it (calendar, "my day", client card, dashboard): one shape, one place. */
final class VisitRow
{
    /** @return array{id: int, stylistId: int, stylist: string|null, client: string, service: string, start: string, end: string, date: string, minutes: int, status: string, statusLabel: string, price: string} */
    public static function from(Appointment $a): array
    {
        return [
            'id' => $a->id,
            'stylistId' => $a->stylist_id,
            'stylist' => $a->relationLoaded('stylist') ? $a->stylist->name : null,
            'client' => $a->client->fullName(),
            'service' => $a->service->name,
            'start' => Present::time($a->starts_at),
            'end' => Present::time($a->ends_at),
            'date' => Present::date($a->starts_at),
            'minutes' => $a->timeRange()->minutes(),
            'status' => $a->status->value,
            'statusLabel' => $a->status->label(),
            'price' => Money::format($a->price_grosz),
        ];
    }
}
