<?php

declare(strict_types=1);

namespace App\Features\Billing;

use App\Domain\Billing\Plan;
use App\Domain\Shared\Money;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

final class BillingController extends Controller
{
    public function __construct(private readonly StripeSandbox $sandbox, private readonly PlanAllowance $allowance) {}

    public function show(Request $request): Response
    {
        Gate::authorize('manage-billing');
        /** @var User $user */
        $user = $request->user();
        $tenant = $user->tenant;
        abort_if($tenant === null, 404);
        $state = $this->sandbox->state();
        $subscription = $tenant->subscription('default');

        return Inertia::render('Billing/Show', [
            'plan' => $tenant->plan->value,
            'trialEndsAt' => $tenant->trial_ends_at?->toIso8601String(),
            'subscription' => $subscription === null ? null : [
                'status' => $subscription->stripe_status,
                'endsAt' => $subscription->ends_at?->toIso8601String(),
            ],
            'usage' => $this->allowance->usage($tenant),
            'plans' => array_map(fn (Plan $plan) => [
                'value' => $plan->value,
                'label' => $plan->label(),
                'price' => Money::format($plan->monthlyPriceGrosze()),
                'limits' => (array) $plan->limits(),
                'canCheckout' => $state->isReady() && $this->sandbox->priceFor($plan) !== null,
                'blockedBecause' => $this->allowance->whyPlanDoesNotFit($tenant, $plan),
            ], Plan::cases()),
            'sandbox' => [
                'ready' => $state->isReady(),
                'state' => $state->value,
                'message' => $state->forOwner(),
                'adminNote' => $state->forAdmin() ?? $this->missingPricesNote($state->isReady()),
            ],
            'hasCustomer' => $tenant->hasStripeId(),
            'hasActiveSubscription' => $subscription !== null && $subscription->valid(),
        ]);
    }

    public function checkout(Request $request): HttpResponse
    {
        Gate::authorize('manage-billing');
        $data = $request->validate(['plan' => ['required', Rule::enum(Plan::class)]]);
        $plan = Plan::from($data['plan']);
        $price = $this->sandbox->priceFor($plan);
        if (! $this->sandbox->state()->isReady() || $price === null) {
            return back()->with('error', 'Zmiana planu jest w tym demo wyłączona.');
        }
        /** @var User $user */
        $user = $request->user();
        $tenant = $user->tenant;
        abort_if($tenant === null, 404);
        $blockedBecause = $this->allowance->whyPlanDoesNotFit($tenant, $plan);
        if ($blockedBecause !== null) {
            return back()->with('error', $blockedBecause);
        }

        // A paying chain changes the price of its one subscription; a second Checkout would start a second subscription.
        $subscription = $tenant->subscription('default');
        if ($subscription !== null && $subscription->valid()) {
            if ($subscription->stripe_price === $price) {
                return back()->with('error', 'To już jest Twój plan.');
            }
            $subscription->swap($price);
            $tenant->plan = $plan;
            $tenant->save();

            return redirect('/abonament')->with('success', "Zmieniono plan na {$plan->label()}. Stripe rozliczy różnicę w następnej fakturze testowej.");
        }

        $checkout = $tenant->newSubscription('default', $price)->checkout([
            'success_url' => url('/abonament?checkout=ok'),
            'cancel_url' => url('/abonament?checkout=anulowano'),
            'customer_update' => ['name' => 'auto'],
        ]);

        return Inertia::location((string) $checkout->asStripeCheckoutSession()->url);
    }

    public function portal(Request $request): HttpResponse|RedirectResponse
    {
        Gate::authorize('manage-billing');
        /** @var User $user */
        $user = $request->user();
        $tenant = $user->tenant;
        abort_if($tenant === null, 404);
        if (! $this->sandbox->state()->isReady() || ! $tenant->hasStripeId()) {
            return back()->with('error', 'Portal klienta działa po pierwszej płatności w sandboxie.');
        }

        return Inertia::location($tenant->billingPortalUrl(url('/abonament')));
    }

    private function missingPricesNote(bool $ready): ?string
    {
        $missing = array_filter(Plan::cases(), fn (Plan $plan) => $this->sandbox->priceFor($plan) === null);

        return $ready && $missing !== []
            ? 'Dla administratora: klucze testowe są, ale brakuje identyfikatorów cen (STRIPE_PRICE_START, STRIPE_PRICE_SALON, STRIPE_PRICE_SIEC); utworzy je `make stripe-prices`.'
            : null;
    }
}
