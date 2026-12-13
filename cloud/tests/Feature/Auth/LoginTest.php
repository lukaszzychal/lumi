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

it('never strands the platform admin on a tenant page: the login screen still offers the personas', function () {
    $admin = app(TenantContext::class)->runAsSystem(fn () => User::query()->where('email', 'platforma@lumi-cloud.test')->sole());

    $this->actingAs($admin)->get('/')->assertRedirect('/admin');
    $this->actingAs($admin)->get('/kalendarz')->assertRedirect('/admin');
    $this->actingAs($admin)->get('/logowanie')->assertOk()
        ->assertInertia(fn ($page) => $page->where('signedInAs', $admin->name)->has('demoPersonas', 4)->where('platformEmail', 'platforma@lumi-cloud.test'));

    $this->actingAs($admin)->post('/demo/recepcja')->assertRedirect('/');
    expect(auth()->user()->email)->toBe('recepcja@lumi-cloud.test');
});

it('switches from one persona to another without logging out first', function () {
    $this->post('/demo/wlascicielka');
    $this->get('/logowanie')->assertOk();

    $this->post('/demo/stylistka')->assertRedirect('/moj-dzien');

    expect(auth()->user()->email)->toBe('stylistka@lumi-cloud.test');
});

it('shows the test credentials on the platform login page', function () {
    $this->get('/admin/login')->assertOk()->assertSee('platforma@lumi-cloud.test')->assertSee('lumi-demo');
});

it('says what the platform panel is for, on its login page and dashboard', function () {
    $purpose = 'Panel operatora platformy Lumi Cloud';
    $this->get('/admin/login')->assertOk()->assertSee($purpose);

    $this->actingAs(User::factory()->platformAdmin()->create())->get('/admin')->assertOk()->assertSee($purpose);
});

it('sends a salon account that opens the panel back to the login page, which can log out into the panel', function () {
    $this->post('/demo/recepcja');
    $this->get('/admin')->assertRedirect('/logowanie');

    $this->post('/wyloguj', ['dalej' => 'panel'])->assertRedirect('/admin/login');
    $this->assertGuest();
});
