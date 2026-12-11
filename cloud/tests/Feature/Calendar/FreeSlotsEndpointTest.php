<?php

use App\Domain\Access\Role;
use App\Models\Appointment;
use App\Models\SalonService;
use App\Models\Service;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Tests\Support\DemoChain;

beforeEach(function () {
    Mail::fake();
    $this->chain = DemoChain::create();
    $this->day = now()->addDays(2)->format('Y-m-d');
});

function slotTimes($response): array
{
    return array_column($response->json('slots'), 'time');
}

it('lists only free quarter-hour starts for the chosen stylist', function () {
    $c = $this->chain;
    $this->actingAs($c->reception)->post('/wizyty', bookingPayload($c, $this->day, '10:00'))->assertSessionHasNoErrors();

    $response = $this->actingAs($c->reception)->getJson("/wizyty/wolne-terminy?usluga={$c->offer->id}&data={$this->day}&stylistka={$c->stylist->id}");

    $response->assertOk();
    $times = slotTimes($response);
    expect($times)->toContain('09:00', '11:00')
        ->not->toContain('09:15', '10:00', '10:45')
        ->and(collect($times)->every(fn ($t) => ((int) substr($t, 3)) % 15 === 0))->toBeTrue();
});

it('offers a time while any stylist is free and books whoever is free when none is chosen', function () {
    $c = $this->chain;
    $second = User::factory()->inSalon($c->salon, Role::Stylist)->create(['tenant_id' => $c->tenant->id, 'name' => 'Zofia Zawada']);
    $this->actingAs($c->reception)->post('/wizyty', bookingPayload($c, $this->day, '10:00'))->assertSessionHasNoErrors();

    $slots = $this->actingAs($c->reception)->getJson("/wizyty/wolne-terminy?usluga={$c->offer->id}&data={$this->day}")->json('slots');
    $ten = collect($slots)->firstWhere('time', '10:00');
    expect(array_column($ten['stylists'], 'id'))->toBe([$second->id]);

    $this->actingAs($c->reception)->post('/wizyty', bookingPayload($c, $this->day, '10:00', ['stylist_id' => null]))->assertSessionHasNoErrors();
    expect(Appointment::query()->withoutGlobalScopes()->latest('id')->first()->stylist_id)->toBe($second->id);

    $this->actingAs($c->reception)->post('/wizyty', bookingPayload($c, $this->day, '10:00', ['stylist_id' => null]))
        ->assertSessionHasErrors(['time' => 'O tej godzinie nikt nie jest już wolny. Wybierz inną godzinę.']);
});

it('says when the day is past or the salon is closed, with no slots', function () {
    $c = $this->chain;
    $past = $this->actingAs($c->reception)->getJson("/wizyty/wolne-terminy?usluga={$c->offer->id}&data=".now()->subDay()->format('Y-m-d'));
    $past->assertOk()->assertJson(['past' => true, 'slots' => []]);

    $sunday = now()->next('Sunday')->format('Y-m-d');
    $closedOffer = SalonService::query()->withoutGlobalScopes()->where('salon_id', $c->otherSalon->id)->first();
    $closed = $this->actingAs($c->owner)->getJson("/wizyty/wolne-terminy?usluga={$closedOffer->id}&data={$sunday}");
    $closed->assertOk()->assertJson(['closed' => true, 'slots' => []]);
});

it('does not offer times that already passed today', function () {
    $this->travelTo(now()->startOfWeek()->addDays(2)->setTime(14, 5));
    $c = $this->chain;

    $times = slotTimes($this->actingAs($c->reception)->getJson("/wizyty/wolne-terminy?usluga={$c->offer->id}&data=".now()->format('Y-m-d')));

    expect($times[0] ?? null)->toBe('14:15');
});

it('treats the moved visit\'s own time as free', function () {
    $c = $this->chain;
    $this->actingAs($c->reception)->post('/wizyty', bookingPayload($c, $this->day, '10:00'));
    $visit = Appointment::query()->withoutGlobalScopes()->sole();

    $times = slotTimes($this->actingAs($c->reception)->getJson("/wizyty/wolne-terminy?wizyta={$visit->id}&data={$this->day}&stylistka={$c->stylist->id}"));

    expect($times)->toContain('10:00', '10:30');
});

it('rejects booking or moving to a past day with a date message', function () {
    $c = $this->chain;
    $yesterday = now()->subDay()->format('Y-m-d');

    $this->actingAs($c->reception)->post('/wizyty', bookingPayload($c, $yesterday, '10:00'))
        ->assertSessionHasErrors(['date' => 'Wybierz dzisiejszy albo późniejszy dzień.']);
});

it('is closed to stylists, other salons and other chains', function () {
    $c = $this->chain;
    $other = DemoChain::create();
    $url = fn ($offer) => "/wizyty/wolne-terminy?usluga={$offer->id}&data={$this->day}";
    $otherSalonOffer = SalonService::query()->withoutGlobalScopes()->where('salon_id', $c->otherSalon->id)->first();

    $this->actingAs($c->stylist)->getJson($url($c->offer))->assertForbidden();
    $this->actingAs($c->reception)->getJson($url($otherSalonOffer))->assertForbidden();
    $this->actingAs($c->reception)->getJson($url($other->offer))->assertNotFound();
});

it('hides archived services and inactive stylists from booking', function () {
    $c = $this->chain;
    Service::query()->withoutGlobalScopes()->whereKey($c->offer->service_id)->update(['archived_at' => now()]);

    $this->actingAs($c->reception)->post('/wizyty', bookingPayload($c, $this->day, '10:00'))
        ->assertSessionHasErrors('time');
    $this->actingAs($c->reception)->get('/wizyty/nowa')->assertInertia(fn ($page) => $page->where('offers', []));

    Service::query()->withoutGlobalScopes()->whereKey($c->offer->service_id)->update(['archived_at' => null]);
    User::query()->withoutGlobalScopes()->whereKey($c->stylist->id)->update(['is_active' => false]);
    $this->actingAs($c->reception)->getJson("/wizyty/wolne-terminy?usluga={$c->offer->id}&data={$this->day}")->assertJson(['slots' => []]);
});
