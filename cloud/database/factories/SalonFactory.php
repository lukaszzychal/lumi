<?php

namespace Database\Factories;

use App\Models\Salon;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Salon> */
class SalonFactory extends Factory
{
    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'name' => 'Salon '.fake()->unique()->city(),
            'street' => fake()->streetAddress(),
            'city' => 'Warszawa',
            'phone' => '+4822'.fake()->numerify('#######'),
            'opening_hours' => self::standardHours(),
        ];
    }

    /** @return array<int, array{0: string, 1: string}|null> */
    public static function standardHours(): array
    {
        return [
            1 => ['09:00', '20:00'], 2 => ['09:00', '20:00'], 3 => ['09:00', '20:00'],
            4 => ['09:00', '20:00'], 5 => ['09:00', '20:00'], 6 => ['09:00', '16:00'], 7 => null,
        ];
    }

    /** Open every day, so tests do not depend on the weekday they run on. */
    public function openDaily(): static
    {
        return $this->state(['opening_hours' => array_fill(1, 7, ['08:00', '21:00'])]);
    }
}
