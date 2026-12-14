<?php

declare(strict_types=1);

namespace App\Features\Services;

use App\Http\Rules\ExistsInTenant;
use App\Models\Salon;
use App\Models\SalonService;
use App\Models\Service;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/** Adding a service to a salon: a catalogue entry (service_id) or a new one (name + category). */
final class AddServiceRequest extends FormRequest
{
    /** Who may add services at all; the salon in the form is checked after validation. */
    public function authorize(): bool
    {
        return Gate::allows('viewAny', SalonService::class);
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'salon_id' => ['required', 'integer', new ExistsInTenant(Salon::class, 'Wybierz salon.')],
            'service_id' => ['nullable', 'integer', new ExistsInTenant(Service::class, 'Wybierz usługę.')],
            'name' => ['required_without:service_id', 'nullable', 'string', 'max:80', Rule::unique('services', 'name')->where('tenant_id', $this->user()?->tenant_id)],
            'category' => ['required_without:service_id', 'nullable', 'string', 'max:40'],
            'price_zl' => ServiceRules::price(),
            'minutes' => ServiceRules::minutes(),
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ServiceRules::messages();
    }

    public function salonId(): int
    {
        return $this->integer('salon_id');
    }

    public function serviceId(): ?int
    {
        return $this->integer('service_id') ?: null;
    }

    public function priceGrosze(): int
    {
        return ServiceRules::grosze($this->input('price_zl'));
    }
}
