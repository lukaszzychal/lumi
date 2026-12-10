<?php

declare(strict_types=1);

namespace App\Features\Auth;

use Illuminate\Foundation\Http\FormRequest;

final class LoginRequest extends FormRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:190'],
            'password' => ['required', 'string', 'max:200'],
            'remember' => ['nullable', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'email.required' => 'Podaj e-mail.',
            'email.email' => 'To nie wygląda na adres e-mail.',
            'password.required' => 'Podaj hasło.',
        ];
    }
}
