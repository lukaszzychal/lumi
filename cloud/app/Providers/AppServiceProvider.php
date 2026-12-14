<?php

declare(strict_types=1);

namespace App\Providers;

use App\Domain\Access\Role;
use App\Domain\Messaging\SmsGateway;
use App\Domain\Reporting\ExportStatus;
use App\Features\Calendar\AppointmentPolicy;
use App\Features\Clients\ClientPolicy;
use App\Features\Inventory\ProductPolicy;
use App\Features\Inventory\StockPolicy;
use App\Features\Messaging\SandboxSmsGateway;
use App\Features\Messaging\SmsApiGateway;
use App\Features\Salons\SalonPolicy;
use App\Features\Services\ServicePolicy;
use App\Features\Team\TeamPolicy;
use App\Filament\TenantPolicy;
use App\Models\Appointment;
use App\Models\Client;
use App\Models\Product;
use App\Models\ReportExport;
use App\Models\Salon;
use App\Models\SalonService;
use App\Models\Service;
use App\Models\StockLevel;
use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\TenantContext;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Laravel\Cashier\Cashier;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Scoped: a fresh, empty context for every request and every queued job.
        $this->app->scoped(TenantContext::class);

        $this->app->bind(SmsGateway::class, fn () => match (config('lumi.sms.gateway')) {
            'smsapi' => new SmsApiGateway,
            default => new SandboxSmsGateway,
        });

        Cashier::ignoreRoutes();
    }

    public function boot(): void
    {
        Model::shouldBeStrict(! $this->app->isProduction());
        Cashier::useCustomerModel(Tenant::class);

        $this->carryTenantIntoQueuedJobs();
        $this->registerPolicies();
        $this->registerRateLimits();
    }

    /**
     * Jobs run without a logged-in user, so the dispatching context travels in the payload and is restored before
     * the job (and its serialized models) is unpacked. System mode must be asked for explicitly: a job dispatched
     * with neither a tenant nor system mode runs with an empty context and sees no tenant data (fail closed).
     */
    private function carryTenantIntoQueuedJobs(): void
    {
        Queue::createPayloadUsing(function (): array {
            $context = app(TenantContext::class);

            return ['lumi_tenant_id' => $context->id(), 'lumi_system' => $context->isSystem()];
        });

        Event::listen(JobProcessing::class, function (JobProcessing $event): void {
            $payload = $event->job->payload();
            $context = app(TenantContext::class);
            if (is_int($payload['lumi_tenant_id'] ?? null)) {
                $context->set($payload['lumi_tenant_id']);
            } elseif (($payload['lumi_system'] ?? false) === true) {
                $context->enterSystemMode();
            }
        });
    }

    private function registerPolicies(): void
    {
        Gate::policy(Tenant::class, TenantPolicy::class);
        Gate::policy(Appointment::class, AppointmentPolicy::class);
        Gate::policy(Client::class, ClientPolicy::class);
        Gate::policy(Salon::class, SalonPolicy::class);
        Gate::policy(User::class, TeamPolicy::class);
        Gate::policy(SalonService::class, ServicePolicy::class);
        Gate::policy(Service::class, ServicePolicy::class);
        Gate::policy(StockLevel::class, StockPolicy::class);
        Gate::policy(Product::class, ProductPolicy::class);

        Gate::define('view-reports', fn (User $user) => $user->role?->seesReports() === true);
        Gate::define('download-export', fn (User $user, ReportExport $export) => $export->user_id === $user->id && $export->status === ExportStatus::Ready);
        Gate::define('delete-export', fn (User $user, ReportExport $export) => $export->user_id === $user->id && $export->status !== ExportStatus::Queued);
        Gate::define('view-sms-outbox', fn (User $user) => $user->role?->managesFrontDesk() === true);
        Gate::define('manage-billing', fn (User $user) => $user->role === Role::Owner);
    }

    private function registerRateLimits(): void
    {
        RateLimiter::for('login', fn (Request $request) => [
            Limit::perMinute(5)->by(mb_strtolower((string) $request->input('email')).'|'.$request->ip()),
            Limit::perMinute(20)->by($request->ip()),
        ]);
        // One-click demo logins have no e-mail to key on; a per-IP budget keeps them usable for a demo tour.
        RateLimiter::for('demo-login', fn (Request $request) => Limit::perMinute(config()->integer('lumi.demo_logins_per_minute'))->by($request->ip()));
        RateLimiter::for('writes', fn (Request $request) => Limit::perMinute(60)->by((string) ($request->user()?->getAuthIdentifier() ?? $request->ip())));
        RateLimiter::for('exports', fn (Request $request) => Limit::perHour(10)->by((string) $request->user()?->getAuthIdentifier()));
    }
}
