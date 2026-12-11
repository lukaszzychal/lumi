<?php

use App\Domain\Scheduling\AppointmentStatus;
use App\Features\Calendar\AppointmentBookedMail;
use App\Models\Appointment;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Mail;
use Tests\Support\DemoChain;

beforeEach(function () {
    Mail::fake();
    $this->chain = DemoChain::create();
    $this->day = now()->addDays(2)->format('Y-m-d');
});

function bookingPayload(DemoChain $c, string $date, string $time, array $override = []): array
{
    return array_merge([
        'salon_service_id' => $c->offer->id,
        'stylist_id' => $c->stylist->id,
        'client_id' => $c->client->id,
        'date' => $date,
        'time' => $time,
    ], $override);
}

it('books a visit from reception and e-mails the client', function () {
    $response = $this->actingAs($this->chain->reception)->post('/wizyty', bookingPayload($this->chain, $this->day, '10:00'));

    $response->assertRedirect()->assertSessionHasNoErrors();
    $visit = Appointment::query()->withoutGlobalScopes()->sole();
    expect($visit->status)->toBe(AppointmentStatus::Booked)
        ->and($visit->ends_at->diffInMinutes($visit->starts_at, true))->toEqual(60)
        ->and($visit->price_grosz)->toBe(15000);
    Mail::assertQueued(AppointmentBookedMail::class);
});

it('refuses an overlapping visit for the same stylist with a clear message', function () {
    $this->actingAs($this->chain->reception)->post('/wizyty', bookingPayload($this->chain, $this->day, '10:00'));

    $response = $this->actingAs($this->chain->reception)->post('/wizyty', bookingPayload($this->chain, $this->day, '10:30'));

    $response->assertSessionHasErrors(['time' => 'Ta stylistka ma już wizytę w tym czasie. Wybierz inną godzinę lub osobę.']);
    expect(Appointment::query()->withoutGlobalScopes()->count())->toBe(1);
});

it('allows back-to-back visits and frees the slot after a cancellation', function () {
    $this->actingAs($this->chain->reception)->post('/wizyty', bookingPayload($this->chain, $this->day, '10:00'));
    $this->actingAs($this->chain->reception)->post('/wizyty', bookingPayload($this->chain, $this->day, '11:00'))->assertSessionHasNoErrors();
    $first = Appointment::query()->withoutGlobalScopes()->orderBy('starts_at')->first();

    $this->actingAs($this->chain->reception)->post("/wizyty/{$first->id}/wynik", ['status' => 'cancelled'])->assertSessionHasNoErrors();
    $this->actingAs($this->chain->reception)->post('/wizyty', bookingPayload($this->chain, $this->day, '10:00'))->assertSessionHasNoErrors();

    expect(Appointment::query()->withoutGlobalScopes()->where('status', 'booked')->count())->toBe(2);
});

it('rejects visits outside the grid, in the past, or with a stylist from another salon', function (array $override, string $time, string $day) {
    $date = $day === 'past' ? now()->subDay()->format('Y-m-d') : $this->day;
    $payload = bookingPayload($this->chain, $date, $time, $override === ['other'] ? ['stylist_id' => $this->chain->otherStylist->id] : $override);

    $this->actingAs($this->chain->reception)->post('/wizyty', $payload)->assertSessionHasErrors($day === 'past' ? 'date' : 'time');
    expect(Appointment::query()->withoutGlobalScopes()->count())->toBe(0);
})->with([
    'off grid' => [[], '10:10', 'future'],
    'past' => [[], '10:00', 'past'],
    'stylist of another salon' => [['other'], '10:00', 'future'],
]);

it('lets the database stop a double booking even without the application check', function () {
    inTenant($this->chain->tenant);
    $start = now()->addDays(3)->setTime(12, 0)->toImmutable();
    Appointment::factory()->visit($this->chain->offer, $this->chain->stylist, $this->chain->client, $start)->create();

    Appointment::factory()->visit($this->chain->offer, $this->chain->stylist, $this->chain->client, $start->addMinutes(15))->create();
})->throws(QueryException::class, 'appointments_no_double_booking');

it('moves a visit and refuses to move it onto another one', function () {
    inTenant($this->chain->tenant);
    $start = now()->addDays(2)->setTime(10, 0)->toImmutable();
    $a = Appointment::factory()->visit($this->chain->offer, $this->chain->stylist, $this->chain->client, $start)->create();
    $b = Appointment::factory()->visit($this->chain->offer, $this->chain->stylist, $this->chain->client, $start->addHours(2))->create();

    $this->actingAs($this->chain->reception)
        ->put("/wizyty/{$a->id}/termin", ['stylist_id' => $this->chain->stylist->id, 'date' => $start->format('Y-m-d'), 'time' => '15:00'])
        ->assertSessionHasNoErrors();
    $this->actingAs($this->chain->reception)
        ->put("/wizyty/{$a->id}/termin", ['stylist_id' => $this->chain->stylist->id, 'date' => $start->format('Y-m-d'), 'time' => '12:30'])
        ->assertSessionHasErrors('time');

    expect($a->fresh()->starts_at->timezone(config('app.timezone'))->format('H:i'))->toBe('15:00')
        ->and($b->fresh()->starts_at->timezone(config('app.timezone'))->format('H:i'))->toBe('12:00');
});

it('closes a visit only once', function () {
    inTenant($this->chain->tenant);
    $visit = Appointment::factory()->visit($this->chain->offer, $this->chain->stylist, $this->chain->client, now()->addHour()->startOfHour()->toImmutable())->create();

    $this->actingAs($this->chain->stylist)->post("/wizyty/{$visit->id}/wynik", ['status' => 'completed'])->assertSessionHas('success');
    $this->actingAs($this->chain->stylist)->post("/wizyty/{$visit->id}/wynik", ['status' => 'no_show'])->assertSessionHas('error');

    expect($visit->fresh()->status)->toBe(AppointmentStatus::Completed);
});
