<?php

declare(strict_types=1);

namespace App\Features\Reports;

use App\Domain\Reporting\CsvDocument;
use App\Domain\Scheduling\AppointmentStatus;
use App\Models\Appointment;
use App\Models\ReportExport;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Writes the visit list for a period to a private CSV file and tells the person who asked.
 * Runs on the queue because a chain's year of visits is too much for one web request.
 */
final class ExportVisitsCsv implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;

    public int $tries = 2;

    public function __construct(public readonly int $exportId) {}

    public function handle(ReportQueries $queries): void
    {
        $export = ReportExport::query()->findOrFail($this->exportId);
        $user = User::query()->findOrFail($export->user_id);
        $period = new ReportPeriod($export->period_from->toImmutable(), $export->period_to->toImmutable());
        $salonIds = ReportQueries::visibleSalonIds($user, $export->salon_id);

        $rows = [];
        $queries->visits($period, $salonIds)
            ->with(['salon:id,name', 'stylist:id,name', 'client:id,first_name,last_name', 'service:id,name'])
            ->orderBy('starts_at')
            ->chunk(500, function ($chunk) use (&$rows): void {
                foreach ($chunk as $visit) {
                    /** @var Appointment $visit */
                    $rows[] = [
                        $visit->starts_at->timezone('Europe/Warsaw')->format('Y-m-d H:i'),
                        $visit->salon->name,
                        $visit->stylist->name,
                        $visit->client->fullName(),
                        $visit->service->name,
                        $visit->status->label(),
                        $visit->status === AppointmentStatus::Completed ? number_format($visit->price_grosz / 100, 2, ',', '') : '',
                    ];
                }
            });

        $path = sprintf('exports/%d/wizyty-%s-%s-%d.csv', $export->tenant_id, $period->from->format('Ymd'), $period->to->format('Ymd'), $export->id);
        Storage::disk('local')->put($path, CsvDocument::render(
            ['Termin', 'Salon', 'Stylistka', 'Klient', 'Usługa', 'Status', 'Przychód (zł)'],
            $rows,
        ));

        $export->update(['status' => 'ready', 'path' => $path, 'row_count' => count($rows), 'finished_at' => now()]);
        $user->notify(new ReportReadyNotification($export));
    }

    public function failed(Throwable $e): void
    {
        ReportExport::query()->whereKey($this->exportId)->update(['status' => 'failed', 'finished_at' => now()]);
    }
}
