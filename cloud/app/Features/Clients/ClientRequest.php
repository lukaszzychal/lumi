<?php

declare(strict_types=1);

namespace App\Features\Clients;

use App\Domain\Messaging\PhoneNumber;
use App\Http\Rules\ExistsInTenant;
use App\Models\Client;
use App\Models\Salon;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

final class ClientRequest extends FormRequest
{
    /** The client on the route, or adding one at all; the salon picked in the form is checked after validation. */
    public function authorize(): bool
    {
        $client = $this->route('client');

        return $client instanceof Client ? Gate::allows('update', $client) : Gate::allows('create', Client::class);
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'salon_id' => ['required', 'integer', new ExistsInTenant(Salon::class, 'Wybierz salon.')],
            'first_name' => ['required', 'string', 'max:60'],
            'last_name' => ['required', 'string', 'max:80'],
            'phone' => ['nullable', 'string', 'max:20', function (string $attribute, mixed $value, Closure $fail): void {
                if (is_string($value) && $value !== '' && ! PhoneNumber::isValid($value)) {
                    $fail('Podaj polski numer komórkowy (9 cyfr).');
                }
            }],
            'email' => ['nullable', 'email', 'max:190'],
            'sms_consent' => ['boolean'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'first_name.required' => 'Podaj imię.',
            'last_name.required' => 'Podaj nazwisko.',
            'email.email' => 'To nie wygląda na adres e-mail.',
        ];
    }

    /** @return array<string, mixed> */
    public function clientData(): array
    {
        $data = $this->validated();
        $data['phone'] = ($data['phone'] ?? '') !== '' ? PhoneNumber::fromInput($data['phone'])->e164 : null;
        $data['sms_consent'] = (bool) ($data['sms_consent'] ?? false) && $data['phone'] !== null;

        return $data;
    }
}
