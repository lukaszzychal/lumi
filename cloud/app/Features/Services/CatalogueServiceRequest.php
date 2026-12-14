<?php

declare(strict_types=1);

namespace App\Features\Services;

use App\Models\Service;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/** Owner only: a catalogue entry's name, category and archive state, for the whole chain. */
final class CatalogueServiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('manageCatalogue', Service::class);
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        $service = $this->route('service');

        return [
            'name' => ['required', 'string', 'max:80', Rule::unique('services', 'name')->where('tenant_id', $this->user()?->tenant_id)->ignore($service instanceof Service ? $service->id : null)],
            'category' => ['required', 'string', 'max:40'],
            'archived' => ['required', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ServiceRules::messages();
    }
}
