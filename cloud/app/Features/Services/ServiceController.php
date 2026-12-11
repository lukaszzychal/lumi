<?php

declare(strict_types=1);

namespace App\Features\Services;

use App\Domain\Shared\Money;
use App\Http\Controllers\Controller;
use App\Models\Salon;
use App\Models\SalonService;
use App\Models\Service;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The chain keeps one catalogue of services (name, category); each salon sets its own price and duration.
 * Archiving takes a service out of booking everywhere, but past visits and reports keep it.
 */
final class ServiceController extends Controller
{
    public function index(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        Gate::authorize('viewAny', SalonService::class);
        $salons = $user->limitToVisibleSalons(Salon::query(), 'id')->orderBy('name')->get(['id', 'name']);
        $salon = $salons->firstWhere('id', $request->integer('salon')) ?? $salons->firstWhere('id', $user->salon_id) ?? $salons->first();
        abort_if($salon === null, 404);

        $offers = SalonService::query()->with('service:id,name,category,archived_at')->where('salon_id', $salon->id)->get()
            ->sortBy(fn (SalonService $o) => $o->service->category.$o->service->name)->values();
        [$archived, $current] = $offers->partition(fn (SalonService $o) => $o->service->isArchived());
        $catalogue = Service::query()->orderBy('category')->orderBy('name')->get();

        return Inertia::render('Services/Index', [
            'salon' => ['id' => $salon->id, 'name' => $salon->name],
            'salons' => $salons,
            'offers' => $current->map(fn (SalonService $o) => $this->offerRow($o))->values(),
            'archivedOffers' => $archived->map(fn (SalonService $o) => ['id' => $o->id, 'name' => $o->service->name, 'category' => $o->service->category])->values(),
            // Catalogue services this salon does not offer yet, so the form can add them.
            'addable' => $catalogue->filter(fn (Service $s) => ! $s->isArchived() && ! $offers->contains('service_id', $s->id))
                ->map(fn (Service $s) => ['id' => $s->id, 'name' => $s->name, 'category' => $s->category])->values(),
            'categories' => $catalogue->pluck('category')->unique()->values(),
            'catalogue' => Gate::allows('manageCatalogue', Service::class)
                ? $catalogue->map(fn (Service $s) => ['id' => $s->id, 'name' => $s->name, 'category' => $s->category, 'archived' => $s->isArchived()])->values()
                : null,
            'canAdd' => Gate::allows('create', [SalonService::class, $salon->id]),
        ]);
    }

    /** Adds a service to one salon: an existing catalogue entry, or a new one created on the way. */
    public function store(AddServiceRequest $request): RedirectResponse
    {
        $salonId = $request->salonId();
        Gate::authorize('create', [SalonService::class, $salonId]);

        try {
            $offer = DB::transaction(fn (): SalonService => SalonService::create([
                'salon_id' => $salonId,
                'service_id' => $this->catalogueEntry($request)->id,
                'price_grosz' => $request->priceGrosze(),
                'duration_minutes' => $request->integer('minutes'),
            ]));
        } catch (UniqueConstraintViolationException) {
            // Two people adding the same service at once: the unique index decides, the form explains.
            throw ValidationException::withMessages(['service_id' => 'Ten salon ma już tę usługę.']);
        }

        return redirect('/uslugi?salon='.$salonId)->with('success', 'Dodano usługę: '.$offer->service->name.'.');
    }

    public function update(OfferRequest $request, SalonService $offer): RedirectResponse
    {
        $offer->update([
            'price_grosz' => ServiceRules::grosze($request->input('price_zl')),
            'duration_minutes' => $request->integer('minutes'),
            'is_active' => $request->boolean('active', $offer->is_active),
        ]);

        return back()->with('success', 'Zapisano: '.$offer->service->name.'.');
    }

    /** Owner only: rename, recategorise, archive or bring back a catalogue service for the whole chain. */
    public function updateCatalogue(CatalogueServiceRequest $request, Service $service): RedirectResponse
    {
        $archived = $request->boolean('archived');
        $service->fill(['name' => $request->string('name')->trim()->toString(), 'category' => $request->string('category')->trim()->toString()]);
        $service->archived_at = $archived ? ($service->archived_at ?? now()->toImmutable()) : null;
        $service->save();

        return back()->with('success', $archived
            ? 'Usługa „'.$service->name.'” jest w archiwum: nie da się jej już umówić, historia wizyt zostaje.'
            : 'Zapisano usługę „'.$service->name.'”.');
    }

    /**
     * The catalogue entry the salon adds. A manager may create a new entry this way (her salon needs the
     * service); renaming and archiving entries stays with the owner (ServicePolicy::manageCatalogue).
     */
    private function catalogueEntry(AddServiceRequest $request): Service
    {
        $serviceId = $request->serviceId();
        if ($serviceId === null) {
            return Service::create(['name' => $request->string('name')->trim()->toString(), 'category' => $request->string('category')->trim()->toString()]);
        }
        $service = Service::query()->findOrFail($serviceId);
        if ($service->isArchived()) {
            throw ValidationException::withMessages(['service_id' => 'Ta usługa jest w archiwum. Przywróć ją w katalogu sieci.']);
        }
        if (SalonService::query()->where('salon_id', $request->salonId())->where('service_id', $service->id)->exists()) {
            throw ValidationException::withMessages(['service_id' => 'Ten salon ma już tę usługę.']);
        }

        return $service;
    }

    /** @return array<string, mixed> */
    private function offerRow(SalonService $o): array
    {
        return [
            'id' => $o->id,
            'name' => $o->service->name,
            'category' => $o->service->category,
            'minutes' => $o->duration_minutes,
            'priceZl' => $o->price_grosz / 100,
            'price' => Money::format($o->price_grosz),
            'active' => $o->is_active,
            'canEdit' => Gate::allows('update', $o),
        ];
    }
}
