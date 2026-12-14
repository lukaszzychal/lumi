<?php

namespace Database\Factories;

use App\Domain\Access\Role;
use App\Models\Salon;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<User> */
class UserFactory extends Factory
{
    protected static ?string $password = null;

    public function definition(): array
    {
        return [
            'name' => fake()->firstNameFemale().' '.fake()->lastName(),
            'email' => fake()->unique()->safeEmail(),
            'password' => static::$password ??= 'password',
        ];
    }

    public function inSalon(Salon $salon, Role $role): static
    {
        return $this->state(fn () => ['tenant_id' => $salon->tenant_id, 'salon_id' => $salon->id, 'role' => $role]);
    }

    public function ownerOf(Tenant $tenant): static
    {
        return $this->state(fn () => ['tenant_id' => $tenant->id, 'salon_id' => null, 'role' => Role::Owner]);
    }

    public function platformAdmin(): static
    {
        return $this->state(fn () => ['tenant_id' => null, 'salon_id' => null, 'role' => null, 'is_platform_admin' => true]);
    }
}
