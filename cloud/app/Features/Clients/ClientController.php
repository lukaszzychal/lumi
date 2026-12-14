<?php

declare(strict_types=1);

namespace App\Features\Clients;

use App\Features\Calendar\VisitRow;
use App\Http\Controllers\Controller;
use App\Http\Removal;
use App\Models\Appointment;
use App\Models\Client;
use App\Models\Salon;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

final class ClientController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Client::class);
        /** @var User $user */
        $user = $request->user();
        $search = trim($request->string('szukaj')->toString());

        $clients = $this->visibleClients($user, $search)
            ->with('salon:id,name')
            ->orderBy('last_name')->orderBy('first_name')
            ->paginate(25)
            ->withQueryString()
            ->through(fn (Client $c) => self::row($c));

        return Inertia::render('Clients/Index', [
            'clients' => $clients,
            'search' => $search,
            'salons' => $user->limitToVisibleSalons(Salon::query()->open(), 'id')->orderBy('name')->get(['id', 'name']),
            'defaultSalonId' => $user->salon_id,
        ]);
    }

    /** Small JSON search for the booking form. */
    public function search(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Client::class);
        /** @var User $user */
        $user = $request->user();
        $search = trim($request->string('q')->toString());
        if (mb_strlen($search) < 2) {
            return response()->json([]);
        }

        return response()->json(
            $this->visibleClients($user, $search)->orderBy('last_name')->limit(10)->get()->map(fn (Client $c) => [
                'id' => $c->id,
                'name' => $c->fullName(),
                'phone' => $c->phoneNumber()?->masked(),
            ]),
        );
    }

    public function store(ClientRequest $request): RedirectResponse
    {
        Gate::authorize('assignSalon', [Client::class, $request->integer('salon_id')]);
        $client = Client::create($request->clientData());

        return redirect('/klienci/'.$client->id)->with('success', 'Dodano: '.$client->fullName().'.');
    }

    public function show(Request $request, Client $client): Response
    {
        Gate::authorize('view', $client);
        /** @var User $user */
        $user = $request->user();
        // A one-salon manager or receptionist sees the visits of her salon only.
        $visits = $user->limitToVisibleSalons(Appointment::query(), 'salon_id')
            ->with(['service:id,name', 'stylist:id,name', 'client:id,first_name,last_name'])
            ->where('client_id', $client->id)
            ->orderByDesc('starts_at')
            ->limit(50)
            ->get();

        return Inertia::render('Clients/Show', [
            'client' => self::row($client->load('salon:id,name')) + [
                'phoneFull' => $client->phoneNumber()?->display(),
                'phoneRaw' => $client->phone,
                'email' => $client->email,
                'notes' => $client->notes,
                'salonId' => $client->salon_id,
                'firstName' => $client->first_name,
                'lastName' => $client->last_name,
            ],
            'visits' => $visits->map(fn (Appointment $a) => VisitRow::from($a)),
            'canEdit' => Gate::allows('update', $client),
            'anonymised' => $client->isAnonymised(),
            'removal' => Gate::allows('delete', $client) ? (ClientErasure::hasVisits($client)
                ? Removal::instead("/klienci/{$client->id}", 'Usuń dane (RODO)', 'Usunąć dane osobowe klienta? Imię, nazwisko, telefon, e-mail, notatki i treść SMS-ów znikną; wizyty zostaną w historii i raportach bez danych osobowych. Tego nie da się cofnąć.', 'Ma wizyty w historii: dane osobowe zostaną usunięte (anonimizacja), wizyty zostaną.')
                : Removal::delete("/klienci/{$client->id}", "kartę klienta {$client->fullName()}"))->toArray() : null,
            'salons' => $user->limitToVisibleSalons(Salon::query()->open(), 'id')->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function update(ClientRequest $request, Client $client): RedirectResponse
    {
        Gate::authorize('assignSalon', [Client::class, $request->integer('salon_id')]);
        $client->update($request->clientData());

        return back()->with('success', 'Zapisano zmiany.');
    }

    public function destroy(Client $client, ClientErasure $erasure): RedirectResponse
    {
        Gate::authorize('delete', $client);
        $name = $client->fullName();
        if ($erasure->erase($client)) {
            return redirect('/klienci')->with('success', 'Usunięto kartę: '.$name.'.');
        }

        return back()->with('success', 'Dane osobowe usunięte (RODO). Wizyty zostały w historii bez danych osobowych.');
    }

    /** @return Builder<Client> */
    private function visibleClients(User $user, string $search)
    {
        $query = $user->limitToVisibleSalons(Client::query());
        if ($search !== '') {
            $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search).'%';
            $digits = preg_replace('/\D+/', '', $search) ?? '';
            $query->where(function ($q) use ($like, $digits): void {
                $q->whereRaw("(first_name || ' ' || last_name) ILIKE ?", [$like])
                    ->orWhere('email', 'ILIKE', $like);
                if (strlen($digits) >= 3) {
                    $q->orWhere('phone', 'LIKE', '%'.$digits.'%');
                }
            });
        }

        /** @var Builder<Client> $query */
        return $query;
    }

    /** @return array<string, mixed> */
    private static function row(Client $c): array
    {
        return [
            'id' => $c->id,
            'name' => $c->fullName(),
            'phone' => $c->phoneNumber()?->masked(),
            'salon' => $c->salon->name,
            'smsConsent' => $c->sms_consent,
        ];
    }
}
