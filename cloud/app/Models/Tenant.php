<?php

declare(strict_types=1);

namespace App\Models;

use App\Domain\Billing\Plan;
use Database\Factories\TenantFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Laravel\Cashier\Billable;

/**
 * A salon chain: the customer of Lumi Cloud and the unit of data isolation.
 *
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property Plan $plan
 * @property bool $is_demo
 * @property Carbon|null $trial_ends_at
 * @property Carbon|null $created_at
 */
class Tenant extends Model
{
    use Billable;

    /** @use HasFactory<TenantFactory> */
    use HasFactory;

    protected $fillable = ['name', 'slug', 'plan', 'is_demo', 'trial_ends_at'];

    protected $attributes = ['plan' => 'start', 'is_demo' => false];

    protected function casts(): array
    {
        return [
            'plan' => Plan::class,
            'is_demo' => 'boolean',
            'trial_ends_at' => 'datetime',
        ];
    }

    /** @return HasMany<Salon, $this> */
    public function salons(): HasMany
    {
        return $this->hasMany(Salon::class);
    }

    /** @return HasMany<User, $this> */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /** @return HasMany<SmsMessage, $this> */
    public function smsMessages(): HasMany
    {
        return $this->hasMany(SmsMessage::class);
    }

    public function stripeName(): string
    {
        return $this->name;
    }
}
