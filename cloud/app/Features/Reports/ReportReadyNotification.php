<?php

declare(strict_types=1);

namespace App\Features\Reports;

use App\Models\ReportExport;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

final class ReportReadyNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly ReportExport $export) {}

    /** @return list<string> */
    public function via(User $notifiable): array
    {
        return ['database', 'mail'];
    }

    /** @return array<string, mixed> */
    public function toArray(User $notifiable): array
    {
        return [
            'kind' => 'report_ready',
            'text' => sprintf('Eksport wizyt %s–%s jest gotowy (%d wierszy).', $this->export->period_from->format('d.m.Y'), $this->export->period_to->format('d.m.Y'), $this->export->row_count),
            'url' => '/raporty/eksporty',
        ];
    }

    public function toMail(User $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Eksport wizyt jest gotowy')
            ->markdown('mail.report-ready', ['export' => $this->export, 'name' => $notifiable->name, 'url' => url('/raporty/eksporty')]);
    }
}
