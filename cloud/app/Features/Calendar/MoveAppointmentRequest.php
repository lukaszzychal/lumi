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
            'date' => ['required', 'date_format:Y-m-d'],
            'time' => ['required', 'date_format:H:i'],
        ];
    }
}
