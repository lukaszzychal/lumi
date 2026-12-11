<?php

declare(strict_types=1);

namespace App\Http;

use App\Domain\Access\Role;
use App\Models\User;

/** Menu entries per role. Hiding a link is convenience only; every route is protected by its policy. */
final class Navigation
{
    /** @return list<array{label: string, href: string}> */
    public static function for(User $user): array
    {
        $role = $user->role;
        if ($role === null) {
            return [];
        }
        $items = [];
        if ($role === Role::Stylist) {
            $items[] = ['label' => 'Mój dzień', 'href' => '/moj-dzien'];
        } else {
            $items[] = ['label' => 'Pulpit', 'href' => '/'];
            $items[] = ['label' => 'Kalendarz', 'href' => '/kalendarz'];
            $items[] = ['label' => 'Klienci', 'href' => '/klienci'];
        }
        if ($role->managesStock()) {
            $items[] = ['label' => 'Magazyn', 'href' => '/magazyn'];
        }
        if ($role->seesReports()) {
            $items[] = ['label' => 'Raporty', 'href' => '/raporty'];
        }
        if ($role->managesFrontDesk()) {
            $items[] = ['label' => 'SMS', 'href' => '/sms'];
        }
        if ($role === Role::Owner || $role === Role::Manager) {
            $items[] = ['label' => 'Usługi', 'href' => '/uslugi'];
            $items[] = ['label' => 'Zespół', 'href' => '/zespol'];
            $items[] = ['label' => $role === Role::Owner ? 'Salony' : 'Salon', 'href' => '/salony'];
        }
        if ($role === Role::Owner) {
            $items[] = ['label' => 'Abonament', 'href' => '/abonament'];
        }

        return $items;
    }
}
