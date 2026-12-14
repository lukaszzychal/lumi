<?php

namespace Database\Factories;

use App\Models\Client;
use App\Models\Salon;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Client> */
class ClientFactory extends Factory
{
    public function definition(): array
    {
        return [
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'phone' => '+486'.fake()->numerify('########'),
            'email' => fake()->unique()->safeEmail(),
            'sms_consent' => true,
        ];
    }

    public function of(Salon $salon): static
    {
        return $this->state(fn () => ['tenant_id' => $salon->tenant_id, 'salon_id' => $salon->id]);
    }
}
