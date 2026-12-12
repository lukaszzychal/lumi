<?php

declare(strict_types=1);

namespace App\Features\Services;

use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Models\ServiceCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Owner: the chain's service categories. A rename reaches every service (ON UPDATE CASCADE); only an empty one can go. */
final class CategoryController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('manageCatalogue', Service::class);
        $category = ServiceCategory::create(['name' => $this->validName($request, null)]);

        return back()->with('success', 'Dodano kategorię: '.$category->name.'.');
    }

    public function update(Request $request, ServiceCategory $category): RedirectResponse
    {
        Gate::authorize('manageCatalogue', Service::class);
        $category->update(['name' => $this->validName($request, $category)]);

        return back()->with('success', 'Zmieniono nazwę kategorii na „'.$category->name.'”.');
    }

    public function destroy(ServiceCategory $category): RedirectResponse
    {
        Gate::authorize('manageCatalogue', Service::class);
        if ($category->services()->exists()) {
            throw ValidationException::withMessages(['category' => 'W kategorii „'.$category->name.'” są usługi; przenieś je, żeby ją usunąć.']);
        }
        $category->delete();

        return back()->with('success', 'Usunięto kategorię: '.$category->name.'.');
    }

    private function validName(Request $request, ?ServiceCategory $category): string
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:40', Rule::unique('service_categories', 'name')->where('tenant_id', $request->user()?->tenant_id)->ignore($category?->id)],
        ], ['name.required' => 'Podaj nazwę kategorii.', 'name.unique' => 'Taka kategoria już jest.']);

        return trim((string) $data['name']);
    }
}
