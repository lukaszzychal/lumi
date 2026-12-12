<?php

declare(strict_types=1);

namespace App\Features\Services;

use App\Domain\Shared\Money;
use App\Http\Controllers\Controller;
use App\Http\Removal;
use App\Models\Appointment;
use App\Models\Salon;
use App\Models\SalonService;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\ServiceConsumable;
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
        $salons = $user->limitToVisibleSalons(Salon::query()->open(), 'id')->orderBy('name')->get(['id', 'name']);
        $salon = $salons->firstWhere('id', $request->integer('salon')) ?? $salons->firstWhere('id', $user->salon_id) ?? $salons->first();
        abort_if($salon === null, 404);

        $offers = SalonService::query()->with('service:id,name,category,archived_at')->where('salon_id', $salon->id)->get()
            ->sortBy(fn (SalonService $o) => $o->service->category.$o->service->name)->values();
        [$archived, $current] = $offers->partition(fn (SalonService $o) => $o->service->isArchived());
        $catalogue = Service::query()->orderBy('category')->orderBy('name')->get();
        $categories = ServiceCategory::query()->withCount('services')->orderBy('name')->get();
        $usedServiceIds = Appointment::query()->distinct()->pluck('service_id')->map(fn ($id) => (int) $id)->all();
        $mayManage = Gate::allows('manageCatalogue', Service::class);

        return Inertia::render('Services/Index', [
            'salon' => ['id' => $salon->id, 'name' => $salon->name],
            'salons' => $salons,
            'offers' => $current->map(fn (SalonService $o) => $this->offerRow($o))->values(),
            'archivedOffers' => $archived->map(fn (SalonService $o) => ['id' => $o->id, 'name' => $o->service->name, 'category' => $o->service->category])->values(),
            // Catalogue services this salon does not offer yet, so the form can add them.
            'addable' => $catalogue->filter(fn (Service $s) => ! $s->isArchived() && ! $offers->contains('service_id', $s->id))
                ->map(fn (Service $s) => ['id' => $s->id, 'name' => $s->name, 'category' => $s->category])->values(),
            'categories' => $categories->pluck('name')->values(),
            'catalogue' => $mayManage
                ? $catalogue->map(fn (Service $s) => $this->catalogueRow($s, in_array($s->id, $usedServiceIds, true)))->values()
                : null,
            'categoryList' => $mayManage ? $categories->map(fn (ServiceCategory $c) => [
                'id' => $c->id,
                'name' => $c->name,
                'services' => $c->services_count,
                'removal' => Removal::delete("/uslugi/kategorie/{$c->id}", "kategorię „{$c->name}”")
                    ->blockedBy($c->services_count > 0 ? "Są w niej usługi ({$c->services_count}); przenieś je, żeby usunąć kategorię." : null)->toArray(),
            ])->values() : null,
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

    /** A salon stops offering a service; the catalogue entry and past visits stay. */
    public function removeOffer(SalonService $offer): RedirectResponse
    {
        Gate::authorize('update', $offer);
        $offer->delete();

        return back()->with('success', 'Usunięto z oferty salonu: '.$offer->service->name.'.');
    }

    /** Owner: deletes a catalogue service nobody ever booked; one with visits goes to the archive instead. */
    public function destroyCatalogue(Service $service): RedirectResponse
    {
        Gate::authorize('manageCatalogue', Service::class);
        if (Appointment::query()->where('service_id', $service->id)->exists()) {
            $service->forceFill(['archived_at' => $service->archived_at ?? now()->toImmutable()])->save();

            return back()->with('success', 'Usługa „'.$service->name.'” ma wizyty w historii, więc trafiła do archiwum zamiast zostać usunięta.');
        }
        DB::transaction(function () use ($service): void {
            SalonService::query()->where('service_id', $service->id)->delete();
            ServiceConsumable::query()->where('service_id', $service->id)->delete();
            $service->delete();
        });

        return back()->with('success', 'Usunięto usługę: '.$service->name.'.');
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
    private function catalogueRow(Service $s, bool $used): array
    {
        $url = "/uslugi/katalog/{$s->id}";
        $removal = $used
            ? Removal::instead($url, 'Do archiwum', "Przenieść „{$s->name}” do archiwum? Nie da się jej już umówić w żadnym salonie; historia wizyt zostaje.", 'Ma wizyty w historii: trafi do archiwum, nie zostanie usunięta.')
            : Removal::delete($url, "usługę „{$s->name}” ze wszystkich salonów");

        return ['id' => $s->id, 'name' => $s->name, 'category' => $s->category, 'archived' => $s->isArchived(), 'removal' => $s->isArchived() ? null : $removal->toArray()];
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
            'removal' => Gate::allows('update', $o)
                ? Removal::instead("/uslugi/{$o->id}", 'Usuń z salonu', "Usunąć „{$o->service->name}” z oferty salonu? Usługa zostaje w katalogu sieci i w historii wizyt.", 'Zostaje w katalogu sieci i w historii.')->toArray()
                : null,
        ];
    }
}
