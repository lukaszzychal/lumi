<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Domain\Shared\Money;
use App\Features\Platform\PlatformReport;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/** Recurring revenue, trials and churn of the whole platform. */
class RevenueStats extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected static bool $isLazy = false;

    protected ?string $heading = 'Przychody i abonamenty';

    protected ?string $description = 'Netto, z abonamentów w Stripe (tryb testowy) i okresów próbnych sieci.';

    protected function getStats(): array
    {
        $metrics = app(PlatformReport::class)->metrics();
        $conversion = $metrics->trialConversion();
        $churn = $metrics->churnLast30Days();
        $paying = array_sum(array_column($metrics->byPlan(), 'count'));

        return [
            Stat::make('MRR', Money::format($metrics->mrrGrosze()))->description("miesięcznie, {$paying} płacących sieci"),
            Stat::make('ARR', Money::format($metrics->arrGrosze()))->description('MRR × 12'),
            Stat::make('Okresy próbne', (string) $metrics->trialsRunning())->description('sieci, które jeszcze testują'),
            Stat::make('Konwersja próby', $conversion['rate'] === null ? '–' : self::percent($conversion['rate']))
                ->description("{$conversion['converted']} z {$conversion['ended']} zakończonych prób płaci"),
            Stat::make('Rezygnacje, 30 dni', (string) $churn['canceled'])
                ->description($churn['rate'] === null ? 'brak płacących' : 'churn '.self::percent($churn['rate'])),
        ];
    }

    private static function percent(float $rate): string
    {
        return number_format($rate * 100, 0, ',', ' ').'%';
    }
}
