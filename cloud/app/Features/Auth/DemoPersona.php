<?php

declare(strict_types=1);

namespace App\Features\Auth;

use App\Domain\Access\Role;

/** The four public demo accounts of the "Studio Lumi" chain, one per role. */
enum DemoPersona: string
{
    case Owner = 'wlascicielka';
    case Manager = 'kierowniczka';
    case Stylist = 'stylistka';
    case Reception = 'recepcja';

    /** The read-only account of the platform panel (/admin), seeded by PlatformSeeder. */
    public const PLATFORM_EMAIL = 'platforma@lumi-cloud.test';

    public function email(): string
    {
        return match ($this) {
            self::Owner => 'wlascicielka@lumi-cloud.test',
            self::Manager => 'kierowniczka@lumi-cloud.test',
            self::Stylist => 'stylistka@lumi-cloud.test',
            self::Reception => 'recepcja@lumi-cloud.test',
        };
    }

    public function role(): Role
    {
        return match ($this) {
            self::Owner => Role::Owner,
            self::Manager => Role::Manager,
            self::Stylist => Role::Stylist,
            self::Reception => Role::Reception,
        };
    }

    public function hint(): string
    {
        return match ($this) {
            self::Owner => 'Cała sieć: pulpit, raporty, magazyn, abonament',
            self::Manager => 'Salon Mokotów: kalendarz, zespół, magazyn',
            self::Stylist => 'Własny dzień i wizyty',
            self::Reception => 'Kalendarz i klienci salonu Mokotów',
        };
    }

    /** What this role does in the app, for the "Kto czego używa" guide. */
    public function duties(): string
    {
        return match ($this) {
            self::Owner => 'Cała sieć: pulpit z wynikami, raporty i eksporty, salony, zespół, katalog usług i produktów, magazyn każdego salonu, abonament.',
            self::Manager => 'Swój salon (Mokotów): kalendarz i wizyty, klienci, zespół salonu, ceny usług, magazyn i progi niskiego stanu, SMS-y.',
            self::Stylist => '„Mój dzień”: własne wizyty z notatkami o klientkach, oznaczanie wizyt jako zakończonych albo nieobecności.',
            self::Reception => 'Kalendarz salonu Mokotów: umawianie, zmiana i odwoływanie wizyt, klienci, skrzynka SMS.',
        };
    }

    /** @return list<array{key: string, label: string, hint: string, email: string}> */
    public static function forLoginScreen(): array
    {
        return array_map(fn (self $p) => [
            'key' => $p->value,
            'label' => $p->role()->label(),
            'hint' => $p->hint(),
            'email' => $p->email(),
        ], self::cases());
    }
}
