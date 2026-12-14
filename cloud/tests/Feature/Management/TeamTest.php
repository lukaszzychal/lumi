<?php

use App\Domain\Access\Role;
use App\Domain\Billing\Plan;
use App\Models\User;
use Illuminate\Support\Str;
use Tests\Support\DemoChain;

beforeEach(function () {
    $this->chain = DemoChain::create();
});

function personPayload(User $p, array $override = []): array
{
    return array_merge(['name' => $p->name, 'email' => $p->email, 'phone' => '', 'role' => $p->role->value, 'salon_id' => $p->salon_id, 'is_active' => $p->is_active], $override);
}

it('lets the owner edit a person: name, phone, role and salon', function () {
    $c = $this->chain;

    $this->actingAs($c->owner)->put("/zespol/{$c->stylist->id}", personPayload($c->stylist, ['name' => 'Ewa Nowa', 'phone' => '601 234 567', 'role' => 'reception', 'salon_id' => $c->otherSalon->id]))
        ->assertSessionHasNoErrors();

    expect($c->stylist->fresh())->name->toBe('Ewa Nowa')->phone->toBe('+48601234567')
        ->role->toBe(Role::Reception)->salon_id->toBe($c->otherSalon->id);
});

it('lets a manager edit only stylists and reception of her salon, without promoting them', function () {
    $c = $this->chain;

    $this->actingAs($c->manager)->put("/zespol/{$c->stylist->id}", personPayload($c->stylist, ['name' => 'Inna']))->assertSessionHasNoErrors();
    $this->actingAs($c->manager)->put("/zespol/{$c->stylist->id}", personPayload($c->stylist, ['role' => 'manager']))->assertSessionHasErrors('role');
    $this->actingAs($c->manager)->put("/zespol/{$c->otherStylist->id}", personPayload($c->otherStylist))->assertForbidden();
    $this->actingAs($c->manager)->put("/zespol/{$c->owner->id}", personPayload($c->owner))->assertForbidden();
    $this->actingAs($c->reception)->put("/zespol/{$c->stylist->id}", personPayload($c->stylist))->assertForbidden();
});

it('keeps at least one active owner and does not let you switch yourself off', function () {
    $c = $this->chain;

    $this->actingAs($c->owner)->put("/zespol/{$c->owner->id}", personPayload($c->owner, ['role' => 'manager', 'salon_id' => $c->salon->id]))
        ->assertSessionHasErrors(['role' => 'W sieci musi zostać co najmniej jedna aktywna właścicielka.']);
    $this->actingAs($c->owner)->put("/zespol/{$c->owner->id}", personPayload($c->owner, ['is_active' => false]))
        ->assertSessionHasErrors('role');
    expect($c->owner->fresh()->role)->toBe(Role::Owner);
});

it('protects demo logins: e-mail, role, salon and active state stay', function () {
    $c = $this->chain;
    User::query()->withoutGlobalScopes()->whereKey($c->reception->id)->update(['is_demo' => true]);
    $demo = $c->reception->fresh();

    $this->actingAs($c->owner)->put("/zespol/{$demo->id}", personPayload($demo, ['email' => 'inny@example.com']))->assertSessionHasErrors('email');
    $this->actingAs($c->owner)->put("/zespol/{$demo->id}", personPayload($demo, ['is_active' => false]))->assertSessionHasErrors('email');
    $this->actingAs($c->owner)->put("/zespol/{$demo->id}", personPayload($demo, ['name' => 'Natalia K.']))->assertSessionHasNoErrors();
    expect($demo->fresh())->email->toBe($demo->email)->name->toBe('Natalia K.');
});

it('switches a person off: no login, no calendar column, no plan seat', function () {
    $c = $this->chain;
    $password = Str::random(24); // generated, so no password-like literal sits in the repo
    $c->stylist->forceFill(['password' => $password])->save();

    $this->actingAs($c->owner)->put("/zespol/{$c->stylist->id}", personPayload($c->stylist, ['is_active' => false]))->assertSessionHasNoErrors();
    $this->app['auth']->forgetGuards();

    $this->post('/logowanie', ['email' => $c->stylist->email, 'password' => $password])->assertSessionHasErrors('email');
    $this->actingAs($c->stylist->fresh())->get('/moj-dzien')->assertRedirect('/logowanie');
    $this->actingAs($c->reception)->get('/wizyty/nowa')->assertInertia(fn ($page) => $page->where('stylists', []));
});

it('adds a person within the plan limit and explains the limit when it is reached', function () {
    $c = DemoChain::create(Plan::Start); // Start: 4 accounts; the chain already has 6 users

    $this->actingAs($c->owner)->post('/zespol', ['name' => 'Nowa Osoba', 'email' => 'nowa@example.com', 'role' => 'stylist', 'salon_id' => $c->salon->id])
        ->assertForbidden();
    $this->actingAs($c->owner)->get('/zespol')->assertInertia(fn ($page) => $page->where('canAdd', false)->where('limitMessage', fn ($m) => str_contains($m, 'Plan Start pozwala na 4')));

    $chain = DemoChain::create(Plan::Chain);
    $this->actingAs($chain->owner)->post('/zespol', ['name' => 'Nowa Osoba', 'email' => 'nowa@example.com', 'phone' => '600 100 200', 'role' => 'stylist', 'salon_id' => $chain->salon->id])
        ->assertSessionHasNoErrors();
    expect(User::query()->withoutGlobalScopes()->where('email', 'nowa@example.com')->sole()->phone)->toBe('+48600100200');
});

it('authorizes before validating, so the team form cannot be used to probe e-mails', function () {
    $c = $this->chain;
    $other = DemoChain::create();

    $this->actingAs($c->stylist)->post('/zespol', ['email' => $other->owner->email])->assertForbidden();
    $this->actingAs($c->reception)->put("/zespol/{$c->stylist->id}", ['email' => $other->owner->email])->assertForbidden();
    $this->actingAs($c->owner)->post('/zespol', ['name' => 'X', 'email' => $other->owner->email, 'role' => 'stylist', 'salon_id' => $c->salon->id])
        ->assertSessionHasErrors(['email' => 'Nie można użyć tego adresu e-mail.']);
});

it('turns a disabled person back on, unless the plan has no free seat', function () {
    $c = $this->chain;
    $c->stylist->forceFill(['is_active' => false])->save();

    $this->actingAs($c->owner)->get('/zespol')
        ->assertInertia(fn ($page) => $page->where('people', fn ($people) => collect($people)->firstWhere('id', $c->stylist->id)['reactivation'] === ['blocked' => null]));
    $this->actingAs($c->owner)->post("/zespol/{$c->stylist->id}/wlacz")->assertSessionHas('success');
    expect($c->stylist->fresh()->is_active)->toBeTrue();

    $full = DemoChain::create(Plan::Start); // 6 users on a 4-seat plan
    $full->stylist->forceFill(['is_active' => false])->save();
    $this->actingAs($full->owner)->get('/zespol')
        ->assertInertia(fn ($page) => $page->where('people', fn ($people) => str_contains((string) collect($people)->firstWhere('id', $full->stylist->id)['reactivation']['blocked'], 'Plan Start')));
    $this->actingAs($full->owner)->post("/zespol/{$full->stylist->id}/wlacz")->assertSessionHas('error');
    expect($full->stylist->fresh()->is_active)->toBeFalse();
});

it('does not let reception turn accounts on', function () {
    $c = $this->chain;
    $c->stylist->forceFill(['is_active' => false])->save();

    $this->actingAs($c->reception)->post("/zespol/{$c->stylist->id}/wlacz")->assertForbidden();
});
