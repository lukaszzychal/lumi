<?php

declare(strict_types=1);

namespace App\Http\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Eloquent\Model;

/**
 * Like "exists", but through the model's tenant scope. Laravel's own exists rule queries the table directly
 * and would happily accept an id from another chain.
 */
final readonly class ExistsInTenant implements ValidationRule
{
    /** @param class-string<Model> $model */
    public function __construct(private string $model, private string $message = 'Nie znaleziono wybranej pozycji.') {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_numeric($value) || ! $this->model::query()->whereKey((int) $value)->exists()) {
            $fail($this->message);
        }
    }
}
