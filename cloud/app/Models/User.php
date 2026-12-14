<?php

declare(strict_types=1);

namespace App\Models;

use App\Domain\Access\Role;
use App\Tenancy\CrossTenantWrite;
use App\Tenancy\TenantContext;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * A person who logs in: a member of one chain (with a role) or a platform admin (no chain).
 * Unlike other models, users are not hidden when no tenant is set, because login has to find them first;
 * inside a tenant context they are filtered like everything else.
 *
 * @property int $id
 * @property int|null $tenant_id
 * @property int|null $salon_id
 * @property Role|null $role
 * @property string $name
 * @property string $email
 * @property bool $is_platform_admin
 * @property bool $is_demo
 * @property bool $is_active
 * @property string|null $phone
 * @property-read Tenant|null $tenant
 * @property-read Salon|null $salon
 */
class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory;

    use Notifiable;

    protected $fillable = ['name', 'email', 'password', 'role', 'salon_id', 'phone'];

    protected $hidden = ['password', 'remember_token'];

    /** Defaults mirror the schema, so a freshly created model answers without a reload. */
    protected $attributes = ['is_platform_admin' => false, 'is_demo' => false, 'is_active' => true, 'phone' => null];

    protected static function booted(): void
    {
        static::addGlobalScope('tenant', function (Builder $builder): void {
            $tenantId = app(TenantContext::class)->id();
            if ($tenantId !== null) {
                $builder->where($builder->getModel()->qualifyColumn('tenant_id'), $tenantId);
            }
        });
        static::creating(function (User $user): void {
            $tenantId = app(TenantContext::class)->id();
            if ($tenantId === null) {
                return;
            }
            if ($user->tenant_id === null && ! $user->is_platform_admin) {
                $user->tenant_id = $tenantId;
            } elseif ($user->tenant_id !== $tenantId) {
                throw new CrossTenantWrite('Refused to create a user of another tenant.');
            }
        });
    }

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'role' => Role::class,
            'is_platform_admin' => 'boolean',
            'is_demo' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /** @return BelongsTo<Tenant, $this> */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /** @return BelongsTo<Salon, $this> */
    public function salon(): BelongsTo
    {
        return $this->belongsTo(Salon::class);
    }

    /**
     * Stylists who take visits in a salon right now (inactive people keep their history but leave the calendar).
     *
     * @return Builder<User>
     */
    public static function stylistsOf(int $salonId): Builder
    {
        return self::query()->where('salon_id', $salonId)->where('role', Role::Stylist)->where('is_active', true)->orderBy('name');
    }

    /** Owners see every salon of the chain; everybody else only their own. */
    public function canSeeSalon(int $salonId): bool
    {
        return $this->role?->isChainWide() === true || $this->salon_id === $salonId;
    }

    /**
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    public function limitToVisibleSalons(Builder $query, string $column = 'salon_id'): Builder
    {
        return $this->role?->isChainWide() === true ? $query : $query->where($column, $this->salon_id);
    }

    /**
     * Salon ids this person may report on, in name order; just the requested one if she may see it.
     *
     * @return list<int>
     */
    public function visibleSalonIds(?int $requested = null): array
    {
        $ids = $this->limitToVisibleSalons(Salon::query(), 'id')->orderBy('name')->pluck('id')->map(fn ($id) => (int) $id);

        return $requested !== null && $ids->contains($requested) ? [$requested] : $ids->values()->all();
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->is_platform_admin;
    }
}
