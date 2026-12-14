<?php

declare(strict_types=1);

namespace App\Http;

use App\Domain\Access\Role;
use App\Models\Appointment;
use App\Models\Client;
use App\Models\Salon;
use App\Models\SalonService;
use App\Models\StockLevel;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * The menu, built from the same abilities that guard the routes, so a role never sees a link it cannot open.
 * Hiding a link is convenience only; every route still checks its policy.
 */
final class Navigation
{
    /** @return list<array{label: string, href: string}> */
    public static function for(User $user): array
    {
        $gate = Gate::forUser($user);
        $entries = [
            ['Mój dzień', '/moj-dzien', $gate->allows('viewOwnDay', Appointment::class)],
            ['Pulpit', '/', $gate->allows('useCalendar', Appointment::class)],
            ['Kalendarz', '/kalendarz', $gate->allows('useCalendar', Appointment::class)],
            ['Klienci', '/klienci', $gate->allows('viewAny', Client::class)],
            ['Magazyn', '/magazyn', $gate->allows('viewAny', StockLevel::class)],
            ['Raporty', '/raporty', $gate->allows('view-reports')],
            ['SMS', '/sms', $gate->allows('view-sms-outbox')],
            ['Usługi', '/uslugi', $gate->allows('viewAny', SalonService::class)],
            ['Zespół', '/zespol', $gate->allows('viewAny', User::class)],
            [$user->role === Role::Owner ? 'Salony' : 'Salon', '/salony', $gate->allows('viewAny', Salon::class)],
            ['Abonament', '/abonament', $gate->allows('manage-billing')],
        ];

        return array_values(array_map(
            fn (array $entry) => ['label' => $entry[0], 'href' => $entry[1]],
            array_filter($entries, fn (array $entry) => $entry[2]),
        ));
    }
}
