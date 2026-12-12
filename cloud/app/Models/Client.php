<?php

declare(strict_types=1);

namespace App\Models;

use App\Domain\Messaging\PhoneNumber;
use App\Tenancy\BelongsToTenant;
use Carbon\CarbonImmutable;
use Database\Factories\ClientFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $tenant_id
 * @property int $salon_id
 * @property string $first_name
 * @property string $last_name
 * @property string|null $phone
 * @property string|null $email
 * @property bool $sms_consent
 * @property string|null $notes
 * @property CarbonImmutable|null $anonymised_at
 * @property-read Salon $salon
 */
class Client extends Model
{
    use BelongsToTenant;

    /** @use HasFactory<ClientFactory> */
    use HasFactory;

    protected $fillable = ['salon_id', 'first_name', 'last_name', 'phone', 'email', 'sms_consent', 'notes'];

    protected $attributes = ['sms_consent' => false];

    protected function casts(): array
    {
        return ['sms_consent' => 'boolean', 'anonymised_at' => 'immutable_datetime'];
    }

    public function isAnonymised(): bool
    {
        return $this->anonymised_at !== null;
    }

    public function fullName(): string
    {
        return $this->first_name.' '.$this->last_name;
    }

    public function phoneNumber(): ?PhoneNumber
    {
        return $this->phone === null ? null : PhoneNumber::fromInput($this->phone);
    }

    /** @return BelongsTo<Salon, $this> */
    public function salon(): BelongsTo
    {
        return $this->belongsTo(Salon::class);
    }

    /** @return HasMany<Appointment, $this> */
    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }
}
