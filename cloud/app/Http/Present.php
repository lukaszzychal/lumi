<?php

declare(strict_types=1);

namespace App\Http;

use Carbon\CarbonInterface;

/** Dates and times as the salon reads them: in the app's time zone (config app.timezone), Polish formats. */
final class Present
{
    public static function local(CarbonInterface $moment): CarbonInterface
    {
        return $moment->copy()->setTimezone((string) config('app.timezone'));
    }

    public static function date(CarbonInterface $moment): string
    {
        return self::local($moment)->format('Y-m-d');
    }

    public static function time(CarbonInterface $moment): string
    {
        return self::local($moment)->format('H:i');
    }

    public static function dateTime(?CarbonInterface $moment): ?string
    {
        return $moment === null ? null : self::local($moment)->format('d.m.Y H:i');
    }
}
