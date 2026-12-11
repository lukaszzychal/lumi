<?php

declare(strict_types=1);

namespace App\Features\Inventory;

/**
 * What the stock form records. A transfer becomes two movements and a count becomes a correction,
 * so these are form choices, not MovementType values.
 */
enum StockEntryKind: string
{
    case Delivery = 'delivery';
    case Sale = 'sale';
    case Transfer = 'transfer';
    case Count = 'count';

    public function label(): string
    {
        return match ($this) {
            self::Delivery => 'Dostawa',
            self::Sale => 'Sprzedaż',
            self::Transfer => 'Przesunięcie do innego salonu',
            self::Count => 'Inwentaryzacja (stan policzony)',
        };
    }

    /** @return list<array{value: string, label: string}> */
    public static function options(): array
    {
        return array_map(fn (self $kind) => ['value' => $kind->value, 'label' => $kind->label()], self::cases());
    }
}
