<?php

namespace Database\Factories;

use App\Domain\Billing\Plan;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Tenant> */
class TenantFactory extends Factory
{
    public function definition(): array
    {
        $name = 'Salon '.fake()->unique()->lastName();

        return [
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(4)),
            'plan' => Plan::Chain,
            'is_demo' => false,
        ];
    }

    public function plan(Plan $plan): static
    {
        return $this->state(['plan' => $plan]);
    }
}
