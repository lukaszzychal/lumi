<?php

declare(strict_types=1);

namespace App\Features\Reports;

use App\Domain\Shared\Money;
use App\Http\Controllers\Controller;
use App\Models\ReportExport;
use App\Models\Salon;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ReportController extends Controller
{
    public function __construct(private readonly ReportQueries $queries) {}

    public function index(Request $request): Response
    {
        Gate::authorize('view-reports');
        /** @var User $user */
        $user = $request->user();
        $period = ReportPeriod::fromInput($request->query('od') ? (string) $request->query('od') : null, $request->query('do') ? (string) $request->query('do') : null);
        $requestedSalon = $request->integer('salon') ?: null;
        $salonIds = ReportQueries::visibleSalonIds($user, $requestedSalon);

        $revenue = $this->queries->revenueBySalon($period, $salonIds);
        $utilisation = $this->queries->utilisation($period, $salonIds);
        $totalRevenue = array_sum(array_column($revenue, 'revenue_grosz'));
        $totalVisits = array_sum(array_column($revenue, 'visits'));
        $noShows = array_sum(array_column($revenue, 'no_shows'));

        return Inertia::render('Reports/Index', [
            'filters' => ['od' => $period->from->format('Y-m-d'), 'do' => $period->to->format('Y-m-d'), 'salon' => count($salonIds) === 1 ? $salonIds[0] : null],
            'salons' => $user->limitToVisibleSalons(Salon::query(), 'id')->orderBy('name')->get(['id', 'name']),
            'kpi' => [
                'revenue' => Money::format($totalRevenue),
                'visits' => $totalVisits,
                'averageTicket' => Money::format($totalVisits > 0 ? intdiv($totalRevenue, $totalVisits) : 0),
                'noShowRate' => $totalVisits + $noShows > 0 ? (int) round($noShows * 100 / ($totalVisits + $noShows)) : 0,
            ],
            'revenueBySalon' => array_map(fn ($r) => $r + ['revenue' => Money::format($r['revenue_grosz'])], $revenue),
            'revenueByDay' => $this->queries->revenueByDay($period, $salonIds),
            'utilisation' => $utilisation,
            'topServices' => array_map(fn ($r) => $r + ['revenue' => Money::format($r['revenue_grosz'])], $this->queries->topServices($period, $salonIds)),
            'stock' => array_map(fn ($r) => $r + ['value' => Money::format($r['value_grosz']), 'usage' => Money::format($r['usage_grosz'])], $this->queries->stock($period, $salonIds)),
        ]);
    }

    public function export(Request $request): RedirectResponse
    {
        Gate::authorize('view-reports');
        /** @var User $user */
        $user = $request->user();
        $data = $request->validate([
            'od' => ['required', 'date_format:Y-m-d'],
            'do' => ['required', 'date_format:Y-m-d', 'after_or_equal:od'],
            'salon' => ['nullable', 'integer'],
        ]);
        $salonId = isset($data['salon']) ? (int) $data['salon'] : null;
        abort_if($salonId !== null && ! in_array($salonId, ReportQueries::visibleSalonIds($user, $salonId), true), 404);

        $export = ReportExport::create([
            'user_id' => $user->id,
            'salon_id' => $salonId,
            'kind' => 'visits',
            'period_from' => $data['od'],
            'period_to' => $data['do'],
            'status' => 'queued',
        ]);
        ExportVisitsCsv::dispatch($export->id);

        return redirect('/raporty/eksporty')->with('success', 'Eksport w kolejce. Dostaniesz powiadomienie, gdy plik będzie gotowy.');
    }

    public function exports(Request $request): Response
    {
        Gate::authorize('view-reports');
        /** @var User $user */
        $user = $request->user();

        return Inertia::render('Reports/Exports', [
            'exports' => ReportExport::query()->with('salon:id,name')->where('user_id', $user->id)->latest('id')->limit(20)->get()->map(fn (ReportExport $e) => [
                'id' => $e->id,
                'period' => $e->period_from->format('d.m.Y').' – '.$e->period_to->format('d.m.Y'),
                'salon' => $e->salon->name ?? 'Wszystkie salony',
                'status' => $e->status,
                'rows' => $e->row_count,
                'createdAt' => $e->created_at->timezone('Europe/Warsaw')->format('d.m.Y H:i'),
            ]),
        ]);
    }

    public function download(ReportExport $export): StreamedResponse
    {
        Gate::authorize('download-export', $export);
        abort_if($export->path === null || ! Storage::disk('local')->exists($export->path), 404);

        return Storage::disk('local')->download($export->path, basename($export->path), ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
