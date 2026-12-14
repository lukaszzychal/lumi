<?php

declare(strict_types=1);

namespace App\Features\Services;

use App\Domain\Scheduling\BookingRules;
use App\Domain\Shared\Money;

/** Price and duration rules shared by the service forms; the duration follows the booking grid. */
final class ServiceRules
{
    public const MAX_PRICE_ZL = 5000;

    public const MAX_MINUTES = 480;

    /** @return list<string> */
    public static function price(): array
    {
        return ['required', 'numeric', 'min:0', 'max:'.self::MAX_PRICE_ZL];
    }

    /** @return list<string> */
    public static function minutes(): array
    {
        $grid = BookingRules::GRID_MINUTES;

        return ['required', 'integer', 'min:'.$grid, 'max:'.self::MAX_MINUTES, 'multiple_of:'.$grid];
    }

    /** @return array<string, string> */
    public static function messages(): array
    {
        $grid = BookingRules::GRID_MINUTES;

        return [
            'minutes.multiple_of' => "Czas trwania co {$grid} minut.",
            'minutes.min' => "Usługa trwa co najmniej {$grid} minut.",
            'minutes.max' => 'Usługa trwa najwyżej 8 godzin.',
            'minutes.required' => 'Podaj czas trwania.',
            'price_zl.max' => 'Cena do '.self::MAX_PRICE_ZL.' zł.',
            'price_zl.min' => 'Cena nie może być ujemna.',
            'price_zl.required' => 'Podaj cenę.',
            'name.required' => 'Podaj nazwę usługi.',
            'name.required_without' => 'Podaj nazwę nowej usługi.',
            'name.unique' => 'Usługa o tej nazwie już jest w katalogu.',
            'category.required' => 'Podaj kategorię.',
            'category.required_without' => 'Podaj kategorię.',
        ];
    }

    public static function grosze(mixed $zloty): int
    {
        return Money::groszeFromZloty(is_numeric($zloty) ? $zloty : 0);
    }
}
