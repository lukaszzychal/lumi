<?php

namespace Database\Factories;

use App\Domain\Scheduling\AppointmentStatus;
use App\Models\Appointment;
use App\Models\Client;
use App\Models\SalonService;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Appointment> */
class AppointmentFactory extends Factory
{
    public function definition(): array
    {
        return ['status' => AppointmentStatus::Booked];
    }

    public function visit(SalonService $offer, User $stylist, Client $client, CarbonImmutable $start): static
    {
        return $this->state(fn () => [
            'tenant_id' => $offer->tenant_id,
            'salon_id' => $offer->salon_id,
            'service_id' => $offer->service_id,
            'stylist_id' => $stylist->id,
            'client_id' => $client->id,
            'starts_at' => $start,
            'ends_at' => $start->addMinutes($offer->duration_minutes),
            'price_grosz' => $offer->price_grosz,
        ]);
    }
}
