<?php

use App\Models\User;
use App\Tenancy\TenantContext;
use Database\Seeders\DatabaseSeeder;

beforeEach(fn () => $this->seed(DatabaseSeeder::class));

it('logs in each demo persona with one click and lands on the right screen', function (string $persona, string $landing) {
    $this->post("/demo/{$persona}")->assertRedirect($landing);
    $this->assertAuthenticated();
})->with([
    ['wlascicielka', '/'],
    ['kierowniczka', '/'],
    ['stylistka', '/moj-dzien'],
    ['recepcja', '/'],
]);

it('offers no demo logins when demo mode is off', function () {
    config(['lumi.demo' => false]);

    $this->post('/demo/wlascicielka')->assertNotFound();
    $this->assertGuest();
});

it('logs in with the public demo password and gives one message for any failure', function () {
    $this->post('/logowanie', ['email' => 'recepcja@lumi-cloud.test', 'password' => 'lumi-demo'])->assertRedirect('/');
    auth()->logout();

    $wrongPassword = $this->post('/logowanie', ['email' => 'recepcja@lumi-cloud.test', 'password' => 'nope']);
    $unknownUser = $this->post('/logowanie', ['email' => 'nikt@lumi-cloud.test', 'password' => 'nope']);

    $wrongPassword->assertSessionHasErrors(['email' => 'Nieprawidłowy e-mail lub hasło.']);
    $unknownUser->assertSessionHasErrors(['email' => 'Nieprawidłowy e-mail lub hasło.']);
});

it('throttles repeated login attempts', function () {
    foreach (range(1, 5) as $_) {
        $this->post('/logowanie', ['email' => 'recepcja@lumi-cloud.test', 'password' => 'zle-haslo']);
    }

    $this->post('/logowanie', ['email' => 'recepcja@lumi-cloud.test', 'password' => 'lumi-demo'])->assertStatus(429);
});

it('sends the platform demo admin to the read-only panel', function () {
    $this->post('/logowanie', ['email' => 'platforma@lumi-cloud.test', 'password' => 'lumi-demo'])->assertRedirect('/admin');
});

it('keeps private accounts out of reach: only demo personas use the public password', function () {
    $publicPasswordUsers = app(TenantContext::class)->runAsSystem(
        fn () => User::query()->get()->filter(fn (User $u) => Hash::check('lumi-demo', $u->password))->pluck('email')->sort()->values()->all()
    );

    expect($publicPasswordUsers)->toBe([
        'kierowniczka@lumi-cloud.test', 'platforma@lumi-cloud.test', 'recepcja@lumi-cloud.test',
        'stylistka@lumi-cloud.test', 'wlascicielka@lumi-cloud.test',
    ]);
});

it('sends security headers and noindex on every page', function () {
    $this->get('/logowanie')
        ->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertSee('noindex', false);
    expect($this->get('/logowanie')->headers->get('Content-Security-Policy'))->toContain("script-src 'self' 'nonce-");
});
