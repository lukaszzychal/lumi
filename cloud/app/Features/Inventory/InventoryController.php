<?php

declare(strict_types=1);

namespace App\Features\Inventory;

use App\Domain\Inventory\InsufficientStock;
use App\Domain\Shared\Money;
use App\Http\Controllers\Controller;
use App\Http\Present;
use App\Models\Product;
use App\Models\Salon;
use App\Models\StockLevel;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

final class InventoryController extends Controller
{
    public function __construct(private readonly Stockroom $stockroom) {}

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', StockLevel::class);
        /** @var User $user */
        $user = $request->user();
        $salons = $user->limitToVisibleSalons(Salon::query(), 'id')->orderBy('name')->get(['id', 'name']);
        $requested = $request->integer('salon');
        $salon = $salons->firstWhere('id', $requested) ?? $salons->firstWhere('id', $user->salon_id) ?? $salons->first();
        abort_if($salon === null, 404);

        $levels = StockLevel::query()->where('salon_id', $salon->id)->get()->keyBy('product_id');
        $products = Product::query()->orderBy('brand')->orderBy('name')->get();

        return Inertia::render('Inventory/Index', [
            'salon' => ['id' => $salon->id, 'name' => $salon->name],
            'salons' => $salons,
            'allSalons' => Salon::query()->orderBy('name')->get(['id', 'name']),
            'kinds' => StockEntryKind::options(),
            'items' => $products->map(function (Product $p) use ($levels): array {
                /** @var StockLevel|null $level */
                $level = $levels[$p->id] ?? null;
                $quantity = $level->quantity ?? 0;

                return [
                    'productId' => $p->id,
                    'name' => $p->name,
                    'brand' => $p->brand,
                    'sku' => $p->sku,
                    'unit' => $p->unit,
                    'quantity' => $quantity,
                    'threshold' => $level->low_stock_threshold ?? 0,
                    'isLow' => $level?->isLow() ?? false,
                    'value' => Money::format($quantity * $p->unit_cost_grosz),
                    'forSale' => $p->retail_price_grosz !== null,
                ];
            })->values(),
            'canRecord' => Gate::allows('record', [StockLevel::class, $salon->id]),
        ]);
    }

    public function history(Request $request, Product $product): Response
    {
        Gate::authorize('viewAny', StockLevel::class);
        /** @var User $user */
        $user = $request->user();
        $movements = $user->limitToVisibleSalons(StockMovement::query())
            ->with(['salon:id,name', 'user:id,name'])
            ->where('product_id', $product->id)
            ->orderByDesc('id')
            ->limit(100)
            ->get();

        return Inertia::render('Inventory/History', [
            'product' => ['id' => $product->id, 'name' => $product->name, 'brand' => $product->brand, 'unit' => $product->unit],
            'movements' => $movements->map(fn (StockMovement $m) => [
                'id' => $m->id,
                'at' => Present::dateTime($m->created_at),
                'salon' => $m->salon->name,
                'type' => $m->type->label(),
                'change' => $m->quantity_change,
                'balance' => $m->balance_after,
                'who' => $m->user?->name,
                'note' => $m->note,
            ]),
        ]);
    }

    public function store(StockMovementRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $salonId = $request->integer('salon_id');
        Gate::authorize('record', [StockLevel::class, $salonId]);
        $product = Product::query()->findOrFail($request->integer('product_id'));
        $quantity = $request->integer('quantity');
        $note = $request->input('note');

        try {
            match ($request->kind()) {
                StockEntryKind::Delivery => $this->stockroom->deliver($salonId, $product, $quantity, $user, $note),
                StockEntryKind::Sale => $this->stockroom->sell($salonId, $product, $quantity, $user, $note),
                StockEntryKind::Count => $this->stockroom->count($salonId, $product, $quantity, $user, $note),
                StockEntryKind::Transfer => $this->stockroom->transfer($salonId, $request->integer('to_salon_id'), $product, $quantity, $user, $note),
                null => throw new \LogicException('StockMovementRequest validates the kind.'),
            };
        } catch (InsufficientStock $e) {
            throw ValidationException::withMessages(['quantity' => $e->getMessage()]);
        }

        return back()->with('success', 'Zapisano ruch magazynowy: '.$product->name.'.');
    }

    public function threshold(Request $request): RedirectResponse
    {
        Gate::authorize('viewAny', StockLevel::class);
        $data = $request->validate([
            'salon_id' => ['required', 'integer'],
            'product_id' => ['required', 'integer'],
            'threshold' => ['required', 'integer', 'min:0', 'max:1000000'],
        ]);
        Gate::authorize('record', [StockLevel::class, (int) $data['salon_id']]);
        $salon = Salon::query()->findOrFail($data['salon_id']);
        $product = Product::query()->findOrFail($data['product_id']);
        StockLevel::query()->firstOrCreate(['salon_id' => $salon->id, 'product_id' => $product->id])
            ->forceFill(['low_stock_threshold' => $data['threshold']])->save();

        return back()->with('success', 'Próg niskiego stanu zapisany.');
    }
}
