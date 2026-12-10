<?php

declare(strict_types=1);

namespace App\Models;

use App\Tenancy\BelongsToTenant;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $tenant_id
 * @property string $name
 * @property string $brand
 * @property string $sku
 * @property string $unit
 * @property int $unit_cost_grosz
 * @property int|null $retail_price_grosz
 */
class Product extends Model
{
    use BelongsToTenant;

    /** @use HasFactory<ProductFactory> */
    use HasFactory;

    protected $fillable = ['name', 'brand', 'sku', 'unit', 'unit_cost_grosz', 'retail_price_grosz'];

    protected function casts(): array
    {
        return ['unit_cost_grosz' => 'integer', 'retail_price_grosz' => 'integer'];
    }

    /** @return HasMany<StockLevel, $this> */
    public function stockLevels(): HasMany
    {
        return $this->hasMany(StockLevel::class);
    }
}
