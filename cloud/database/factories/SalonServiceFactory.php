<?php

namespace Database\Factories;

use App\Models\Salon;
use App\Models\SalonService;
use App\Models\Service;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<SalonService> */
class SalonServiceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'price_grosz' => 15000,
            'duration_minutes' => 60,
            'is_active' => true,
        ];
    }

    public function offering(Salon $salon, ?Service $service = null): static
    {
        return $this->state(function () use ($salon, $service) {
            $service ??= Service::factory()->create(['tenant_id' => $salon->tenant_id]);

            return ['tenant_id' => $salon->tenant_id, 'salon_id' => $salon->id, 'service_id' => $service->id];
        });
    }
}
