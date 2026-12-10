<?php

declare(strict_types=1);

namespace App\Features\Inventory;

use App\Domain\Inventory\InsufficientStock;
use App\Domain\Inventory\MovementType;
use App\Domain\Inventory\StockLedger;
use App\Models\Appointment;
use App\Models\Product;
use App\Models\StockLevel;
use App\Models\StockMovement;
use App\Models\User;
use App\Tenancy\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Writes the stock ledger. Every change locks the salon's stock level row (SELECT ... FOR UPDATE), applies the
 * domain rule to the real balance and appends one ledger line, all in one transaction. Parallel sales of the last
 * bottle therefore serialise on the lock: one wins, the other gets InsufficientStock.
 */
final class Stockroom
{
    public function __construct(private readonly LowStockAlerts $alerts) {}

    public function deliver(int $salonId, Product $product, int $quantity, User $actor, ?string $note = null): StockMovement
    {
        return $this->record($salonId, $product, MovementType::Delivery, $quantity, $actor, $note);
    }

    public function sell(int $salonId, Product $product, int $quantity, User $actor, ?string $note = null): StockMovement
    {
        return $this->record($salonId, $product, MovementType::Sale, $quantity, $actor, $note);
    }

    public function count(int $salonId, Product $product, int $countedQuantity, User $actor, ?string $note = null): StockMovement
    {
        return $this->record($salonId, $product, MovementType::Correction, $countedQuantity, $actor, $note);
    }

    /**
     * Product used up by a completed visit. The visit already happened, so a short shelf does not block it:
     * usage takes what is recorded and the gap shows up as low stock and at the next stock-take.
     */
    public function useForVisit(Appointment $appointment, int $productId, int $quantity, User $actor): ?StockMovement
    {
        $product = Product::query()->findOrFail($productId);

        return DB::transaction(function () use ($appointment, $product, $quantity, $actor): ?StockMovement {
            $level = $this->lockLevel($appointment->salon_id, $product->id);
            $taken = min($quantity, $level->quantity);
            if ($taken === 0) {
                return null;
            }

            return $this->append($level, $product, MovementType::Usage, $taken, $actor, $taken < $quantity ? 'Na stanie było mniej niż norma zużycia.' : null, appointmentId: $appointment->id);
        });
    }

    /** @return array{0: StockMovement, 1: StockMovement} out and in lines sharing one transfer id */
    public function transfer(int $fromSalonId, int $toSalonId, Product $product, int $quantity, User $actor, ?string $note = null): array
    {
        if ($fromSalonId === $toSalonId) {
            throw new \InvalidArgumentException('Przesunięcie wymaga dwóch różnych salonów.');
        }

        return DB::transaction(function () use ($fromSalonId, $toSalonId, $product, $quantity, $actor, $note): array {
            // Lock both rows in a fixed order (by salon id) so two opposite transfers cannot deadlock.
            $ids = [$fromSalonId, $toSalonId];
            sort($ids);
            $levels = [];
            foreach ($ids as $salonId) {
                $levels[$salonId] = $this->lockLevel($salonId, $product->id);
            }
            $transferId = (string) Str::uuid();
            $out = $this->append($levels[$fromSalonId], $product, MovementType::TransferOut, $quantity, $actor, $note, $transferId);
            $in = $this->append($levels[$toSalonId], $product, MovementType::TransferIn, $quantity, $actor, $note, $transferId);

            return [$out, $in];
        });
    }

    private function record(int $salonId, Product $product, MovementType $type, int $quantity, User $actor, ?string $note): StockMovement
    {
        return DB::transaction(function () use ($salonId, $product, $type, $quantity, $actor, $note): StockMovement {
            $level = $this->lockLevel($salonId, $product->id);

            return $this->append($level, $product, $type, $quantity, $actor, $note);
        });
    }

    private function lockLevel(int $salonId, int $productId): StockLevel
    {
        // Create the row on first use without racing another first use, then lock it.
        DB::table('stock_levels')->insertOrIgnore([
            'tenant_id' => app(TenantContext::class)->requireId(),
            'salon_id' => $salonId,
            'product_id' => $productId,
            'quantity' => 0,
            'low_stock_threshold' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return StockLevel::query()
            ->where('salon_id', $salonId)
            ->where('product_id', $productId)
            ->lockForUpdate()
            ->firstOrFail();
    }

    /** @throws InsufficientStock */
    private function append(StockLevel $level, Product $product, MovementType $type, int $quantity, User $actor, ?string $note, ?string $transferId = null, ?int $appointmentId = null): StockMovement
    {
        $before = $level->quantity;
        $change = StockLedger::change($type, $before, $quantity);
        $after = $before + $change;

        $level->quantity = $after;
        $level->save();

        $movement = StockMovement::create([
            'salon_id' => $level->salon_id,
            'product_id' => $product->id,
            'type' => $type,
            'quantity_change' => $change,
            'balance_after' => $after,
            'unit_cost_grosz' => $product->unit_cost_grosz,
            'transfer_id' => $transferId,
            'appointment_id' => $appointmentId,
            'user_id' => $actor->id,
            'note' => $note,
        ]);

        if (StockLedger::crossedLowStock($before, $after, $level->low_stock_threshold)) {
            $this->alerts->afterCommit($level);
        }

        return $movement;
    }
}
