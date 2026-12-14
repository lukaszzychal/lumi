<?php

use App\Features\Auth\DemoPersona;
use App\Models\Appointment;
use App\Models\Salon;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\DatabaseSeeder;
use Inertia\Testing\AssertableInertia;
use Tests\Support\DemoChain;

it('points an empty day to the stylist next day with visits', function () {
    $chain = DemoChain::create();
    $next = CarbonImmutable::today()->addDays(3)->setTime(10, 0);
    Appointment::factory()->visit($chain->offer, $chain->stylist, $chain->client, $next)->create();

    $this->actingAs($chain->stylist)->get('/moj-dzien')
        ->assertInertia(fn (AssertableInertia $page) => $page->where('visits', [])->where('nextVisitDay', $next->format('Y-m-d')));
    $this->actingAs($chain->stylist)->get('/moj-dzien?data='.$next->format('Y-m-d'))
        ->assertInertia(fn (AssertableInertia $page) => $page->has('visits', 1)->where('nextVisitDay', null));
});

it('gives the demo stylist visits on every open day of the demo window', function () {
    $this->seed(DatabaseSeeder::class);
    $stylist = User::withoutGlobalScopes()->where('email', DemoPersona::Stylist->email())->firstOrFail();
    $salon = Salon::withoutGlobalScopes()->findOrFail($stylist->salon_id);
    $days = Appointment::withoutGlobalScopes()->where('stylist_id', $stylist->id)
        ->pluck('starts_at')->map(fn ($at) => CarbonImmutable::parse($at)->format('Y-m-d'))->unique();

    for ($day = CarbonImmutable::today()->subWeeks(2); $day <= CarbonImmutable::today()->addWeeks(2); $day = $day->addDay()) {
        if ($salon->openingHours()->forDay($day->toDateTimeImmutable()) !== null) {
            expect($days)->toContain($day->format('Y-m-d'));
        }
    }
});
