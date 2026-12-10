<?php

declare(strict_types=1);

namespace App\Models;

use App\Domain\Inventory\MovementType;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One line of the append-only stock ledger. A database trigger refuses UPDATE and DELETE.
 *
 * @property int $id
 * @property int $tenant_id
 * @property int $salon_id
 * @property int $product_id
 * @property MovementType $type
 * @property int $quantity_change
 * @property int $balance_after
 * @property int $unit_cost_grosz
 * @property string|null $transfer_id
 * @property int|null $appointment_id
 * @property int|null $user_id
 * @property string|null $note
 * @property Carbon $created_at
 * @property-read Product $product
 * @property-read Salon $salon
 * @property-read User|null $user
 */
class StockMovement extends Model
{
    use BelongsToTenant;

    public const UPDATED_AT = null;

    protected $fillable = ['salon_id', 'product_id', 'type', 'quantity_change', 'balance_after', 'unit_cost_grosz', 'transfer_id', 'appointment_id', 'user_id', 'note'];

    protected function casts(): array
    {
        return ['type' => MovementType::class, 'quantity_change' => 'integer', 'balance_after' => 'integer'];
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

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
