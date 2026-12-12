<?php

declare(strict_types=1);

namespace App\Models;

use App\Domain\Messaging\PhoneNumber;
use App\Domain\Scheduling\OpeningHours;
use App\Tenancy\BelongsToTenant;
use Carbon\CarbonImmutable;
use Database\Factories\SalonFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $tenant_id
 * @property string $name
 * @property string $street
 * @property string $city
 * @property string $phone
 * @property array<int, array{0: string, 1: string}|null> $opening_hours
 * @property CarbonImmutable|null $closed_at
 * @property bool $is_demo
 */
class Salon extends Model
{
    use BelongsToTenant;

    /** @use HasFactory<SalonFactory> */
    use HasFactory;

    protected $fillable = ['name', 'street', 'city', 'phone', 'opening_hours'];

    protected $attributes = ['closed_at' => null, 'is_demo' => false];

    protected function casts(): array
    {
        return ['opening_hours' => 'array', 'closed_at' => 'immutable_datetime', 'is_demo' => 'boolean'];
    }

    public function isClosed(): bool
    {
        return $this->closed_at !== null;
    }

    /**
     * Salons that still work: closed ones keep their history but leave calendars, forms and plan counts.
     *
     * @param  Builder<Salon>  $query
     */
    #[Scope]
    protected function open(Builder $query): void
    {
        $query->whereNull('closed_at');
    }

    public function phoneNumber(): PhoneNumber
    {
        return PhoneNumber::fromInput($this->phone);
    }

    public function openingHours(): OpeningHours
    {
        return new OpeningHours($this->opening_hours);
    }

    /** @return HasMany<User, $this> */
    public function staff(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /** @return HasMany<SalonService, $this> */
    public function salonServices(): HasMany
    {
        return $this->hasMany(SalonService::class);
    }
}
