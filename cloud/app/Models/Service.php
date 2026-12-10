<?php

declare(strict_types=1);

namespace App\Models;

use App\Tenancy\BelongsToTenant;
use Database\Factories\ServiceFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $tenant_id
 * @property string $name
 * @property string $category
 */
class Service extends Model
{
    use BelongsToTenant;

    /** @use HasFactory<ServiceFactory> */
    use HasFactory;

    protected $fillable = ['name', 'category'];

    /** @return HasMany<SalonService, $this> */
    public function salonServices(): HasMany
    {
        return $this->hasMany(SalonService::class);
    }

    /** @return HasMany<ServiceConsumable, $this> */
    public function consumables(): HasMany
    {
        return $this->hasMany(ServiceConsumable::class);
    }
}
