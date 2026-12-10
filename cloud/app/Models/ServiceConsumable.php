<?php

declare(strict_types=1);

namespace App\Models;

use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $service_id
 * @property int $product_id
 * @property int $quantity
 * @property-read Product $product
 */
class ServiceConsumable extends Model
{
    use BelongsToTenant;

    public $timestamps = false;

    protected $fillable = ['service_id', 'product_id', 'quantity'];

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
