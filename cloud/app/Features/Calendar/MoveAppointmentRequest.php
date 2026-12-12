<?php

declare(strict_types=1);

namespace App\Features\Calendar;

use App\Http\Rules\ExistsInTenant;
use App\Models\Appointment;
use App\Models\SalonService;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

final class MoveAppointmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $appointment = $this->route('appointment');

        return $appointment instanceof Appointment && Gate::allows('move', $appointment);
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'salon_service_id' => ['nullable', 'integer', new ExistsInTenant(SalonService::class, 'Wybierz usługę.')],
            'stylist_id' => ['required', 'integer', new ExistsInTenant(User::class, 'Wybierz stylistkę.')],
            'notes' => ['nullable', 'string', 'max:1000'],
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'time' => ['required', 'date_format:H:i'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'date.required' => 'Wybierz dzień.',
            'date.after_or_equal' => 'Wybierz dzisiejszy albo późniejszy dzień.',
            'time.required' => 'Wybierz godzinę z listy wolnych terminów.',
            'time.date_format' => 'Wybierz godzinę z listy wolnych terminów.',
        ];
    }

    /** The chosen start in the salon's time zone; date and time are validated formats by now. */
    public function start(): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('Y-m-d H:i', $this->string('date').' '.$this->string('time'));
    }
}
