<?php

declare(strict_types=1);

namespace App\Features\Services;

use App\Domain\Shared\Money;
use App\Http\Controllers\Controller;
use App\Http\Rules\ExistsInTenant;
use App\Models\Salon;
use App\Models\SalonService;
use App\Models\Service;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The chain keeps one catalogue of services (name, category); each salon sets its own price and duration.
 * Archiving takes a service out of booking everywhere, but past visits and reports keep it.
 */
final class ServiceController extends Controller
{
    private const PRICE_RULES = ['required', 'numeric', 'min:0', 'max:5000'];

    private const MINUTES_RULES = ['required', 'integer', 'min:15', 'max:480', 'multiple_of:15'];

    private const MESSAGES = [
        'minutes.multiple_of' => 'Czas trwania co 15 minut.',
        'minutes.min' => 'Usługa trwa co najmniej 15 minut.',
        'minutes.max' => 'Usługa trwa najwyżej 8 godzin.',
        'price_zl.max' => 'Cena do 5000 zł.',
        'price_zl.min' => 'Cena nie może być ujemna.',
        'price_zl.required' => 'Podaj cenę.',
        'minutes.required' => 'Podaj czas trwania.',
        'name.required' => 'Podaj nazwę usługi.',
        'name.unique' => 'Usługa o tej nazwie już jest w katalogu.',
        'category.required' => 'Podaj kategorię.',
    ];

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
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'salon_id' => ['required', 'integer', new ExistsInTenant(Salon::class, 'Wybierz salon.')],
            'service_id' => ['nullable', 'integer', new ExistsInTenant(Service::class, 'Wybierz usługę.')],
            'name' => ['required_without:service_id', 'nullable', 'string', 'max:80', Rule::unique('services', 'name')->where('tenant_id', $request->user()?->tenant_id)],
            'category' => ['required_without:service_id', 'nullable', 'string', 'max:40'],
            'price_zl' => self::PRICE_RULES,
            'minutes' => self::MINUTES_RULES,
        ], self::MESSAGES + ['name.required_without' => 'Podaj nazwę nowej usługi.', 'category.required_without' => 'Podaj kategorię.']);
        $salonId = (int) $data['salon_id'];
        Gate::authorize('create', [SalonService::class, $salonId]);

        $offer = DB::transaction(function () use ($data, $salonId): SalonService {
            $service = isset($data['service_id'])
                ? Service::query()->findOrFail((int) $data['service_id'])
                : Service::create(['name' => trim((string) $data['name']), 'category' => trim((string) $data['category'])]);
            if ($service->isArchived()) {
                throw ValidationException::withMessages(['service_id' => 'Ta usługa jest w archiwum. Przywróć ją w katalogu sieci.']);
            }
            if (SalonService::query()->where('salon_id', $salonId)->where('service_id', $service->id)->exists()) {
                throw ValidationException::withMessages(['service_id' => 'Ten salon ma już tę usługę.']);
            }

            return SalonService::create([
                'salon_id' => $salonId,
                'service_id' => $service->id,
                'price_grosz' => self::grosze($data['price_zl']),
                'duration_minutes' => (int) $data['minutes'],
            ]);
        });

        return redirect('/uslugi?salon='.$salonId)->with('success', 'Dodano usługę: '.$offer->service->name.'.');
    }

    public function update(Request $request, SalonService $offer): RedirectResponse
    {
        Gate::authorize('update', $offer);
        $data = $request->validate([
            'price_zl' => self::PRICE_RULES,
            'minutes' => self::MINUTES_RULES,
            'active' => ['boolean'],
        ], self::MESSAGES);
        $offer->update([
            'price_grosz' => self::grosze($data['price_zl']),
            'duration_minutes' => (int) $data['minutes'],
            'is_active' => (bool) ($data['active'] ?? $offer->is_active),
        ]);

        return back()->with('success', 'Zapisano: '.$offer->service->name.'.');
    }

    /** Owner only: rename, recategorise, archive or bring back a catalogue service for the whole chain. */
    public function updateCatalogue(Request $request, Service $service): RedirectResponse
    {
        Gate::authorize('manageCatalogue', Service::class);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80', Rule::unique('services', 'name')->where('tenant_id', $service->tenant_id)->ignore($service->id)],
            'category' => ['required', 'string', 'max:40'],
            'archived' => ['required', 'boolean'],
        ], self::MESSAGES);
        $service->update(['name' => trim($data['name']), 'category' => trim($data['category'])]);
        $service->archived_at = $data['archived'] ? ($service->archived_at ?? now()->toImmutable()) : null;
        $service->save();

        $message = $data['archived']
            ? 'Usługa „'.$service->name.'” jest w archiwum: nie da się jej już umówić, historia wizyt zostaje.'
            : 'Zapisano usługę „'.$service->name.'”.';

        return back()->with('success', $message);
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

    private static function grosze(mixed $zloty): int
    {
        return (int) round(((float) $zloty) * 100);
    }
}
