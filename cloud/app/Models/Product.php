<?php

declare(strict_types=1);

namespace App\Models;

use App\Tenancy\BelongsToTenant;
use Carbon\CarbonImmutable;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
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
 * @property string $category
 * @property CarbonImmutable|null $archived_at
 */
class Product extends Model
{
    use BelongsToTenant;

    /** @use HasFactory<ProductFactory> */
    use HasFactory;

    protected $fillable = ['name', 'brand', 'sku', 'category', 'unit', 'unit_cost_grosz', 'retail_price_grosz'];

    protected $attributes = ['archived_at' => null];

    protected function casts(): array
    {
        return ['unit_cost_grosz' => 'integer', 'retail_price_grosz' => 'integer', 'archived_at' => 'immutable_datetime'];
    }

    public function isArchived(): bool
    {
        return $this->archived_at !== null;
    }

    /** Stock history or a service recipe points at it, so it can be archived but not deleted. */
    public function hasHistory(): bool
    {
        return StockMovement::query()->where('product_id', $this->id)->exists()
            || ServiceConsumable::query()->where('product_id', $this->id)->exists();
    }

    /** @return list<int> ids of products that hasHistory(), in two queries for a whole list */
    public static function idsWithHistory(): array
    {
        return StockMovement::query()->distinct()->pluck('product_id')
            ->merge(ServiceConsumable::query()->distinct()->pluck('product_id'))
            ->map(fn ($id) => (int) $id)->unique()->values()->all();
    }

    /** @param Builder<Product> $query */
    #[Scope]
    protected function current(Builder $query): void
    {
        $query->whereNull('archived_at');
    }

    /** @return HasMany<StockLevel, $this> */
    public function stockLevels(): HasMany
    {
        return $this->hasMany(StockLevel::class);
    }
}
