<?php

declare(strict_types=1);

namespace App\Models;

use App\Tenancy\BelongsToTenant;
use Carbon\CarbonImmutable;
use Database\Factories\ServiceFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

/**
 * @property int $id
 * @property int $tenant_id
 * @property string $name
 * @property string $category
 * @property CarbonImmutable|null $archived_at
 */
class Service extends Model
{
    use BelongsToTenant;

    /** @use HasFactory<ServiceFactory> */
    use HasFactory;

    protected $fillable = ['name', 'category'];

    protected $attributes = ['archived_at' => null];

    protected static function booted(): void
    {
        // services.category references service_categories by name: a new name ("+ Nowa kategoria") creates the row.
        $ensureCategory = static function (Service $service): void {
            if ($service->isDirty('category')) {
                DB::table('service_categories')->insertOrIgnore(['tenant_id' => $service->tenant_id, 'name' => $service->category, 'created_at' => now(), 'updated_at' => now()]);
            }
        };
        static::creating($ensureCategory);
        static::updating($ensureCategory);
    }

    protected function casts(): array
    {
        return ['archived_at' => 'immutable_datetime'];
    }

    public function isArchived(): bool
    {
        return $this->archived_at !== null;
    }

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
