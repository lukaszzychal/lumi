<?php

declare(strict_types=1);

namespace App\Features\Calendar;

use App\Http\Rules\ExistsInTenant;
use App\Models\Client;
use App\Models\SalonService;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

final class StoreAppointmentRequest extends FormRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'salon_service_id' => ['required', 'integer', new ExistsInTenant(SalonService::class, 'Wybierz usługę.')],
            'stylist_id' => ['required', 'integer', new ExistsInTenant(User::class, 'Wybierz stylistkę.')],
            'client_id' => ['required', 'integer', new ExistsInTenant(Client::class, 'Wybierz klientkę lub klienta.')],
            'date' => ['required', 'date_format:Y-m-d'],
            'time' => ['required', 'date_format:H:i'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'date.required' => 'Wybierz dzień.',
            'time.required' => 'Wybierz godzinę.',
            'time.date_format' => 'Godzina w formacie GG:MM.',
        ];
    }
}
