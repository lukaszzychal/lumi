<?php

declare(strict_types=1);

namespace App\Features\Team;

use App\Domain\Access\Role;
use App\Domain\Messaging\PhoneNumber;
use App\Http\Rules\ExistsInTenant;
use App\Models\Salon;
use App\Models\User;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Adding or editing a person in the team. Who may assign which role is decided by TeamPolicy in the controller. */
final class TeamMemberRequest extends FormRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        $member = $this->route('member');

        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')->ignore($member instanceof User ? $member->id : null)],
            'phone' => ['nullable', 'string', 'max:20', function (string $attribute, mixed $value, Closure $fail): void {
                if (is_string($value) && $value !== '' && ! PhoneNumber::isValid($value)) {
                    $fail('Podaj polski numer telefonu, np. 600 100 200.');
                }
            }],
            'role' => ['required', Rule::enum(Role::class)],
            // Owners work for the whole chain; everybody else belongs to one salon.
            'salon_id' => [Rule::requiredIf(fn () => $this->input('role') !== Role::Owner->value), 'nullable', 'integer', new ExistsInTenant(Salon::class, 'Wybierz salon.')],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'name.required' => 'Podaj imię i nazwisko.',
            'email.required' => 'Podaj e-mail.',
            'email.email' => 'Podaj poprawny e-mail.',
            'email.unique' => 'Ten e-mail ma już konto.',
            'salon_id.required' => 'Wybierz salon.',
        ];
    }

    public function role(): Role
    {
        return Role::from($this->string('role')->toString());
    }

    public function salonId(): ?int
    {
        return $this->role() === Role::Owner ? null : $this->integer('salon_id');
    }

    public function phone(): ?string
    {
        $raw = trim($this->string('phone')->toString());

        return $raw === '' ? null : PhoneNumber::fromInput($raw)->e164;
    }
}
