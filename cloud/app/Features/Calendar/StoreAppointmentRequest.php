<?php

declare(strict_types=1);

namespace App\Features\Calendar;

use App\Http\Rules\ExistsInTenant;
use App\Models\Appointment;
use App\Models\Client;
use App\Models\SalonService;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

final class StoreAppointmentRequest extends FormRequest
{
    /** Who may book at all; the salon of the chosen service is checked after validation (it comes from the input). */
    public function authorize(): bool
    {
        return Gate::allows('useCalendar', Appointment::class);
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'salon_service_id' => ['required', 'integer', new ExistsInTenant(SalonService::class, 'Wybierz usługę.')],
            // Empty stylist = "any free stylist": the controller picks one who is free at that time.
            'stylist_id' => ['nullable', 'integer', new ExistsInTenant(User::class, 'Wybierz stylistkę.')],
            'client_id' => ['required', 'integer', new ExistsInTenant(Client::class, 'Wybierz klientkę lub klienta.')],
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'time' => ['required', 'date_format:H:i'],
            'notes' => ['nullable', 'string', 'max:500'],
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
