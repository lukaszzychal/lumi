<?php

declare(strict_types=1);

namespace App\Features\Dashboard;

use App\Domain\Scheduling\AppointmentStatus;
use App\Domain\Shared\Money;
use App\Features\Calendar\CalendarController;
use App\Features\Reports\ReportPeriod;
use App\Features\Reports\ReportQueries;
use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\StockLevel;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class DashboardController extends Controller
{
    public function __construct(private readonly ReportQueries $queries) {}

    public function __invoke(Request $request): Response|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        if ($user->role?->takesAppointments()) {
            return redirect('/moj-dzien');
        }
        $salonIds = ReportQueries::visibleSalonIds($user, null);
        $today = new ReportPeriod(CarbonImmutable::today(), CarbonImmutable::today());
        $week = new ReportPeriod(CarbonImmutable::today()->subDays(6), CarbonImmutable::today());

        $todayVisits = $this->queries->visits($today, $salonIds)->where('status', '!=', AppointmentStatus::Cancelled)->count();
        $weekRevenue = $this->queries->revenueBySalon($week, $salonIds);
        $utilisation = $this->queries->utilisation($today, $salonIds);
        $booked = array_sum(array_column($utilisation, 'booked_minutes'));
        $available = array_sum(array_column($utilisation, 'available_minutes'));

        $lowStock = $user->role?->managesStock()
            ? StockLevel::query()->with(['product:id,name,unit', 'salon:id,name'])
                ->whereIn('salon_id', $salonIds)
                ->where('low_stock_threshold', '>', 0)
                ->whereColumn('quantity', '<=', 'low_stock_threshold')
                ->orderBy('quantity')->limit(6)->get()
                ->map(fn (StockLevel $l) => ['product' => $l->product->name, 'salon' => $l->salon->name, 'quantity' => $l->quantity, 'unit' => $l->product->unit, 'salonId' => $l->salon_id])
            : [];

        $next = Appointment::query()
            ->with(['client:id,first_name,last_name', 'service:id,name', 'stylist:id,name'])
            ->whereIn('salon_id', $salonIds)
            ->where('status', AppointmentStatus::Booked)
            ->where('starts_at', '>=', now())
            ->orderBy('starts_at')
            ->limit(6)
            ->get()
            ->map(fn (Appointment $a) => CalendarController::visitRow($a));

        return Inertia::render('Dashboard', [
            'scope' => count($salonIds) > 1 ? 'Cała sieć' : ($user->salon->name ?? ''),
            'kpi' => [
                'todayVisits' => $todayVisits,
                'weekRevenue' => Money::format(array_sum(array_column($weekRevenue, 'revenue_grosz'))),
                'todayUtilisation' => $available > 0 ? (int) round($booked * 100 / $available) : 0,
                'lowStock' => is_countable($lowStock) ? count($lowStock) : 0,
            ],
            'revenueBySalon' => array_map(fn ($r) => $r + ['revenue' => Money::format($r['revenue_grosz'])], $weekRevenue),
            'revenueByDay' => $this->queries->revenueByDay($week, $salonIds),
            'lowStock' => $lowStock,
            'next' => $next,
            'seesReports' => $user->role?->seesReports() === true,
        ]);
    }
}
