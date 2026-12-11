<?php

declare(strict_types=1);

namespace App\Features\Salons;

use App\Domain\Messaging\PhoneNumber;
use App\Domain\Scheduling\BookingRules;
use App\Models\Salon;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * A salon's name, address, phone and weekly opening hours. Hours sit on the 15-minute grid, because visits do.
 * Input: hours[1..7] = {closed: bool, open: "09:00", close: "20:00"}.
 */
final class SalonRequest extends FormRequest
{
    /** Plan limit and role first: an owner at her limit learns that before filling the form again. */
    public function authorize(): bool
    {
        $salon = $this->route('salon');

        return $salon instanceof Salon ? Gate::allows('update', $salon) : Gate::inspect('create', Salon::class)->authorize()->allowed();
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        $salon = $this->route('salon');

        return [
            'name' => ['required', 'string', 'max:80', Rule::unique('salons', 'name')->where('tenant_id', $this->user()?->tenant_id)->ignore($salon instanceof Salon ? $salon->id : null)],
            'street' => ['required', 'string', 'max:120'],
            'city' => ['required', 'string', 'max:60'],
            'phone' => ['required', 'string', 'max:20', function (string $attribute, mixed $value, Closure $fail): void {
                if (! is_string($value) || ! PhoneNumber::isValid($value)) {
                    $fail('Podaj polski numer telefonu, np. 22 600 10 20.');
                }
            }],
            'hours' => ['required', 'array:1,2,3,4,5,6,7', 'size:7'],
            'hours.*.closed' => ['required', 'boolean'],
            'hours.*.open' => ['exclude_if:hours.*.closed,true', 'required', 'date_format:H:i', $this->onGrid()],
            'hours.*.close' => ['exclude_if:hours.*.closed,true', 'required', 'date_format:H:i', $this->onGrid()],
        ];
    }

    /** @return array<int, callable(Validator): void> */
    public function after(): array
    {
        return [function ($validator): void {
            $open = 0;
            foreach ((array) $this->input('hours', []) as $day => $hours) {
                if (! is_array($hours) || ($hours['closed'] ?? false)) {
                    continue;
                }
                $open++;
                if (is_string($hours['open'] ?? null) && is_string($hours['close'] ?? null) && $hours['open'] >= $hours['close']) {
                    $validator->errors()->add("hours.{$day}.close", 'Zamknięcie musi być później niż otwarcie.');
                }
            }
            if ($open === 0) {
                $validator->errors()->add('hours', 'Salon musi być otwarty co najmniej jeden dzień w tygodniu.');
            }
        }];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'name.required' => 'Podaj nazwę salonu.',
            'name.unique' => 'Salon o tej nazwie już istnieje.',
            'street.required' => 'Podaj ulicę i numer.',
            'city.required' => 'Podaj miasto.',
            'phone.required' => 'Podaj telefon salonu.',
            'hours.*.open.required' => 'Podaj godzinę otwarcia.',
            'hours.*.close.required' => 'Podaj godzinę zamknięcia.',
            'hours.*.open.date_format' => 'Godzina w formacie GG:MM.',
            'hours.*.close.date_format' => 'Godzina w formacie GG:MM.',
        ];
    }

    /** @return array<int|string, array{0: string, 1: string}|null> the shape OpeningHours expects */
    public function openingHours(): array
    {
        $week = [];
        for ($day = 1; $day <= 7; $day++) {
            $hours = (array) $this->input("hours.{$day}", []);
            $week[$day] = ($hours['closed'] ?? false) ? null : [(string) $hours['open'], (string) $hours['close']];
        }

        return $week;
    }

    /** @return array{name: string, street: string, city: string, phone: string} */
    public function details(): array
    {
        return [
            'name' => $this->string('name')->trim()->toString(),
            'street' => $this->string('street')->trim()->toString(),
            'city' => $this->string('city')->trim()->toString(),
            'phone' => PhoneNumber::fromInput($this->string('phone')->toString())->display(),
        ];
    }

    private function onGrid(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if (is_string($value) && preg_match('/^\d{2}:(\d{2})$/', $value, $m) === 1 && ((int) $m[1]) % BookingRules::GRID_MINUTES !== 0) {
                $fail(sprintf('Godziny co %1$d minut (np. 9:00, 9:%1$02d).', BookingRules::GRID_MINUTES));
            }
        };
    }
}
