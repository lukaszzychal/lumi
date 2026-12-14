<?php

namespace Database\Factories;

use App\Models\Service;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Service> */
class ServiceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'name' => fake()->unique()->randomElement(['Strzyżenie', 'Koloryzacja', 'Modelowanie', 'Balayage', 'Pielęgnacja', 'Upięcie']).' '.fake()->unique()->numberBetween(1, 9999),
            'category' => 'Włosy',
        ];
    }
}
