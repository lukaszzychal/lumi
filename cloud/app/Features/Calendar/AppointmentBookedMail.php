<?php

declare(strict_types=1);

namespace App\Features\Calendar;

use App\Models\Appointment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

final class AppointmentBookedMail extends Mailable implements ShouldQueue
{
    use Queueable;
    use SerializesModels;

    public function __construct(public readonly Appointment $visit) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Potwierdzenie wizyty: '.$this->visit->salon->name);
    }

    public function content(): Content
    {
        $this->visit->loadMissing(['client', 'salon', 'service', 'stylist']);

        return new Content(markdown: 'mail.appointment-booked', with: ['visit' => $this->visit]);
    }
}
