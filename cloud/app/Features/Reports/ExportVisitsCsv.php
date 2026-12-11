<?php

declare(strict_types=1);

namespace App\Features\Reports;

use App\Domain\Reporting\CsvDocument;
use App\Domain\Reporting\ExportStatus;
use App\Domain\Scheduling\AppointmentStatus;
use App\Http\Present;
use App\Models\Appointment;
use App\Models\ReportExport;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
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

    private const HEADER = ['Termin', 'Salon', 'Stylistka', 'Klient', 'Usługa', 'Status', 'Przychód (zł)'];

    public function handle(ReportQueries $queries): void
    {
        $export = ReportExport::query()->findOrFail($this->exportId);
        $user = User::query()->findOrFail($export->user_id);
        $period = new ReportPeriod($export->period_from->toImmutable(), $export->period_to->toImmutable());

        // Streamed: rows go to a temporary file one by one (lazy() reads 500 at a time), so memory stays flat
        // however long the period is; php://temp spills to disk above 2 MB.
        $file = fopen('php://temp', 'w+b');
        if ($file === false) {
            throw new RuntimeException('Cannot open a temporary file for the export.');
        }
        fwrite($file, CsvDocument::BOM.CsvDocument::line(self::HEADER));
        $rows = 0;
        $visits = $queries->visits($period, $user->visibleSalonIds($export->salon_id))
            ->with(['salon:id,name', 'stylist:id,name', 'client:id,first_name,last_name', 'service:id,name'])
            ->orderBy('starts_at')->orderBy('id')
            ->lazy(500);
        foreach ($visits as $visit) {
            /** @var Appointment $visit */
            fwrite($file, CsvDocument::line(self::row($visit)));
            $rows++;
        }
        rewind($file);

        $path = sprintf('exports/%d/wizyty-%s-%s-%d.csv', $export->tenant_id, $period->from->format('Ymd'), $period->to->format('Ymd'), $export->id);
        Storage::disk('local')->put($path, $file);
        fclose($file);

        $export->update(['status' => ExportStatus::Ready, 'path' => $path, 'row_count' => $rows, 'finished_at' => now()]);
        $user->notify(new ReportReadyNotification($export));
    }

    public function failed(Throwable $e): void
    {
        ReportExport::query()->whereKey($this->exportId)->update(['status' => ExportStatus::Failed, 'finished_at' => now()]);
    }

    /** @return list<string> */
    private static function row(Appointment $visit): array
    {
        return [
            Present::local($visit->starts_at)->format('Y-m-d H:i'),
            $visit->salon->name,
            $visit->stylist->name,
            $visit->client->fullName(),
            $visit->service->name,
            $visit->status->label(),
            $visit->status === AppointmentStatus::Completed ? number_format($visit->price_grosz / 100, 2, ',', '') : '',
        ];
    }
}
