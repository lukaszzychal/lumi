<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Features\Platform\PlatformReport;
use Filament\Widgets\ChartWidget;

class NewTenantsChart extends ChartWidget
{
    protected static ?int $sort = 3;

    protected static bool $isLazy = false;

    protected ?string $heading = 'Nowe sieci w miesiącu';

    protected ?string $description = 'Ostatnie 6 miesięcy, według daty założenia konta.';

    protected int|string|array $columnSpan = 'full';

    protected ?string $maxHeight = '240px';

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        $series = app(PlatformReport::class)->metrics()->newTenantsPerMonth(6);
        $months = ['01' => 'sty', '02' => 'lut', '03' => 'mar', '04' => 'kwi', '05' => 'maj', '06' => 'cze', '07' => 'lip', '08' => 'sie', '09' => 'wrz', '10' => 'paź', '11' => 'lis', '12' => 'gru'];

        return [
            'datasets' => [['label' => 'Nowe sieci', 'data' => array_values($series)]],
            'labels' => array_map(fn (string $ym) => $months[substr($ym, 5, 2)].' '.substr($ym, 0, 4), array_keys($series)),
        ];
    }

    protected function getOptions(): array
    {
        return ['plugins' => ['legend' => ['display' => false]], 'scales' => ['y' => ['ticks' => ['precision' => 0]]]];
    }
}
