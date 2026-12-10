<?php

declare(strict_types=1);

namespace Lumi\Client\Domain\Loyalty;

/** A small fixed catalogue (ADR 0004). The code from a redemption is shown at the salon desk. */
final class RewardCatalogue
{
    /** @return list<Reward> cheapest first */
    public static function all(): array
    {
        return [
            new Reward('coffee-blowdry', 'Kawa i ekspresowe modelowanie', 300, 'Do dowolnej wizyty, 15 minut.'),
            new Reward('repair-treatment', 'Kuracja odbudowująca do strzyżenia', 600, 'Zamiast płatnej kuracji przy strzyżeniu.'),
            new Reward('colour-discount', '50 zł mniej za koloryzację', 1000, 'Koloryzacja jednolita, balayage lub airtouch.'),
        ];
    }

    public static function find(string $id): ?Reward
    {
        foreach (self::all() as $reward) {
            if ($reward->id === $id) {
                return $reward;
            }
        }
        return null;
    }

    /** The cheapest reward the balance does not cover yet, to show how far it is. */
    public static function nextGoal(int $balance): ?Reward
    {
        foreach (self::all() as $reward) {
            if ($reward->cost > $balance) {
                return $reward;
            }
        }
        return null;
    }
}
