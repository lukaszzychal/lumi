<?php

declare(strict_types=1);

namespace App\Features\Calendar;

use App\Http\Rules\ExistsInTenant;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

final class MoveAppointmentRequest extends FormRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'stylist_id' => ['required', 'integer', new ExistsInTenant(User::class, 'Wybierz stylistkę.')],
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
}
