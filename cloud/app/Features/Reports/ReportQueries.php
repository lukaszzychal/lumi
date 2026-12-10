<?php

declare(strict_types=1);

namespace App\Features\Reports;

use App\Domain\Access\Role;
use App\Domain\Inventory\MovementType;
use App\Domain\Reporting\Utilisation;
use App\Domain\Scheduling\AppointmentStatus;
use App\Models\Appointment;
use App\Models\Salon;
use App\Models\StockLevel;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Aggregates for the reports screen. Every query starts from a tenant-scoped model, so the chain filter
 * is applied by the global scope; $salonIds narrows it further for managers.
 */
final class ReportQueries
{
    /**
     * @param  list<int>  $salonIds
     * @return list<array{salon_id: int, salon: string, revenue_grosz: int, visits: int, no_shows: int}>
     */
    public function revenueBySalon(ReportPeriod $period, array $salonIds): array
    {
        $rows = $this->visits($period, $salonIds)
            ->selectRaw('salon_id')
            ->selectRaw("COALESCE(SUM(price_grosz) FILTER (WHERE status = 'completed'), 0) AS revenue_grosz")
            ->selectRaw("COUNT(*) FILTER (WHERE status = 'completed') AS visits")
            ->selectRaw("COUNT(*) FILTER (WHERE status = 'no_show') AS no_shows")
            ->groupBy('salon_id')
            ->toBase()
            ->get()
            ->keyBy('salon_id');

        return Salon::query()->whereIn('id', $salonIds)->orderBy('name')->get()->map(fn (Salon $salon) => [
            'salon_id' => $salon->id,
            'salon' => $salon->name,
            'revenue_grosz' => (int) ($rows[$salon->id]->revenue_grosz ?? 0),
            'visits' => (int) ($rows[$salon->id]->visits ?? 0),
            'no_shows' => (int) ($rows[$salon->id]->no_shows ?? 0),
        ])->values()->all();
    }

    /**
     * @param  list<int>  $salonIds
     * @return list<array{day: string, revenue_grosz: int}>
     */
    public function revenueByDay(ReportPeriod $period, array $salonIds): array
    {
        $rows = $this->visits($period, $salonIds)
            ->where('status', AppointmentStatus::Completed)
            ->selectRaw("to_char(starts_at AT TIME ZONE 'Europe/Warsaw', 'YYYY-MM-DD') AS day, SUM(price_grosz) AS revenue_grosz")
            ->groupByRaw('1')
            ->toBase()
            ->pluck('revenue_grosz', 'day');

        $out = [];
        foreach ($period->days() as $day) {
            $key = $day->format('Y-m-d');
            $out[] = ['day' => $key, 'revenue_grosz' => (int) ($rows[$key] ?? 0)];
        }

        return $out;
    }

    /**
     * @param  list<int>  $salonIds
     * @return list<array{stylist_id: int, stylist: string, salon: string, booked_minutes: int, available_minutes: int, percent: int}>
     */
    public function utilisation(ReportPeriod $period, array $salonIds): array
    {
        $booked = $this->visits($period, $salonIds)
            ->whereIn('status', [AppointmentStatus::Booked, AppointmentStatus::Completed, AppointmentStatus::NoShow])
            ->selectRaw('stylist_id, SUM(EXTRACT(EPOCH FROM (ends_at - starts_at)) / 60)::int AS minutes')
            ->groupBy('stylist_id')
            ->toBase()
            ->pluck('minutes', 'stylist_id');

        $salons = Salon::query()->whereIn('id', $salonIds)->get()->keyBy('id');
        $openMinutes = $salons->map(function (Salon $salon) use ($period): int {
            $hours = $salon->openingHours();
            $sum = 0;
            foreach ($period->days() as $day) {
                $sum += $hours->minutesOn($day->toDateTimeImmutable());
            }

            return $sum;
        });

        return User::query()
            ->where('role', Role::Stylist)
            ->whereIn('salon_id', $salonIds)
            ->orderBy('name')
            ->get()
            ->map(function (User $stylist) use ($booked, $openMinutes, $salons): array {
                $available = (int) ($openMinutes[$stylist->salon_id] ?? 0);
                $minutes = (int) ($booked[$stylist->id] ?? 0);

                return [
                    'stylist_id' => $stylist->id,
                    'stylist' => $stylist->name,
                    'salon' => $salons[$stylist->salon_id]->name ?? '',
                    'booked_minutes' => $minutes,
                    'available_minutes' => $available,
                    'percent' => Utilisation::percent($minutes, $available),
                ];
            })->values()->all();
    }

