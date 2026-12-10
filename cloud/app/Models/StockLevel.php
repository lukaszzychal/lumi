<?php

declare(strict_types=1);

namespace App\Models;

use App\Domain\Inventory\StockLedger;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $tenant_id
 * @property int $salon_id
 * @property int $product_id
 * @property int $quantity
 * @property int $low_stock_threshold
 * @property-read Product $product
 * @property-read Salon $salon
 */
class StockLevel extends Model
{
    use BelongsToTenant;

    protected $fillable = ['salon_id', 'product_id', 'low_stock_threshold'];

    protected $attributes = ['quantity' => 0, 'low_stock_threshold' => 0];

    protected function casts(): array
    {
        return ['quantity' => 'integer', 'low_stock_threshold' => 'integer'];
    }

    public function isLow(): bool
    {
        return StockLedger::isLow($this->quantity, $this->low_stock_threshold);
    }

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /** @return BelongsTo<Salon, $this> */
    public function salon(): BelongsTo
    {
        return $this->belongsTo(Salon::class);
    }
}
