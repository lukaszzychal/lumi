<?php

declare(strict_types=1);

namespace App\Features\Services;

use App\Models\SalonService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/** A salon's price, duration and "can be booked" for one service. */
final class OfferRequest extends FormRequest
{
    public function authorize(): bool
    {
        $offer = $this->route('offer');

        return $offer instanceof SalonService && Gate::allows('update', $offer);
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'price_zl' => ServiceRules::price(),
            'minutes' => ServiceRules::minutes(),
            'active' => ['boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ServiceRules::messages();
    }
}
