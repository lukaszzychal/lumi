<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Product> */
class ProductFactory extends Factory
{
    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'name' => 'Szampon '.fake()->unique()->word(),
            'brand' => 'Lumi Pro',
            'sku' => fake()->unique()->bothify('LP-####'),
            'unit' => 'ml',
            'unit_cost_grosz' => 6,
            'retail_price_grosz' => null,
        ];
    }
}
