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
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/** Adding or editing a person in the team. Which role in which salon is a TeamRoster rule, checked after validation. */
final class TeamMemberRequest extends FormRequest
{
    /** Before validation: otherwise anyone could probe which e-mails have an account. */
    public function authorize(): bool
    {
        $member = $this->route('member');

        return $member instanceof User
            ? Gate::allows('update', $member)
            : Gate::inspect('create', User::class)->authorize()->allowed();
    }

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
            // Neutral on purpose: e-mails are unique across chains, so the message must not confirm an account elsewhere.
            'email.unique' => 'Nie można użyć tego adresu e-mail.',
            'salon_id.required' => 'Wybierz salon.',
        ];
    }

    public function member(): TeamMemberData
    {
        return new TeamMemberData(
            name: $this->string('name')->trim()->toString(),
            email: mb_strtolower($this->string('email')->trim()->toString()),
            phone: $this->phone(),
            role: $this->role(),
            salonId: $this->salonId(),
            active: $this->has('is_active') ? $this->boolean('is_active') : null,
        );
    }

    private function role(): Role
    {
        return Role::from($this->string('role')->toString());
    }

    private function salonId(): ?int
    {
        return $this->role() === Role::Owner ? null : $this->integer('salon_id');
    }

    private function phone(): ?string
    {
        $raw = trim($this->string('phone')->toString());

        return $raw === '' ? null : PhoneNumber::fromInput($raw)->e164;
    }
}
