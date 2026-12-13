<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Domain\Billing\Plan;
use App\Domain\Shared\Money;
use App\Features\Platform\PlatformReport;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/** Paying subscriptions per plan, with the revenue each plan brings. */
class PlanStats extends StatsOverviewWidget
{
    protected static ?int $sort = 2;

    protected static bool $isLazy = false;

    protected ?string $heading = 'Płacące abonamenty według planu';

    protected function getStats(): array
    {
        $byPlan = app(PlatformReport::class)->metrics()->byPlan();

        return array_map(
            fn (Plan $plan) => Stat::make("Plan {$plan->label()}", (string) $byPlan[$plan->value]['count'])
                ->description(Money::format($byPlan[$plan->value]['mrrGrosze']).' MRR · '.Money::format($plan->monthlyPriceGrosze()).' / mies. za sieć'),
            Plan::cases(),
        );
    }
}
