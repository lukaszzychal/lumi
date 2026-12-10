<?php

declare(strict_types=1);

namespace App\Models;

use App\Tenancy\BelongsToTenant;
use Database\Factories\SalonServiceFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A service as offered in one salon, with that salon's price and duration.
 *
 * @property int $id
 * @property int $tenant_id
 * @property int $salon_id
 * @property int $service_id
 * @property int $price_grosz
 * @property int $duration_minutes
 * @property bool $is_active
 * @property-read Service $service
 * @property-read Salon $salon
 */
class SalonService extends Model
{
    use BelongsToTenant;

    /** @use HasFactory<SalonServiceFactory> */
    use HasFactory;

    protected $fillable = ['salon_id', 'service_id', 'price_grosz', 'duration_minutes', 'is_active'];

    protected $attributes = ['is_active' => true];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'price_grosz' => 'integer', 'duration_minutes' => 'integer'];
    }

    /** @return BelongsTo<Service, $this> */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    /** @return BelongsTo<Salon, $this> */
    public function salon(): BelongsTo
    {
        return $this->belongsTo(Salon::class);
    }
}
