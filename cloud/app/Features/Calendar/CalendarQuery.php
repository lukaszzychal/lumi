<?php

declare(strict_types=1);

namespace App\Features\Calendar;

use App\Models\Salon;
use App\Models\User;
use Carbon\CarbonImmutable;

/** Reads ?data= and ?salon= the same way on every calendar screen; anything odd falls back to today and her salon. */
final class CalendarQuery
{
    public static function day(string $input): CarbonImmutable
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $input) === 1 && checkdate((int) substr($input, 5, 2), (int) substr($input, 8, 2), (int) substr($input, 0, 4))) {
            return CarbonImmutable::createFromFormat('Y-m-d', $input)->startOfDay();
        }

        return CarbonImmutable::today();
    }

    public static function salon(User $user, ?int $requested): Salon
    {
        if ($requested !== null && $user->canSeeSalon($requested)) {
            return Salon::query()->open()->findOrFail($requested);
        }
        if ($user->salon_id !== null) {
            return Salon::query()->open()->findOrFail($user->salon_id);
        }

        return Salon::query()->open()->orderBy('name')->firstOrFail();
    }
}
