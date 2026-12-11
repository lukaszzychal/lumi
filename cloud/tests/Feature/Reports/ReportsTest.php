<?php

use App\Domain\Reporting\ExportStatus;
use App\Features\Reports\ExportVisitsCsv;
use App\Features\Reports\ReportQueries;
use App\Features\Reports\ReportReadyNotification;
use App\Models\Appointment;
use App\Models\ReportExport;
use App\Models\SalonService;
use App\Tenancy\TenantContext;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\Support\DemoChain;

beforeEach(function () {
    $this->chain = DemoChain::create();
    $c = $this->chain;
    app(TenantContext::class)->runAs($c->tenant, function () use ($c) {
        $yesterday = now()->subDay()->setTime(10, 0)->toImmutable();
        Appointment::factory()->visit($c->offer, $c->stylist, $c->client, $yesterday)->create(['status' => 'completed']);
        Appointment::factory()->visit($c->offer, $c->stylist, $c->client, $yesterday->addHours(2))->create(['status' => 'no_show']);
        // A visit of a moment ago in the other salon: a manager of the first salon must not see it.
        $other = SalonService::query()->where('salon_id', $c->otherSalon->id)->firstOrFail();
        Appointment::factory()->visit($other, $c->otherStylist, $c->client, $yesterday)->create(['status' => 'completed', 'price_grosz' => 99900]);
    });
});

it('sums revenue per salon for the owner and only her salon for a manager', function () {
    $owner = $this->actingAs($this->chain->owner)->get('/raporty')->assertOk();
    $manager = $this->actingAs($this->chain->manager)->get('/raporty')->assertOk();

    $owner->assertInertia(fn ($page) => $page->where('kpi.visits', 2)->where('kpi.noShowRate', 33)->has('revenueBySalon', 2));
    $manager->assertInertia(fn ($page) => $page->where('kpi.visits', 1)->where('kpi.revenue', "150\u{00A0}zł")->has('revenueBySalon', 1));
});

it('queues a CSV export, writes it with the visits and notifies the person who asked', function () {
    Storage::fake('local');
    Notification::fake();
    $from = now()->subDays(7)->format('Y-m-d');
    $to = now()->format('Y-m-d');

    $this->actingAs($this->chain->manager)->post('/raporty/eksporty', ['od' => $from, 'do' => $to])->assertRedirect('/raporty/eksporty');

    $export = app(TenantContext::class)->runAs($this->chain->tenant, fn () => ReportExport::query()->sole());
    expect($export->status)->toBe(ExportStatus::Ready)->and($export->row_count)->toBe(2);
    $csv = Storage::disk('local')->get($export->path);
    expect($csv)->toContain('Termin;Salon;Stylistka;Klient;Usługa;Status;Przychód (zł)')
        ->toContain(';Zakończona;150,00')
        ->not->toContain('999,00');
    Notification::assertSentTo($this->chain->manager, ReportReadyNotification::class);
});

it('answers a malformed or oversized period with a form error, not a 500', function () {
    $this->actingAs($this->chain->owner)->get('/raporty?od=abc&do=2026-13-45')->assertSessionHasErrors(['od', 'do']);
    $this->actingAs($this->chain->owner)->get('/raporty?od=2026-12-01')->assertOk();
    $this->actingAs($this->chain->owner)->post('/raporty/eksporty', ['od' => '2020-01-01', 'do' => '2026-01-01'])
        ->assertSessionHasErrors(['od' => 'Jeden eksport obejmuje najwyżej dwa lata. Podziel okres na części.']);
    $this->actingAs($this->chain->stylist)->get('/raporty?od=abc')->assertForbidden();
});

it('lets only the person who asked download the file', function () {
    Storage::fake('local');
    Queue::fake();
    $this->actingAs($this->chain->manager)->post('/raporty/eksporty', ['od' => now()->subDays(7)->format('Y-m-d'), 'do' => now()->format('Y-m-d')]);
    $export = app(TenantContext::class)->runAs($this->chain->tenant, fn () => ReportExport::query()->sole());
    Queue::assertPushed(ExportVisitsCsv::class);
    app(TenantContext::class)->runAs($this->chain->tenant, fn () => (new ExportVisitsCsv($export->id))->handle(app(ReportQueries::class)));

    $this->actingAs($this->chain->manager)->get("/raporty/eksporty/{$export->id}/pobierz")->assertOk()->assertDownload();
    $this->actingAs($this->chain->owner)->get("/raporty/eksporty/{$export->id}/pobierz")->assertForbidden();
});
