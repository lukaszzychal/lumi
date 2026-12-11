<?php

declare(strict_types=1);

namespace App\Models;

use App\Domain\Messaging\PhoneNumber;
use App\Domain\Scheduling\OpeningHours;
use App\Tenancy\BelongsToTenant;
use Database\Factories\SalonFactory;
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
 */
class Salon extends Model
{
    use BelongsToTenant;

    /** @use HasFactory<SalonFactory> */
    use HasFactory;

    protected $fillable = ['name', 'street', 'city', 'phone', 'opening_hours'];

    protected function casts(): array
    {
        return ['opening_hours' => 'array'];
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
