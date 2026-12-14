<?php

declare(strict_types=1);

namespace App\Features\Inventory;

use App\Domain\Shared\Money;
use App\Http\Controllers\Controller;
use App\Http\Removal;
use App\Models\Product;
use App\Models\Salon;
use App\Models\StockLevel;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The chain's product catalogue. A product with stock history (or used by a service) is archived, never
 * deleted, so past movements keep their meaning; an unused one is deleted.
 */
final class ProductController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Product::class);
        /** @var User $user */
        $user = $request->user();
        $salons = $user->limitToVisibleSalons(Salon::query()->open(), 'id')->orderBy('name')->get(['id', 'name']);
        $products = Product::query()->orderByRaw('archived_at IS NOT NULL')->orderBy('category')->orderBy('name')->get();
        $levels = StockLevel::query()->whereIn('salon_id', $salons->pluck('id'))->get()->groupBy('product_id');
        $withHistory = Product::idsWithHistory();

        return Inertia::render('Inventory/Products', [
            'products' => $products->map(fn (Product $p) => $this->row($p, $levels->get($p->id, collect()), $salons, in_array($p->id, $withHistory, true)))->values(),
            'salons' => $salons,
            'categories' => $products->pluck('category')->unique()->sort()->values(),
            'units' => ProductRequest::UNITS,
            'canCreate' => Gate::allows('create', Product::class),
        ]);
    }

    public function store(ProductRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $product = DB::transaction(function () use ($request, $user): Product {
            $product = Product::create($request->product());
            $this->saveThresholds($user, $product, $request->thresholds());

            return $product;
        });

        return back()->with('success', 'Dodano produkt: '.$product->name.'.');
    }

    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        DB::transaction(function () use ($request, $user, $product): void {
            $product->update($request->product());
            $this->saveThresholds($user, $product, $request->thresholds());
        });

        return back()->with('success', 'Zapisano produkt: '.$product->name.'.');
    }

    /** Managers: only the low-stock thresholds of their own salon. */
    public function thresholds(Request $request, Product $product): RedirectResponse
    {
        Gate::authorize('setThresholds', $product);
        $data = $request->validate(['thresholds' => ['required', 'array'], 'thresholds.*' => ['integer', 'min:0', 'max:1000000']], ['thresholds.*.min' => 'Próg nie może być ujemny.']);
        /** @var User $user */
        $user = $request->user();
        $this->saveThresholds($user, $product, array_map('intval', $data['thresholds']));

        return back()->with('success', 'Zapisano progi: '.$product->name.'.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        Gate::authorize('delete', $product);
        if ($product->hasHistory()) {
            $product->forceFill(['archived_at' => now()])->save();

            return back()->with('success', 'Produkt „'.$product->name.'” ma historię ruchów, więc trafił do archiwum: znika z magazynu, historia zostaje.');
        }
        DB::transaction(function () use ($product): void {
            StockLevel::query()->where('product_id', $product->id)->delete();
            $product->delete();
        });

        return back()->with('success', 'Usunięto produkt: '.$product->name.'.');
    }

    public function restore(Product $product): RedirectResponse
    {
        Gate::authorize('update', $product);
        $product->forceFill(['archived_at' => null])->save();

        return back()->with('success', 'Produkt „'.$product->name.'” wrócił do magazynu.');
    }

    /** @param array<int, int> $thresholds salon id => threshold; salons she may not see are ignored. */
    private function saveThresholds(User $user, Product $product, array $thresholds): void
    {
        foreach ($thresholds as $salonId => $threshold) {
            if (! Gate::forUser($user)->allows('record', [StockLevel::class, (int) $salonId])) {
                continue;
            }
            StockLevel::query()->firstOrCreate(['salon_id' => (int) $salonId, 'product_id' => $product->id])
                ->forceFill(['low_stock_threshold' => $threshold])->save();
        }
    }

    /**
     * @param  Collection<int, StockLevel>  $levels
     * @param  Collection<int, Salon>  $salons
     * @return array<string, mixed>
     */
    private function row(Product $p, Collection $levels, Collection $salons, bool $hasHistory): array
    {
        $byId = $levels->keyBy('salon_id');
        $removal = $hasHistory
            ? Removal::instead("/magazyn/produkty/{$p->id}", 'Do archiwum', "Przenieść „{$p->name}” do archiwum? Zniknie z magazynu i formularzy, historia ruchów zostaje.", 'Ma historię ruchów: trafi do archiwum, nie zostanie usunięty.')
            : Removal::delete("/magazyn/produkty/{$p->id}", "produkt „{$p->name}”");

        return [
            'id' => $p->id,
            'name' => $p->name,
            'brand' => $p->brand,
            'sku' => $p->sku,
            'category' => $p->category,
            'unit' => $p->unit,
            'unitCostZl' => $p->unit_cost_grosz / 100,
            'unitCost' => Money::format($p->unit_cost_grosz),
            'retailPriceZl' => $p->retail_price_grosz === null ? null : $p->retail_price_grosz / 100,
            'retailPrice' => $p->retail_price_grosz === null ? null : Money::format($p->retail_price_grosz),
            'archived' => $p->isArchived(),
            'thresholds' => $salons->mapWithKeys(fn (Salon $s) => [$s->id => $byId->get($s->id)->low_stock_threshold ?? 0]),
            'canEdit' => Gate::allows('update', $p),
            'canSetThresholds' => Gate::allows('setThresholds', $p),
            'removal' => Gate::allows('delete', $p) && ! $p->isArchived() ? $removal->toArray() : null,
        ];
    }
}
