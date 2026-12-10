<?php

declare(strict_types=1);

namespace App\Features\Services;

use App\Domain\Shared\Money;
use App\Http\Controllers\Controller;
use App\Models\Salon;
use App\Models\SalonService;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

final class ServiceController extends Controller
{
    public function index(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($user->role?->managesStock(), 403);
        $salons = $user->limitToVisibleSalons(Salon::query(), 'id')->orderBy('name')->get(['id', 'name']);
        $salon = $salons->firstWhere('id', $request->integer('salon')) ?? $salons->firstWhere('id', $user->salon_id) ?? $salons->first();
        abort_if($salon === null, 404);

        $offers = SalonService::query()->with('service:id,name,category')->where('salon_id', $salon->id)->get()
            ->sortBy(fn (SalonService $o) => $o->service->category.$o->service->name)->values();

        return Inertia::render('Services/Index', [
            'salon' => ['id' => $salon->id, 'name' => $salon->name],
            'salons' => $salons,
            'offers' => $offers->map(fn (SalonService $o) => [
                'id' => $o->id,
                'name' => $o->service->name,
                'category' => $o->service->category,
                'minutes' => $o->duration_minutes,
                'priceZl' => $o->price_grosz / 100,
                'price' => Money::format($o->price_grosz),
                'active' => $o->is_active,
                'canEdit' => Gate::allows('update', $o),
            ]),
        ]);
    }

    public function update(Request $request, SalonService $offer): RedirectResponse
    {
        Gate::authorize('update', $offer);
        $data = $request->validate([
            'price_zl' => ['required', 'numeric', 'min:0', 'max:5000'],
            'minutes' => ['required', 'integer', 'min:15', 'max:480', 'multiple_of:15'],
            'active' => ['boolean'],
        ], [
            'minutes.multiple_of' => 'Czas trwania co 15 minut.',
            'price_zl.max' => 'Cena do 5000 zł.',
        ]);
        $offer->update([
            'price_grosz' => (int) round(((float) $data['price_zl']) * 100),
            'duration_minutes' => (int) $data['minutes'],
            'is_active' => (bool) ($data['active'] ?? $offer->is_active),
        ]);

        return back()->with('success', 'Zapisano cenę i czas usługi.');
    }
}
