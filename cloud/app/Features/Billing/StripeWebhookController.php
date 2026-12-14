<?php

declare(strict_types=1);

namespace App\Features\Billing;

use App\Domain\Billing\Plan;
use App\Domain\Billing\StripeSandboxState;
use App\Models\Tenant;
use App\Tenancy\TenantContext;
use Illuminate\Http\Request;
use Laravel\Cashier\Http\Controllers\WebhookController;
use Laravel\Cashier\Http\Middleware\VerifyWebhookSignature;
use Symfony\Component\HttpFoundation\Response;

/**
 * Cashier's webhook handler with two changes: the signature is ALWAYS verified (Cashier skips it when the secret
 * is empty, we refuse instead), and a live Stripe key turns the endpoint off. After Cashier stores the
 * subscription, the chain's plan follows the subscribed price.
 */
final class StripeWebhookController extends WebhookController
{
    public function __construct(private readonly StripeSandbox $sandbox, private readonly TenantContext $context)
    {
        $this->middleware(VerifyWebhookSignature::class);
    }

    public function handleWebhook(Request $request): Response
    {
        $state = $this->sandbox->state();
        if ($state === StripeSandboxState::RefusedLiveKey || ! config('cashier.webhook.secret')) {
            abort(403);
        }

        // Webhooks have no logged-in user; Cashier looks the chain up by its Stripe customer id across all chains.
        return $this->context->runAsSystem(function () use ($request): Response {
            $response = parent::handleWebhook($request);
            $this->syncPlan(json_decode($request->getContent(), true) ?: []);

            return $response;
        });
    }

    /** @param array<string, mixed> $payload */
    private function syncPlan(array $payload): void
    {
        $type = (string) ($payload['type'] ?? '');
        if (! str_starts_with($type, 'customer.subscription.')) {
            return;
        }
        $customer = $payload['data']['object']['customer'] ?? null;
        // A null customer would match every chain without a Stripe account (WHERE stripe_id IS NULL).
        if (! is_string($customer) || $customer === '') {
            return;
        }
        $tenant = Tenant::query()->where('stripe_id', $customer)->first();
        if ($tenant === null) {
            return;
        }

        $subscription = $tenant->subscription('default');
        $plan = $subscription !== null && $subscription->valid()
            ? $this->sandbox->planForPrice($subscription->stripe_price)
            : null;

        $tenant->plan = $plan ?? ($tenant->onGenericTrial() ? $tenant->plan : Plan::Start);
        $tenant->save();
    }
}
