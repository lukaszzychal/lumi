<?php

declare(strict_types=1);

namespace App\Features\Inventory;

use App\Domain\Shared\Money;
use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** A product of the chain's catalogue: name, brand, code, category, unit and prices. */
final class ProductRequest extends FormRequest
{
    public const UNITS = ['ml', 'g', 'szt'];

    public function authorize(): bool
    {
        $product = $this->route('product');

        return $product instanceof Product ? Gate::allows('update', $product) : Gate::allows('create', Product::class);
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        $product = $this->route('product');

        return [
            'name' => ['required', 'string', 'max:120'],
            'brand' => ['required', 'string', 'max:60'],
            'sku' => ['required', 'string', 'max:40', Rule::unique('products', 'sku')->where('tenant_id', $this->user()?->tenant_id)->ignore($product instanceof Product ? $product->id : null)],
            'category' => ['required', 'string', 'max:40'],
            'unit' => ['required', Rule::in(self::UNITS)],
            'unit_cost_zl' => ['required', 'numeric', 'min:0', 'max:10000'],
            'retail_price_zl' => ['nullable', 'numeric', 'min:0', 'max:10000'],
            'thresholds' => ['array'],
            'thresholds.*' => ['integer', 'min:0', 'max:1000000'],
        ];
    }

    /** @return array<int, callable(Validator): void> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $product = $this->route('product');
            // Past movements are counted in the old unit; switching it would rewrite their meaning.
            if ($product instanceof Product && $this->input('unit') !== $product->unit && $product->hasHistory()) {
                $validator->errors()->add('unit', 'Produkt ma już historię ruchów w jednostce „'.$product->unit.'”, więc jednostki nie da się zmienić.');
            }
        }];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'name.required' => 'Podaj nazwę produktu.',
            'brand.required' => 'Podaj markę.',
            'sku.required' => 'Podaj kod produktu.',
            'sku.unique' => 'Produkt z tym kodem już jest w katalogu.',
            'category.required' => 'Wybierz albo wpisz kategorię.',
            'unit.in' => 'Wybierz jednostkę.',
            'unit_cost_zl.required' => 'Podaj cenę zakupu.',
            'unit_cost_zl.min' => 'Cena nie może być ujemna.',
            'retail_price_zl.min' => 'Cena nie może być ujemna.',
            'thresholds.*.min' => 'Próg nie może być ujemny.',
        ];
    }

    /** @return array{name: string, brand: string, sku: string, category: string, unit: string, unit_cost_grosz: int, retail_price_grosz: int|null} */
    public function product(): array
    {
        $retail = $this->input('retail_price_zl');

        return [
            'name' => $this->string('name')->trim()->toString(),
            'brand' => $this->string('brand')->trim()->toString(),
            'sku' => $this->string('sku')->trim()->upper()->toString(),
            'category' => $this->string('category')->trim()->toString(),
            'unit' => $this->string('unit')->toString(),
            'unit_cost_grosz' => Money::groszeFromZloty($this->string('unit_cost_zl')->toString()),
            'retail_price_grosz' => $retail === null || $retail === '' ? null : Money::groszeFromZloty((string) $retail),
        ];
    }

    /** @return array<int, int> salon id => threshold */
    public function thresholds(): array
    {
        return array_map('intval', (array) $this->input('thresholds', []));
    }
}
