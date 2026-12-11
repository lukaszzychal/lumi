<?php

use App\Domain\Billing\Plan;
use App\Models\Salon;
use Tests\Support\DemoChain;

beforeEach(function () {
    $this->chain = DemoChain::create();
});

function salonPayload(array $override = []): array
{
    $hours = [];
    foreach (range(1, 7) as $d) {
        $hours[$d] = ['closed' => $d === 7, 'open' => '09:00', 'close' => $d === 6 ? '15:00' : '19:00'];
    }

    return array_replace_recursive(['name' => 'Lumi Wola', 'street' => 'ul. Wolska 10', 'city' => 'Warszawa', 'phone' => '22 600 10 20', 'hours' => $hours], $override);
}

it('lets the owner add a salon with opening hours', function () {
    $c = $this->chain;

    $this->actingAs($c->owner)->post('/salony', salonPayload())->assertSessionHasNoErrors();

    $salon = Salon::query()->withoutGlobalScopes()->where('name', 'Lumi Wola')->sole();
    expect($salon->tenant_id)->toBe($c->tenant->id)
        ->and($salon->phone)->toBe('+48226001020')
        ->and($salon->openingHours()->toArray()[1])->toBe(['09:00', '19:00'])
        ->and($salon->openingHours()->toArray()[7])->toBeNull();
});

it('edits name, address and hours; a manager only her own salon', function () {
    $c = $this->chain;

    $this->actingAs($c->manager)->put("/salony/{$c->salon->id}", salonPayload(['name' => 'Lumi Mokotów Nowy', 'hours' => [1 => ['open' => '10:00', 'close' => '18:00']]]))->assertSessionHasNoErrors();
    $this->actingAs($c->manager)->put("/salony/{$c->otherSalon->id}", salonPayload(['name' => 'X']))->assertForbidden();
    $this->actingAs($c->manager)->post('/salony', salonPayload(['name' => 'Y']))->assertForbidden();

    expect($c->salon->fresh())->name->toBe('Lumi Mokotów Nowy')
        ->and($c->salon->fresh()->openingHours()->toArray()[1])->toBe(['10:00', '18:00']);
});

it('rejects hours off the grid, reversed or a week with no open day', function () {
    $c = $this->chain;
    $allClosed = [];
    foreach (range(1, 7) as $d) {
        $allClosed[$d] = ['closed' => true];
    }

    $this->actingAs($c->owner)->put("/salony/{$c->salon->id}", salonPayload(['hours' => [1 => ['open' => '09:10'], 2 => ['open' => '18:00', 'close' => '10:00']]]))
        ->assertSessionHasErrors(['hours.1.open' => 'Godziny co 15 minut (np. 9:00, 9:15).', 'hours.2.close' => 'Zamknięcie musi być później niż otwarcie.']);
    $this->actingAs($c->owner)->put("/salony/{$c->salon->id}", array_merge(salonPayload(), ['hours' => $allClosed]))
        ->assertSessionHasErrors(['hours' => 'Salon musi być otwarty co najmniej jeden dzień w tygodniu.']);
    $this->actingAs($c->owner)->put("/salony/{$c->salon->id}", salonPayload(['phone' => '123']))->assertSessionHasErrors('phone');
});

it('explains the plan limit for salons', function () {
    $c = DemoChain::create(Plan::Salon); // Salon plan: 2 salons, the chain has 2

    $this->actingAs($c->owner)->post('/salony', salonPayload())->assertForbidden();
    $this->actingAs($c->owner)->get('/salony')->assertInertia(fn ($page) => $page->where('canCreate', false)
        ->where('limitMessage', 'Plan Salon pozwala na liczbę salonów: 2, i ten limit jest już wykorzystany. Aby dodać kolejny salon, zmień plan w zakładce Abonament.'));
});