    /**
     * @param  list<int>  $salonIds
     * @return list<array{service: string, visits: int, revenue_grosz: int}>
     */
    public function topServices(ReportPeriod $period, array $salonIds, int $limit = 8): array
    {
        return $this->visits($period, $salonIds)
            ->where('appointments.status', AppointmentStatus::Completed)
            ->join('services', 'services.id', '=', 'appointments.service_id')
            ->selectRaw('services.name AS service, COUNT(*) AS visits, SUM(appointments.price_grosz) AS revenue_grosz')
            ->groupBy('services.name')
            ->orderByDesc('revenue_grosz')
            ->limit($limit)
            ->toBase()
            ->get()
            ->map(fn ($r) => ['service' => (string) $r->service, 'visits' => (int) $r->visits, 'revenue_grosz' => (int) $r->revenue_grosz])
            ->all();
    }

    /**
     * Stock value now (quantity times purchase cost) and the cost of product used at visits in the period.
     *
     * @param  list<int>  $salonIds
     * @return list<array{salon: string, value_grosz: int, usage_grosz: int, low_items: int}>
     */
    public function stock(ReportPeriod $period, array $salonIds): array
    {
        $value = StockLevel::query()
            ->whereIn('stock_levels.salon_id', $salonIds)
            ->join('products', 'products.id', '=', 'stock_levels.product_id')
            ->selectRaw('stock_levels.salon_id, SUM(stock_levels.quantity * products.unit_cost_grosz) AS value_grosz')
            ->selectRaw('COUNT(*) FILTER (WHERE stock_levels.low_stock_threshold > 0 AND stock_levels.quantity <= stock_levels.low_stock_threshold) AS low_items')
            ->groupBy('stock_levels.salon_id')
            ->toBase()
            ->get()
            ->keyBy('salon_id');

        $usage = StockMovement::query()
            ->whereIn('salon_id', $salonIds)
            ->where('type', MovementType::Usage)
            ->where('created_at', '>=', $period->startsAt())
            ->where('created_at', '<', $period->endsBefore())
            ->selectRaw('salon_id, SUM(-quantity_change * unit_cost_grosz) AS usage_grosz')
            ->groupBy('salon_id')
            ->toBase()
            ->pluck('usage_grosz', 'salon_id');

        return Salon::query()->whereIn('id', $salonIds)->orderBy('name')->get()->map(fn (Salon $s) => [
            'salon' => $s->name,
            // Quantities are in ml/g/szt and the cost is per unit, so the product is already in grosze.
            'value_grosz' => (int) ($value[$s->id]->value_grosz ?? 0),
            'usage_grosz' => (int) ($usage[$s->id] ?? 0),
            'low_items' => (int) ($value[$s->id]->low_items ?? 0),
        ])->values()->all();
    }

    /**
     * @param  list<int>  $salonIds
     * @return Builder<Appointment>
     */
    public function visits(ReportPeriod $period, array $salonIds): Builder
    {
        return Appointment::query()
            ->whereIn('appointments.salon_id', $salonIds)
            ->where('appointments.starts_at', '>=', $period->startsAt())
            ->where('appointments.starts_at', '<', $period->endsBefore());
    }

    /** @return list<int> */
    public static function visibleSalonIds(User $user, ?int $requested): array
    {
        /** @var Collection<int, int> $ids */
        $ids = $user->limitToVisibleSalons(Salon::query(), 'id')->orderBy('name')->pluck('id');
        if ($requested !== null && $ids->contains($requested)) {
            return [$requested];
        }

        return $ids->values()->all();
    }
}
