<?php

declare(strict_types=1);

namespace App\Domain\Inventory;

enum MovementType: string
{
    case Delivery = 'delivery';
    case Usage = 'usage';
    case Sale = 'sale';
    case TransferOut = 'transfer_out';
    case TransferIn = 'transfer_in';
    case Correction = 'correction';

    public function label(): string
    {
        return match ($this) {
            self::Delivery => 'Dostawa',
            self::Usage => 'Zużycie przy usłudze',
            self::Sale => 'Sprzedaż',
            self::TransferOut => 'Przesunięcie do innego salonu',
            self::TransferIn => 'Przesunięcie z innego salonu',
            self::Correction => 'Korekta po inwentaryzacji',
        };
    }

    /** +1 adds stock, -1 takes it, 0 means the quantity is the counted state (stock-take). */
    public function direction(): int
    {
        return match ($this) {
            self::Delivery, self::TransferIn => 1,
            self::Usage, self::Sale, self::TransferOut => -1,
            self::Correction => 0,
        };
    }
}
