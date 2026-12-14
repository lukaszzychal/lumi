<?php

declare(strict_types=1);

namespace App\Features\Auth;

/**
 * "Kto czego używa": every address of Lumi Cloud, who signs in there and what they do. Shown on the app's
 * login page and on the platform panel's login page, so both say the same.
 */
final class WhoUsesWhat
{
    public const PLATFORM_DUTIES = 'Firma, która sprzedaje Lumi Cloud: lista sieci salonów, abonamenty i przychody (MRR), okresy próbne, użycie planów. W demo tylko odczyt.';

    /** @return list<array{url: string, who: string, does: string, email: string}> */
    public static function entries(): array
    {
        $app = array_map(fn (DemoPersona $p) => [
            'url' => '/logowanie',
            'who' => $p->role()->label(),
            'does' => $p->duties(),
            'email' => $p->email(),
        ], DemoPersona::cases());

        return [...$app, ['url' => '/admin', 'who' => 'Operator platformy', 'does' => self::PLATFORM_DUTIES, 'email' => DemoPersona::PLATFORM_EMAIL]];
    }
}
