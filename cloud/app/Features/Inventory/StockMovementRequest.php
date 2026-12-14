<?php

declare(strict_types=1);

namespace App\Features\Inventory;

use App\Http\Rules\ExistsInTenant;
use App\Models\Product;
use App\Models\Salon;
use App\Models\StockLevel;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

final class StockMovementRequest extends FormRequest
{
    /** Who records stock at all; the salon in the form is checked after validation. */
    public function authorize(): bool
    {
        return Gate::allows('viewAny', StockLevel::class);
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'kind' => ['required', Rule::enum(StockEntryKind::class)],
            'salon_id' => ['required', 'integer', new ExistsInTenant(Salon::class, 'Wybierz salon.')],
            'product_id' => ['required', 'integer', new ExistsInTenant(Product::class, 'Wybierz produkt.')],
            'quantity' => ['required', 'integer', $this->kind() === StockEntryKind::Count ? 'min:0' : 'min:1', 'max:1000000'],
            'to_salon_id' => ['required_if:kind,transfer', 'nullable', 'integer', 'different:salon_id', new ExistsInTenant(Salon::class, 'Wybierz salon docelowy.')],
            'note' => ['nullable', 'string', 'max:200'],
        ];
    }

    public function kind(): ?StockEntryKind
    {
        return StockEntryKind::tryFrom((string) $this->input('kind'));
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'quantity.min' => 'Ilość musi być większa od zera.',
            'quantity.required' => 'Podaj ilość.',
            'to_salon_id.required_if' => 'Wybierz salon docelowy.',
            'to_salon_id.different' => 'Salon docelowy musi być inny niż źródłowy.',
        ];
    }
}
