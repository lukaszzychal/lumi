<?php

declare(strict_types=1);

namespace App\Models;

use App\Domain\Scheduling\AppointmentStatus;
use App\Domain\Scheduling\TimeRange;
use App\Tenancy\BelongsToTenant;
use Carbon\CarbonImmutable;
use Database\Factories\AppointmentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $tenant_id
 * @property int $salon_id
 * @property int $stylist_id
 * @property int $client_id
 * @property int $service_id
 * @property CarbonImmutable $starts_at
 * @property CarbonImmutable $ends_at
 * @property int $price_grosz
 * @property AppointmentStatus $status
 * @property string|null $notes
 * @property Carbon|null $reminder_claimed_at
 * @property Carbon $created_at
 * @property-read Salon $salon
 * @property-read User $stylist
 * @property-read Client $client
 * @property-read Service $service
 */
class Appointment extends Model
{
    use BelongsToTenant;

    /** @use HasFactory<AppointmentFactory> */
    use HasFactory;

    protected $attributes = ['status' => 'booked'];

    protected $fillable = ['salon_id', 'stylist_id', 'client_id', 'service_id', 'starts_at', 'ends_at', 'price_grosz', 'status', 'notes', 'created_by'];

    protected function casts(): array
    {
        return [
            'starts_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime',
            'reminder_claimed_at' => 'datetime',
            'status' => AppointmentStatus::class,
            'price_grosz' => 'integer',
        ];
    }

    public function timeRange(): TimeRange
    {
        return new TimeRange($this->starts_at->toDateTimeImmutable(), $this->ends_at->toDateTimeImmutable());
    }

    /** @return BelongsTo<Salon, $this> */
    public function salon(): BelongsTo
    {
        return $this->belongsTo(Salon::class);
    }

    /** @return BelongsTo<User, $this> */
    public function stylist(): BelongsTo
    {
        return $this->belongsTo(User::class, 'stylist_id');
    }

    /** @return BelongsTo<Client, $this> */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /** @return BelongsTo<Service, $this> */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }
}
