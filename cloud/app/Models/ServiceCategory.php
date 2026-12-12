<?php

declare(strict_types=1);

namespace App\Models;

use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A named group of catalogue services. Services point at it by name (composite foreign key with
 * ON UPDATE CASCADE), so a rename reaches every service and a category in use cannot be deleted.
 *
 * @property int $id
 * @property int $tenant_id
 * @property string $name
 */
class ServiceCategory extends Model
{
    use BelongsToTenant;

    protected $fillable = ['name'];

    /** @return HasMany<Service, $this> */
    public function services(): HasMany
    {
        // Services of the same chain only: the tenant scope on Service filters them.
        return $this->hasMany(Service::class, 'category', 'name');
    }
}
