<?php

declare(strict_types=1);

namespace App\Domain\Reporting;

enum ExportStatus: string
{
    case Queued = 'queued';
    case Ready = 'ready';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Queued => 'W kolejce',
            self::Ready => 'Gotowy',
            self::Failed => 'Błąd',
        };
    }
}
