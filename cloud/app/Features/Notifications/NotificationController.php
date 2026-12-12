<?php

declare(strict_types=1);

namespace App\Features\Notifications;

use App\Http\Controllers\Controller;
use App\Http\Present;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Inertia\Inertia;
use Inertia\Response;

final class NotificationController extends Controller
{
    public function index(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        return Inertia::render('Notifications/Index', [
            'notifications' => $user->notifications()->latest()->limit(50)->get()->map(fn (DatabaseNotification $n) => [
                'id' => $n->id,
                'text' => $n->data['text'] ?? '',
                'url' => $n->data['url'] ?? null,
                'read' => $n->read_at !== null,
                'at' => Present::dateTime($n->created_at),
            ]),
        ]);
    }

    public function readAll(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $user->unreadNotifications()->update(['read_at' => now()]);

        return back();
    }

    public function deleteRead(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $user->readNotifications()->delete();

        return back()->with('success', 'Usunięto przeczytane powiadomienia.');
    }
}
