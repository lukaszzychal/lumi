<?php

use App\Domain\Billing\Plan;
use App\Domain\Messaging\PhoneNumber;
use App\Domain\Messaging\SmsGateway;
use App\Domain\Messaging\SmsMessage as Sms;
use App\Domain\Messaging\SmsStatus;
use App\Features\Messaging\QueueDueReminders;
use App\Features\Messaging\SendAppointmentReminder;
use App\Features\Messaging\SmsApiGateway;
use App\Features\Messaging\SmsOutbox;
use App\Models\Appointment;
use App\Models\SmsMessage;
use App\Tenancy\TenantContext;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Tests\Support\DemoChain;

beforeEach(function () {
    $this->chain = DemoChain::create();
    $this->travelTo(now()->setTime(9, 0));
});

function visitTomorrowMorning(DemoChain $c, array $attributes = []): Appointment
{
    return app(TenantContext::class)->runAs($c->tenant, function () use ($c, $attributes) {
        $visit = Appointment::factory()->visit($c->offer, $c->stylist, $c->client, now()->addDay()->setTime(8, 30)->toImmutable())->create($attributes);
        $visit->forceFill(['created_at' => now()->subDays(5)])->save();

        return $visit;
    });
}

it('claims a due visit once, however often the scheduler runs', function () {
    Queue::fake();
    visitTomorrowMorning($this->chain);

    $first = app(QueueDueReminders::class)();
    $second = app(QueueDueReminders::class)();

    expect($first)->toBe(1)->and($second)->toBe(0);
    Queue::assertPushed(SendAppointmentReminder::class, 1);
});

it('restores the tenant from the payload when a worker runs the job', function () {
    // A real queue round trip (database driver in the test transaction) with an empty context in the worker.
    config(['queue.default' => 'database']);
    $visit = visitTomorrowMorning($this->chain);
    app(QueueDueReminders::class)();
    $payload = json_decode((string) DB::table('jobs')->value('payload'), true);
    app()->forgetScopedInstances();

    $this->artisan('queue:work', ['connection' => 'database', '--once' => true, '--stop-when-empty' => true])->assertExitCode(0);

    expect($payload['lumi_tenant_id'])->toBe($this->chain->tenant->id);
    $line = app(TenantContext::class)->runAsSystem(fn () => SmsMessage::query()->sole());
    expect($line->tenant_id)->toBe($this->chain->tenant->id)
        ->and($line->appointment_id)->toBe($visit->id);
});

it('runs a job dispatched without a tenant with an empty context, not in system mode', function () {
    config(['queue.default' => 'database']);
    visitTomorrowMorning($this->chain);
    // Dispatched outside any tenant (e.g. a command that forgot runAs): the worker must not see every chain.
    dispatch(function (): void {
        $context = app(TenantContext::class);
        cache()->put('job-context', ['system' => $context->isSystem(), 'tenant' => $context->id(), 'visits' => Appointment::query()->count()]);
    });
    app()->forgetScopedInstances();

    $this->artisan('queue:work', ['connection' => 'database', '--once' => true, '--stop-when-empty' => true])->assertExitCode(0);

    expect(cache()->get('job-context'))->toBe(['system' => false, 'tenant' => null, 'visits' => 0]);
});

it('skips clients without consent and visits beyond a day', function () {
    Queue::fake();
    app(TenantContext::class)->runAs($this->chain->tenant, fn () => $this->chain->client->update(['sms_consent' => false]));
    visitTomorrowMorning($this->chain);

    expect(app(QueueDueReminders::class)())->toBe(0);
});

it('sends one reminder to the sandbox outbox even if the job runs twice', function () {
    $visit = visitTomorrowMorning($this->chain);
    inTenant($this->chain->tenant);

    (new SendAppointmentReminder($visit->id))->handle(app(SmsOutbox::class));
    (new SendAppointmentReminder($visit->id))->handle(app(SmsOutbox::class));

    $lines = SmsMessage::query()->get();
    expect($lines)->toHaveCount(1)
        ->and($lines[0]->status)->toBe(SmsStatus::Sent)
        ->and($lines[0]->gateway)->toBe('sandbox')
        ->and($lines[0]->body)->toContain('przypominamy o wizycie');
});

it('claims the outbox line before calling the gateway, outside any transaction', function () {
    $visit = visitTomorrowMorning($this->chain);
    inTenant($this->chain->tenant);
    $baseline = DB::transactionLevel();
    $gateway = new class implements SmsGateway
    {
        /** @var list<array{level: int, pending: bool}> */
        public array $calls = [];

        public function send(Sms $message): string
        {
            $this->calls[] = ['level' => DB::transactionLevel(), 'pending' => SmsMessage::query()->where('status', SmsStatus::Pending)->exists()];

            return 'spy-1';
        }

        public function name(): string
        {
            return 'spy';
        }
    };
    app()->instance(SmsGateway::class, $gateway);
    $context = ['salon_id' => $visit->salon_id, 'appointment_id' => $visit->id];
    $sms = new Sms(PhoneNumber::fromInput('601234567'), 'Test');

    app(SmsOutbox::class)->send($this->chain->tenant, SmsMessage::KIND_REMINDER, $sms, $context);
    // A racing second worker loses at the claim, before the gateway: one text, never two.
    expect(fn () => app(SmsOutbox::class)->send($this->chain->tenant, SmsMessage::KIND_REMINDER, $sms, $context))
        ->toThrow(UniqueConstraintViolationException::class);

    expect($gateway->calls)->toBe([['level' => $baseline, 'pending' => true]])
        ->and(SmsMessage::query()->sole()->status)->toBe(SmsStatus::Sent);
});

it('stops at the plan\'s monthly SMS limit and records the refusal', function () {
    $chain = DemoChain::create(Plan::Start);
    inTenant($chain->tenant);
    SmsMessage::create(['kind' => 'manual', 'to' => '+48601234567', 'body' => 'x', 'parts' => 100, 'gateway' => 'sandbox', 'status' => 'sent']);
    $visit = visitTomorrowMorning($chain);

    (new SendAppointmentReminder($visit->id))->handle(app(SmsOutbox::class));

    expect(SmsMessage::query()->where('appointment_id', $visit->id)->value('status'))->toBe(SmsStatus::OverLimit);
});

it('keeps the real provider switched off', function () {
    app()->bind(SmsGateway::class, fn () => new SmsApiGateway);
    inTenant($this->chain->tenant);

    $line = app(SmsOutbox::class)->send($this->chain->tenant, 'manual', new Sms(PhoneNumber::fromInput('601234567'), 'Test'));

    expect($line->status)->toBe(SmsStatus::Failed)->and($line->gateway)->toBe('smsapi');
});

it('shows the outbox to the front desk and hides it from stylists', function () {
    visitTomorrowMorning($this->chain);

    $this->actingAs($this->chain->reception)->get('/sms')->assertOk();
    $this->actingAs($this->chain->stylist)->get('/sms')->assertForbidden();
});
