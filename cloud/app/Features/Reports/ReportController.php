<?php

declare(strict_types=1);

namespace App\Features\Reports;

use App\Domain\Reporting\ExportStatus;
use App\Domain\Reporting\Kpi;
use App\Domain\Shared\Money;
use App\Http\Controllers\Controller;
use App\Http\Present;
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

    public function index(ReportFilterRequest $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $period = $request->period();
        $salonIds = $user->visibleSalonIds($request->salonId());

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
                'averageTicket' => Money::format(Kpi::averageTicket($totalRevenue, $totalVisits)),
                'noShowRate' => Kpi::noShowRate($noShows, $totalVisits),
            ],
            'revenueBySalon' => array_map(fn ($r) => $r + ['revenue' => Money::format($r['revenue_grosz'])], $revenue),
            'revenueByDay' => $this->queries->revenueByDay($period, $salonIds),
            'utilisation' => $utilisation,
            'topServices' => array_map(fn ($r) => $r + ['revenue' => Money::format($r['revenue_grosz'])], $this->queries->topServices($period, $salonIds)),
            'stock' => array_map(fn ($r) => $r + ['value' => Money::format($r['value_grosz']), 'usage' => Money::format($r['usage_grosz'])], $this->queries->stock($period, $salonIds)),
        ]);
    }

    public function export(ReportExportRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $salonId = $request->salonId();
        abort_if($salonId !== null && ! in_array($salonId, $user->visibleSalonIds($salonId), true), 404);
        $period = $request->period();

        $export = ReportExport::create([
            'user_id' => $user->id,
            'salon_id' => $salonId,
            'kind' => 'visits',
            'period_from' => $period->from,
            'period_to' => $period->to,
            'status' => ExportStatus::Queued,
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
                'status' => $e->status->value,
                'statusLabel' => $e->status->label(),
                'rows' => $e->row_count,
                'createdAt' => Present::dateTime($e->created_at),
            ]),
        ]);
    }

    public function download(ReportExport $export): StreamedResponse
    {
        Gate::authorize('download-export', $export);
        abort_if($export->path === null || ! Storage::disk('local')->exists($export->path), 404);

        return Storage::disk('local')->download($export->path, basename($export->path), ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Her own export, with its file. Exports are working files, not history, so they can simply go. */
    public function destroyExport(ReportExport $export): RedirectResponse
    {
        Gate::authorize('delete-export', $export);
        if ($export->path !== null) {
            Storage::disk('local')->delete($export->path);
        }
        $export->delete();

        return back()->with('success', 'Usunięto eksport.');
    }
}
